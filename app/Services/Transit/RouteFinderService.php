<?php

namespace App\Services\Transit;

use SplPriorityQueue;

class RouteFinderService
{
    public function __construct(
        private TransitRouteCache $cache,
        private WalkingRouter $walkingRouter,
        private \App\Services\RoutePathService $routePath,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function find(int $fromStopId, int $toStopId): array
    {
        return $this->plan(['from_stop_id' => $fromStopId, 'to_stop_id' => $toStopId]);
    }

    /**
     * Plan a journey from stop IDs, customer coordinates, or a mixture of both.
     * Coordinates are resolved to their nearest cached stops and returned as
     * walking access/egress guidance around the transit legs.
     *
     * @return array<int, array<string, mixed>>
     */
    public function plan(array $input): array
    {
        $data = $this->cache->load();
        $fromCoordinate = $this->coordinate($input, 'from');
        $toCoordinate = $this->coordinate($input, 'to');

        $fromStopId = isset($input['from_stop_id']) ? (int) $input['from_stop_id'] : null;
        $toStopId = isset($input['to_stop_id']) ? (int) $input['to_stop_id'] : null;
        $access = null;
        $egress = null;

        if ($fromCoordinate !== null) {
            $resolved = $this->resolveCoordinateStop($data, $fromCoordinate);
            $fromStopId = $resolved['stop']['id'];
            $access = $this->walkingLeg($fromCoordinate, $resolved['stop'], $resolved['walking'], 'access');
        }

        if ($toCoordinate !== null) {
            $resolved = $this->resolveCoordinateStop($data, $toCoordinate);
            $toStopId = $resolved['stop']['id'];
            $egress = $this->walkingLeg($toCoordinate, $resolved['stop'], $resolved['walking'], 'egress');
        }

        if (! $fromStopId || ! $toStopId || ! isset($data['stops'][$fromStopId], $data['stops'][$toStopId])) {
            // A stop created after the last manual refresh should not make the endpoint fail.
            $data = $this->cache->refresh();
        }

        if (! $fromStopId || ! $toStopId || ! isset($data['stops'][$fromStopId], $data['stops'][$toStopId])) {
            throw new \InvalidArgumentException('Selected stop is not available in the transit cache yet');
        }

        if ($fromStopId === $toStopId) {
            throw new \InvalidArgumentException('Start and end stops cannot be the same');
        }

        $options = $this->journeyOptions($data, $fromStopId, $toStopId);

        return array_map(function (array $option) use ($access, $egress) {
            $payload = $this->apiOption($option);
            $payload['access'] = $access;
            $payload['egress'] = $egress;
            $payload['total_walking_distance_km'] = round((float) (($access['distance_km'] ?? 0) + ($egress['distance_km'] ?? 0)), 2);
            $payload['total_walking_duration_min'] = round((float) (($access['duration_min'] ?? 0) + ($egress['duration_min'] ?? 0)), 1);

            return $payload;
        }, array_slice($options, 0, 5));
    }

    /** @return array<int, array<int, array<string, mixed>>> */
    private function journeyOptions(array $data, int $startStopId, int $endStopId): array
    {
        $routes = $data['routes'];
        $directPaths = [];

        foreach ($routes as $route) {
            $stopIds = $this->routeStopIds($route);
            $startIndex = array_search($startStopId, $stopIds, true);
            $endIndex = array_search($endStopId, $stopIds, true);
            if ($startIndex !== false && $endIndex !== false && $startIndex < $endIndex) {
                $directPaths[] = [$this->leg($data, $route, $startStopId, $endStopId)];
            }
        }

        if ($directPaths !== []) {
            return $directPaths;
        }

        $transferPenalty = 5.0;
        $distances = array_fill_keys(array_map('intval', array_keys($data['stops'])), INF);
        $distances[$startStopId] = 0.0;
        $predecessors = [];
        $queue = new SplPriorityQueue;
        $queue->insert($startStopId, 0);

        while (! $queue->isEmpty()) {
            $u = (int) $queue->extract();
            if ($u === $endStopId) {
                break;
            }

            foreach ($this->routesServingStop($data, $u) as $route) {
                $stopIds = $this->routeStopIds($route);
                $uIndex = array_search($u, $stopIds, true);
                if ($uIndex === false) {
                    continue;
                }

                $accumulatedDistance = 0.0;
                for ($i = $uIndex + 1; $i < count($stopIds); $i++) {
                    $accumulatedDistance += (float) ($route['path']['legs'][$i - 1]['distance_km'] ?? 0);
                    $target = $stopIds[$i];
                    $alt = $distances[$u] + $accumulatedDistance + $transferPenalty;

                    if ($alt < ($distances[$target] ?? INF)) {
                        $distances[$target] = $alt;
                        $predecessors[$target] = ['from' => $u, 'route' => $route];
                        $queue->insert($target, -$alt);
                    }
                }
            }
        }

        $transferPath = [];
        $current = $endStopId;
        $guard = 0;
        while (isset($predecessors[$current]) && $guard++ < 100) {
            $step = $predecessors[$current];
            array_unshift($transferPath, $this->leg($data, $step['route'], (int) $step['from'], (int) $current));
            $current = (int) $step['from'];
        }

        $options = $directPaths;
        if (count($transferPath) > 1) {
            $options[] = $transferPath;
        }

        $unique = [];
        foreach ($options as $option) {
            $key = implode('-', array_map(fn (array $leg) => $leg['route']['id'].':'.$leg['from']['id'].'-'.$leg['to']['id'], $option));
            $unique[$key] ??= $option;
        }

        return array_values($unique);
    }

    /** @return array<string, mixed> */
    private function leg(array $data, array $route, int $fromStopId, int $toStopId): array
    {
        $stopIds = $this->routeStopIds($route);
        $startIndex = array_search($fromStopId, $stopIds, true);
        $endIndex = array_search($toStopId, $stopIds, true);
        $fare = $this->fareForLeg($route, $fromStopId, $toStopId);
        $distance = 0.0;
        for ($i = $startIndex + 1; $i <= $endIndex; $i++) {
            $distance += (float) ($route['path']['legs'][$i - 1]['distance_km'] ?? 0);
        }

        return [
            'route' => ['id' => $route['id'], 'name' => $route['name'], 'direction' => $route['direction'], 'buses' => $route['buses'] ?? []],
            'from' => $data['stops'][$fromStopId],
            'to' => $data['stops'][$toStopId],
            'fare' => $fare,
            'distance' => $distance,
            'distance_source' => $route['path']['source'],
            'intermediates' => array_slice(array_column($route['stops'], 'name'), $startIndex + 1, max(0, $endIndex - $startIndex - 1)),
            'stops' => array_map(fn ($stop) => [
                'id' => $stop['stop_id'] ?? null,
                'name' => $stop['name'],
                'latitude' => (float) $stop['latitude'],
                'longitude' => (float) $stop['longitude'],
            ], array_slice($route['stops'], $startIndex, $endIndex - $startIndex + 1)),
            'from_available_lines' => $this->availableLines($data, $fromStopId),
            'to_available_lines' => $this->availableLines($data, $toStopId),
        ];
    }

    private function fareForLeg(array $route, int $fromStopId, int $toStopId): ?float
    {
        $routeStopByStopId = [];
        foreach ($route['stops'] as $stop) {
            $routeStopByStopId[(int) $stop['stop_id']] = (int) $stop['route_stop_id'];
        }
        $fromRouteStopId = $routeStopByStopId[$fromStopId] ?? null;
        $toRouteStopId = $routeStopByStopId[$toStopId] ?? null;
        if (! $fromRouteStopId || ! $toRouteStopId) {
            return null;
        }

        $fares = collect($route['fares'] ?? [])
            ->where('status', 'approved')
            ->sortByDesc(fn (array $fare) => $fare['effective_from'] ?? '');
        foreach ($fares as $fare) {
            foreach ($fare['matrices'] as $matrix) {
                if ((int) $matrix[0] === $fromRouteStopId && (int) $matrix[1] === $toRouteStopId) {
                    return (float) $matrix[2];
                }
            }
        }

        return null;
    }

    /** @return array{latitude: float, longitude: float}|null */
    private function coordinate(array $input, string $prefix): ?array
    {
        if (! isset($input[$prefix.'_latitude'], $input[$prefix.'_longitude'])) {
            return null;
        }

        return [
            'latitude' => (float) $input[$prefix.'_latitude'],
            'longitude' => (float) $input[$prefix.'_longitude'],
        ];
    }

    /**
     * Resolve a customer coordinate to the stop they should actually use.
     * Candidates are ranked by crow-fly distance first, then re-ranked by real
     * walking-network distance when the foot router is available — a stop that
     * looks closest on the map can be much farther on foot (rivers, divided
     * roads, dead ends). Metrics fall back to straight-line estimates whenever
     * precise routing is unavailable so journey planning never breaks.
     *
     * @param  array{latitude: float, longitude: float}  $coordinate
     * @return array{stop: array<string, mixed>, walking: array{distance_km: float, duration_min: float, source: string, geometry: array<int, mixed>}}
     */
    private function resolveCoordinateStop(array $data, array $coordinate): array
    {
        $nearest = $this->closestStops($data, $coordinate['latitude'], $coordinate['longitude'], 5);
        $chosen = $nearest[0];

        $table = $this->walkingRouter->walkingTable(
            $coordinate['latitude'],
            $coordinate['longitude'],
            array_column($nearest, 'stop')
        );
        if ($table !== null) {
            $bestIndex = null;
            $bestDistance = INF;
            foreach ($table as $index => $entry) {
                if ($entry !== null && $entry['distance_km'] < $bestDistance) {
                    $bestDistance = $entry['distance_km'];
                    $bestIndex = $index;
                }
            }
            if ($bestIndex !== null) {
                $chosen = $nearest[$bestIndex];
            }
        }

        $stop = $chosen['stop'];
        $route = $this->walkingRouter->walkingRoute(
            $coordinate['latitude'],
            $coordinate['longitude'],
            (float) $stop['latitude'],
            (float) $stop['longitude']
        );

        if ($route !== null) {
            $walking = [
                'distance_km' => $route['distance_km'],
                'duration_min' => $route['duration_min'],
                'source' => 'walking_network',
                'geometry' => $route['geometry'],
            ];
        } else {
            $distance = round($chosen['distance_km'], 2);
            $walking = [
                'distance_km' => $distance,
                'duration_min' => round($distance / 5 * 60, 1), // 5 km/h walking estimate
                'source' => 'straight_line',
                'geometry' => [],
            ];
        }

        return ['stop' => $stop, 'walking' => $walking];
    }

    /**
     * The N closest stops by straight-line distance, ascending.
     *
     * @return array<int, array{stop: array<string, mixed>, distance_km: float}>
     */
    private function closestStops(array $data, float $latitude, float $longitude, int $limit): array
    {
        $ranked = [];
        foreach ($data['stops'] as $stop) {
            $ranked[] = [
                'stop' => $stop,
                'distance_km' => $this->haversine($latitude, $longitude, (float) $stop['latitude'], (float) $stop['longitude']),
            ];
        }

        if ($ranked === []) {
            throw new \InvalidArgumentException('No transit stops are available');
        }

        usort($ranked, fn (array $a, array $b) => $a['distance_km'] <=> $b['distance_km']);

        return array_slice($ranked, 0, $limit);
    }

    /**
     * @param  array{distance_km: float, duration_min: float, source: string, geometry: array<int, mixed>}  $walking
     *
     * @return array<string, mixed>
     */
    private function walkingLeg(array $coordinate, array $stop, array $walking, string $type): array
    {
        $distance = $walking['distance_km'];
        $duration = $walking['duration_min'];
        $instruction = $type === 'access'
            ? "Walk {$distance} km (about {$duration} min) to {$stop['name']}"
            : "Walk {$distance} km (about {$duration} min) from {$stop['name']} to your destination";
        if ($distance <= 0.05) {
            $instruction = $type === 'access' ? "You are already at {$stop['name']}" : 'Your destination is at this stop';
        }

        return [
            'type' => 'walking',
            'instruction' => $instruction,
            'distance_km' => $distance,
            'duration_min' => $duration,
            'distance_source' => $walking['source'],
            'geometry' => $walking['geometry'],
            'stop' => [
                'id' => $stop['id'],
                'name' => $stop['name'],
                'latitude' => $stop['latitude'],
                'longitude' => $stop['longitude'],
            ],
            'coordinate' => $coordinate,
        ];
    }

    private function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $earthRadius * 2 * asin(min(1, sqrt($a)));
    }

