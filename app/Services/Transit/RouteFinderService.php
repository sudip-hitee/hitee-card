<?php

namespace App\Services\Transit;

use App\Models\FareDiscount;
use App\Models\VehicleType;
use App\Services\RoutePathService;
use SplPriorityQueue;

class RouteFinderService
{
    public function __construct(
        private TransitRouteCache $cache,
        private WalkingRouter $walkingRouter,
        private RoutePathService $routePath,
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
        $passengerCategory = $input['passenger_category'] ?? 'standard';
        $discountRows = FareDiscount::currentlyEffective()->get();
        $vehicleTypes = VehicleType::all()->keyBy('key');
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

        $options = array_slice($this->journeyOptions($data, $fromStopId, $toStopId), 0, 5);

        // Road geometry resolves in one pooled routing batch across every
        // leg of every final option. Resolving sequentially multiplies
        // routing latency by leg count and pushes the request past client
        // timeouts; identical waypoint sequences collapse into one call.
        $waypointSets = [];
        $legKeys = [];
        foreach ($options as $optionIndex => $option) {
            foreach ($option as $legIndex => $leg) {
                $points = collect($leg['stops'] ?? [])
                    ->filter(fn ($stop) => isset($stop['latitude'], $stop['longitude']))
                    ->map(fn ($stop) => ['lat' => (float) $stop['latitude'], 'lng' => (float) $stop['longitude']])
                    ->values()
                    ->all();
                if (count($points) < 2) {
                    continue;
                }
                $fingerprint = md5((string) json_encode($points));
                if (! array_key_exists($fingerprint, $waypointSets)) {
                    $waypointSets[$fingerprint] = $points;
                }
                $legKeys["{$optionIndex}-{$legIndex}"] = $fingerprint;
            }
        }

        $geometries = [];
        if ($waypointSets !== []) {
            try {
                foreach ($this->routePath->forPointSets($waypointSets) as $fingerprint => $path) {
                    $geometries[$fingerprint] = $this->routePath->apiPayload($path);
                }
            } catch (\Throwable) {
                $geometries = [];
            }
        }

        $payloads = [];
        foreach ($options as $optionIndex => $option) {
            $legGeometries = [];
            foreach ($option as $legIndex => $leg) {
                $fingerprint = $legKeys["{$optionIndex}-{$legIndex}"] ?? null;
                $legGeometries[$legIndex] = $fingerprint !== null
                    ? ($geometries[$fingerprint] ?? null)
                    : null;
            }
            $payload = $this->apiOption($option, $legGeometries, $passengerCategory, $discountRows, $vehicleTypes);
            $payload['access'] = $access;
            $payload['egress'] = $egress;
            $payload['total_walking_distance_km'] = round((float) (($access['distance_km'] ?? 0) + ($egress['distance_km'] ?? 0)), 2);
            $payload['total_walking_duration_min'] = round((float) (($access['duration_min'] ?? 0) + ($egress['duration_min'] ?? 0)), 1);
            $payloads[] = $payload;
        }

        return $payloads;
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
    /**
     * @param  array<int, array<string, mixed>|null>  $legGeometries
     */
    private function apiOption(array $option, array $legGeometries = [], string $passengerCategory = 'standard', $discountRows = null, $vehicleTypes = null): array
    {
        $fares = array_column($option, 'fare');
        $complete = ! in_array(null, $fares, true);
        $totalFare = $complete ? array_sum($fares) : null;

        $legPayloads = array_values(array_map(function (int $legIndex) use ($option, $legGeometries, $passengerCategory, $discountRows, $vehicleTypes) {
            $leg = $option[$legIndex];
            $vehicleType = $this->dominantVehicleType($leg['route']['buses'] ?? []);
            $typeRow = $vehicleTypes[$vehicleType] ?? null;
            $discountPercent = $discountRows !== null
                ? FareDiscount::percentForRows($discountRows, $passengerCategory, $vehicleType)
                : 0;
            $discounted = $leg['fare'] !== null && $discountPercent > 0
                ? round($leg['fare'] * (100 - $discountPercent) / 100)
                : $leg['fare'];

            return [
                'route_id' => $leg['route']['id'],
                'route_name' => $leg['route']['name'],
                'buses' => $leg['route']['buses'] ?? [],
                'direction' => $leg['route']['direction'],
                'vehicle_type' => $vehicleType,
                'vehicle_type_label' => $typeRow?->label ?? ucfirst(str_replace('_', ' ', $vehicleType)),
                // Anything already carrying Hitee validators takes the card;
                // the type-level flag only ever tightens that default.
                'supports_nfc' => $typeRow?->supports_nfc ?? true,
                'fare_pts' => $leg['fare'],
                'fare' => $this->farePayload($leg['fare'], $leg['fare'] !== null),
                'fare_available' => $leg['fare'] !== null,
                'discount_percent' => $discountPercent,
                'discounted_fare_pts' => $discounted,
                'discounted_fare' => $this->farePayload($discounted, $leg['fare'] !== null),
                'distance_km' => round((float) $leg['distance'], 2),
                'distance_source' => $leg['distance_source'],
                'from_stop_id' => $leg['from']['id'],
                'from_stop' => $leg['from']['name'],
                'to_stop_id' => $leg['to']['id'],
                'to_stop' => $leg['to']['name'],
                'intermediates' => $leg['intermediates'],
                'stops' => $leg['stops'] ?? [],
                'geometry' => $legGeometries[$legIndex] ?? null,
                'from_available_lines' => $leg['from_available_lines'],
                'to_available_lines' => $leg['to_available_lines'],
            ];
        }, array_keys($option)));

        $discountedFares = array_column($legPayloads, 'discounted_fare_pts');
        $discountedComplete = ! in_array(null, $discountedFares, true);
        $totalDiscounted = $discountedComplete ? array_sum($discountedFares) : null;

        return [
            'total_fare_pts' => $totalFare,
            'total_fare' => $this->farePayload($totalFare, $complete),
            'total_discounted_fare_pts' => $totalDiscounted,
            'total_discounted_fare' => $this->farePayload($totalDiscounted, $discountedComplete),
            'passenger_category' => $passengerCategory,
            'total_distance_km' => round((float) array_sum(array_column($option, 'distance')), 2),
            'legs' => $legPayloads,
        ];
    }

    /**
     * The vehicle class a route leg is operated by — the most common type
     * across the route's fleet-backed buses, defaulting to 'bus'. Mixed
     * fleets are rare in practice; the dominant type is what the rider
     * will almost certainly board.
     *
     * @param  array<int, array<string, mixed>>  $buses
     */
    private function dominantVehicleType(array $buses): string
    {
        $counts = [];
        foreach ($buses as $bus) {
            $type = $bus['vehicle_type'] ?? 'bus';
            $counts[$type] = ($counts[$type] ?? 0) + 1;
        }
        if ($counts === []) {
            return 'bus';
        }
        arsort($counts);

        return (string) array_key_first($counts);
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
