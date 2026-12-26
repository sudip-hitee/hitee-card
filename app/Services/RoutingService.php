<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Road-network distances via an OSRM-compatible routing backend.
 *
 * Returns null when the backend is disabled or unreachable so callers can
 * fall back to straight-line distance — matching the frontend behaviour of
 * drawing a straight line when OSRM fails.
 */
class RoutingService
{
    /**
     * Max destinations per table request — keeps requests under the public
     * demo server's table-size limit and self-hosted defaults.
     */
    private const CHUNK_SIZE = 90;

    /**
     * Road distances/durations from one origin to many destinations.
     *
     * @param  array<int, array{lat: float, lng: float}>  $destinations
     * @return array<int, array{distance_km: float, duration_min: float|null}|null>|null
     *                                                                                   One entry per destination (a null entry means that destination
     *                                                                                   is unroutable), or null when the backend is unavailable.
     */
    public function distancesFrom(float $originLat, float $originLng, array $destinations): ?array
    {
        $destinations = array_values($destinations);
        if ($destinations === []) {
            return [];
        }
        if ($this->baseUrl() === '') {
            return null;
        }

        $results = [];
        foreach (array_chunk($destinations, self::CHUNK_SIZE) as $chunkIndex => $chunk) {
            $matrix = $this->fetchTable($originLat, $originLng, $chunk);
            if ($matrix === null) {
                return null;
            }
            foreach ($chunk as $i => $_) {
                $results[$chunkIndex * self::CHUNK_SIZE + $i] = $matrix[$i] ?? null;
            }
        }

        return $results;
    }

    /**
     * Road-following route through an ordered set of waypoints.
     *
     * @param  array<int, array{lat: float, lng: float}>  $waypoints
     * @return array{coordinates: array<int, array{latitude: float, longitude: float}>, distance_km: float, duration_min: float|null, legs: array<int, array{distance_km: float, duration_min: float|null}>}|null
     */
    public function routeThrough(array $waypoints): ?array
    {
        return $this->routesThrough([$waypoints])[0] ?? null;
    }

    /**
     * Road-following routes for many ordered waypoint sets, fetched concurrently.
     * Keys are preserved so callers can use route IDs.
     *
     * Each consecutive stop pair is routed as an isolated two-point leg rather
     * than feeding the whole sequence to one multi-waypoint request. OSRM's
     * multi-waypoint routing treats the trip as continuous, and one-way or
     * turn restrictions at intermediate stops then force phantom detours that
     * no vehicle actually drives (a bus standing at the curb may depart in any
     * direction). Two-point legs are immune to that artifact, cache per pair —
     * shared corridors across routes reuse them — and fail independently, so
     * one unroutable leg degrades to a straight segment instead of poisoning
     * the whole route.
     *
     * @param  array<array-key, array<int, array{lat: float, lng: float}>>  $waypointSets
     * @return array<array-key, array<string, mixed>|null>
     */
    public function routesThrough(array $waypointSets, bool $includeGeometry = true): array
    {
        $results = [];
        $setPairs = [];
        $pairLookup = [];

        foreach ($waypointSets as $key => $waypoints) {
            $waypoints = $this->normalizeWaypoints($waypoints);
            if (count($waypoints) < 2 || $this->baseUrl() === '') {
                $results[$key] = null;

                continue;
            }

            $setPairs[$key] = [];
            for ($i = 1; $i < count($waypoints); $i++) {
                $from = $waypoints[$i - 1];
                $to = $waypoints[$i];
                $pairKey = "{$from['lng']},{$from['lat']};{$to['lng']},{$to['lat']}";
                $pairLookup[$pairKey] = ['from' => $from, 'to' => $to];
                $setPairs[$key][] = $pairKey;
            }
        }

        $legResults = $this->legsThrough($pairLookup, $includeGeometry);

        foreach ($setPairs as $key => $pairKeys) {
            $results[$key] = $this->assembleRoute($pairKeys, $pairLookup, $legResults);
        }

        return $results;
    }