    /** @return array<int, array<string, mixed>> */
    private function routesServingStop(array $data, int $stopId): array
    {
        if (isset($data['routes_by_stop'][$stopId])) {
            return array_map(fn (int $index) => $data['routes'][$index], $data['routes_by_stop'][$stopId]);
        }

        return array_values(array_filter($data['routes'], fn (array $route) => in_array($stopId, $this->routeStopIds($route), true)));
    }

    /** @return array<int, string> */
    private function availableLines(array $data, int $stopId): array
    {
        $lines = [];
        foreach ($data['routes'] as $route) {
            if (in_array($stopId, $this->routeStopIds($route), true)) {
                $lines[] = $route['name'];
            }
        }

        return array_slice(array_values(array_unique($lines)), 0, 5);
    }

    /** @return array<int, int> */
    private function routeStopIds(array $route): array
    {
        return array_map('intval', array_column($route['stops'], 'stop_id'));
    }

    /** @param  array<int, array<string, mixed>>  $option */
    private function apiOption(array $option): array
    {
        $fares = array_column($option, 'fare');
        $complete = ! in_array(null, $fares, true);
        $totalFare = $complete ? array_sum($fares) : null;

        return [
            'total_fare_pts' => $totalFare,
            'total_fare' => $this->farePayload($totalFare, $complete),
            'total_distance_km' => round((float) array_sum(array_column($option, 'distance')), 2),
            'legs' => array_map(function (array $leg) {
                return [
                    'route_id' => $leg['route']['id'],
                    'route_name' => $leg['route']['name'],
                    'buses' => $leg['route']['buses'] ?? [],
                    'direction' => $leg['route']['direction'],
                    'fare_pts' => $leg['fare'],
                    'fare' => $this->farePayload($leg['fare'], $leg['fare'] !== null),
                    'fare_available' => $leg['fare'] !== null,
                    'distance_km' => round((float) $leg['distance'], 2),
                    'distance_source' => $leg['distance_source'],
                    'from_stop_id' => $leg['from']['id'],
                    'from_stop' => $leg['from']['name'],
                    'to_stop_id' => $leg['to']['id'],
                    'to_stop' => $leg['to']['name'],
                    'intermediates' => $leg['intermediates'],
                    'stops' => $leg['stops'] ?? [],
                    'geometry' => $this->legGeometry($leg),
                    'from_available_lines' => $leg['from_available_lines'],
                    'to_available_lines' => $leg['to_available_lines'],
                ];
            }, $option),
        ];
    }