    /**
     * Fetch every unique stop pair as an isolated two-point leg, using the
     * per-pair cache where warm and pooling the rest concurrently.
     *
     * @param  array<string, array{from: array{lat: float, lng: float}, to: array{lat: float, lng: float}}>  $pairLookup
     * @return array<string, array<string, mixed>|null>
     */
    private function legsThrough(array $pairLookup, bool $includeGeometry): array
    {
        $legs = [];
        $missing = [];
        $ttl = $this->pathCacheTtl();

        foreach ($pairLookup as $pairKey => $pair) {
            if ($pair['from']['lat'] === $pair['to']['lat'] && $pair['from']['lng'] === $pair['to']['lng']) {
                $legs[$pairKey] = [
                    'coordinates' => [],
                    'distance_km' => 0.0,
                    'duration_min' => 0.0,
                ];

                continue;
            }

            if ($ttl > 0 && ($cached = Cache::get($this->routeCacheKey($pairKey, $includeGeometry))) !== null) {
                $legs[$pairKey] = $cached;
            } else {
                $missing[$pairKey] = true;
            }
        }

        if ($missing !== []) {
            $profile = config('services.osrm.profile', 'driving');
            $timeout = (float) config('services.osrm.timeout', 4);
            $baseUrl = $this->baseUrl();
            $responses = Http::pool(function ($pool) use ($missing, $profile, $timeout, $includeGeometry, $baseUrl) {
                foreach (array_keys($missing) as $pairKey) {
                    $pool->as($pairKey)->timeout($timeout)->get(
                        "{$baseUrl}/route/v1/{$profile}/{$pairKey}",
                        ['overview' => $includeGeometry ? 'full' : 'false', 'geometries' => 'geojson', 'steps' => 'false']
                    );
                }
            }, 5);

            foreach (array_keys($missing) as $pairKey) {
                $response = $responses[$pairKey] ?? null;
                $leg = $response instanceof Response
                    ? $this->parseLegResponse($response, $includeGeometry)
                    : null;

                if ($leg !== null && $ttl > 0) {
                    Cache::put($this->routeCacheKey($pairKey, $includeGeometry), $leg, $ttl);
                }

                $legs[$pairKey] = $leg;
            }
        }

        return $legs;
    }

    /**
     * Concatenate per-leg results into one continuous path. Legs that failed
     * to route degrade to a straight segment with haversine distance so the
     * legs array always aligns with the stop sequence; a route whose legs all
     * failed reports null so callers fall back to their straight-line path.
     *
     * @param  array<int, string>  $pairKeys
     * @param  array<string, array{from: array{lat: float, lng: float}, to: array{lat: float, lng: float}}>  $pairLookup
     * @param  array<string, array<string, mixed>|null>  $legResults
     * @return array<string, mixed>|null
     */
    private function assembleRoute(array $pairKeys, array $pairLookup, array $legResults): ?array
    {
        $coordinates = [];
        $legs = [];
        $distance = 0.0;
        $duration = 0.0;
        $durationComplete = true;
        $routedLegs = 0;

        foreach ($pairKeys as $pairKey) {
            $pair = $pairLookup[$pairKey];
            $leg = $legResults[$pairKey] ?? null;

            if ($leg !== null) {
                $routedLegs++;
                $legCoordinates = $leg['coordinates'] ?? [];
                $legDistance = (float) $leg['distance_km'];
                $legDuration = $leg['duration_min'] ?? null;
            } else {
                $legCoordinates = [
                    ['latitude' => $pair['from']['lat'], 'longitude' => $pair['from']['lng']],
                    ['latitude' => $pair['to']['lat'], 'longitude' => $pair['to']['lng']],
                ];
                $legDistance = $this->haversineKm($pair['from'], $pair['to']);
                $legDuration = null;
            }

            foreach ($legCoordinates as $index => $coordinate) {
                if ($coordinates !== [] && $index === 0) {
                    $last = end($coordinates);
                    if ($last['latitude'] === $coordinate['latitude'] && $last['longitude'] === $coordinate['longitude']) {
                        continue;
                    }
                }
                $coordinates[] = $coordinate;
            }

            $distance += $legDistance;
            if ($legDuration === null) {
                $durationComplete = false;
            } else {
                $duration += $legDuration;
            }
            $legs[] = ['distance_km' => $legDistance, 'duration_min' => $legDuration];
        }

        if ($routedLegs === 0) {
            return null;
        }

        return [
            'coordinates' => $coordinates,
            'distance_km' => $distance,
            'duration_min' => $durationComplete ? $duration : null,
            'legs' => $legs,
        ];
    }

    /**
     * Parse one isolated two-point leg response into the shared leg shape.
     *
     * @return array{coordinates: array<int, array{latitude: float, longitude: float}>, distance_km: float, duration_min: float|null}|null
     */
    private function parseLegResponse(Response $response, bool $includeGeometry): ?array
    {
        $route = $this->parseRouteResponse($response, $includeGeometry);
        if ($route === null) {
            return null;
        }

        return [
            'coordinates' => $route['coordinates'],
            'distance_km' => (float) $route['distance_km'],
            'duration_min' => $route['duration_min'],
        ];
    }

    /**
     * @param  array{lat: float, lng: float}  $from
     * @param  array{lat: float, lng: float}  $to
     */
    private function haversineKm(array $from, array $to): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($to['lat'] - $from['lat']);
        $dLng = deg2rad($to['lng'] - $from['lng']);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($from['lat'])) * cos(deg2rad($to['lat'])) * sin($dLng / 2) * sin($dLng / 2);

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * @param  array<int, array{lat: float, lng: float}>  $destinations
     * @return array<int, array{distance_km: float, duration_min: float|null}|null>|null
     */
    private function fetchTable(float $lat, float $lng, array $destinations): ?array
    {
        $coords = "{$lng},{$lat}";
        foreach ($destinations as $d) {
            $coords .= ";{$d['lng']},{$d['lat']}";
        }
        $destIndexes = implode(';', range(1, count($destinations)));

        $ttl = (int) config('services.osrm.cache_ttl', 300);
        $cacheKey = 'osrm_table:'.md5(config('services.osrm.profile', 'driving').'|'.$coords);

        if ($ttl > 0 && ($cached = Cache::get($cacheKey)) !== null) {
            return $cached;
        }

        $table = $this->requestTable($coords, $destIndexes);
        if ($table !== null && $ttl > 0) {
            Cache::put($cacheKey, $table, $ttl);
        }

        return $table;
    }

    /**
     * @return array<int, array{distance_km: float, duration_min: float|null}|null>|null
     */
    private function requestTable(string $coords, string $destIndexes): ?array
    {
        $profile = config('services.osrm.profile', 'driving');

        try {
            $response = Http::timeout((float) config('services.osrm.timeout', 4))
                ->get("{$this->baseUrl()}/table/v1/{$profile}/{$coords}", [
                    'sources' => '0',
                    'destinations' => $destIndexes,
                    'annotations' => 'distance,duration',
                    'skip_waypoints' => 'true',
                ]);
        } catch (\Throwable $e) {
            Log::warning('RoutingService: request failed', ['error' => $e->getMessage()]);

            return null;
        }

        if (! $response->ok() || $response->json('code') !== 'Ok') {
            Log::warning('RoutingService: bad response', [
                'status' => $response->status(),
                'code' => $response->json('code'),
            ]);

            return null;
        }

        $distances = $response->json('distances.0') ?? [];
        $durations = $response->json('durations.0') ?? [];

        return collect($distances)->map(fn ($meters, $i) => $meters === null ? null : [
            'distance_km' => $meters / 1000,
            'duration_min' => isset($durations[$i]) && $durations[$i] !== null ? $durations[$i] / 60 : null,
        ])->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function parseRouteResponse(Response $response, bool $includeGeometry = true): ?array
    {
        if (! $response->ok() || $response->json('code') !== 'Ok') {
            Log::warning('RoutingService: bad route response', [
                'status' => $response->status(),
                'code' => $response->json('code'),
            ]);

            return null;
        }

        $geometry = $response->json('routes.0.geometry.coordinates');
        if ($includeGeometry && (! is_array($geometry) || count($geometry) < 2)) {
            return null;
        }

        return [
            'coordinates' => $includeGeometry ? collect($geometry)
                ->filter(fn ($coordinate) => is_array($coordinate) && count($coordinate) >= 2)
                ->map(fn ($coordinate) => [
                    'latitude' => (float) $coordinate[1],
                    'longitude' => (float) $coordinate[0],
                ])->values()->all() : [],
            'distance_km' => ((float) $response->json('routes.0.distance', 0)) / 1000,
            'duration_min' => is_numeric($response->json('routes.0.duration'))
                ? ((float) $response->json('routes.0.duration')) / 60
                : null,
            'legs' => collect($response->json('routes.0.legs') ?? [])->map(fn ($leg) => [
                'distance_km' => ((float) ($leg['distance'] ?? 0)) / 1000,
                'duration_min' => isset($leg['duration']) && $leg['duration'] !== null ? ((float) $leg['duration']) / 60 : null,
            ])->all(),
        ];
    }

    /**
     * @param  array<int, array{lat: float, lng: float}>  $waypoints
     * @return array<int, array{lat: float, lng: float}>
     */
    private function normalizeWaypoints(array $waypoints): array
    {
        return collect($waypoints)
            ->filter(fn ($point) => isset($point['lat'], $point['lng']) && is_numeric($point['lat']) && is_numeric($point['lng']))
            ->map(fn ($point) => ['lat' => (float) $point['lat'], 'lng' => (float) $point['lng']])
            ->values()
            ->all();
    }

    private function routeCacheKey(string $coords, bool $includeGeometry = true): string
    {
        return 'osrm_route:'.md5($this->baseUrl().'|'.config('services.osrm.profile', 'driving').'|'.($includeGeometry ? 'geom' : 'meta').'|'.$coords);
    }

    private function pathCacheTtl(): int
    {
        return (int) config('services.osrm.path_cache_ttl', 86400);
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.osrm.base_url', ''), '/');
    }
}