    /**
     * Road-snapped geometry for a leg's ordered stop sequence. Resolved per
     * final journey option only — never inside pathfinding — and cached by
     * the routing layer, so repeated searches cost nothing. Null when the
     * routing backend is unavailable; clients then fall back to stop-to-stop
     * lines, matching the straight_line degradation elsewhere.
     *
     * @return array<string, mixed>|null
     */
    private function legGeometry(array $leg): ?array
    {
        $points = collect($leg['stops'] ?? [])
            ->filter(fn ($stop) => isset($stop['latitude'], $stop['longitude']))
            ->map(fn ($stop) => ['lat' => (float) $stop['latitude'], 'lng' => (float) $stop['longitude']])
            ->values()
            ->all();

        if (count($points) < 2) {
            return null;
        }

        // Full-span legs reuse the route's cached road path — zero runtime
        // routing calls for the common end-to-end case. Partial spans fall
        // back to a targeted routing call, itself cache-backed.
        $routes = collect($this->cache->load()['routes'] ?? []);
        $route = $routes->firstWhere('id', $leg['route']['id'] ?? null);
        if ($route !== null) {
            $routeStops = collect($route['stops'] ?? []);
            $legStopIds = array_column($leg['stops'] ?? [], 'id');
            $routeStopIds = $routeStops->map(fn ($stop) => $stop['stop_id'] ?? null)->all();
            if (
                count($legStopIds) === count($routeStopIds)
                && $legStopIds === $routeStopIds
                && ($route['path']['source'] ?? null) === 'road'
            ) {
                return [
                    'source' => 'road',
                    'distance_km' => round((float) ($route['path']['distance_km'] ?? 0), 2),
                    'duration_min' => isset($route['path']['duration_min'])
                        ? round((float) $route['path']['duration_min'], 1)
                        : null,
                    'coordinates' => $route['path']['coordinates'] ?? [],
                    'legs' => [],
                ];
            }
        }

        try {
            return $this->routePath->apiPayload($this->routePath->forPoints($points));
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array<string, mixed> */
    private function farePayload(?float $amount, bool $complete): array
    {
        return [
            'amount' => $amount,
            'unit' => 'pts',
            'complete' => $complete,
            'formatted' => $amount === null ? 'Fare unavailable' : $this->formatAmount($amount).' pts',
        ];
    }

    private function formatAmount(float $amount): string
    {
        return rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
    }
}
