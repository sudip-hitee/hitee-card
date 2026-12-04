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
     * @param  array<array-key, array<int, array{lat: float, lng: float}>>  $waypointSets
     * @return array<array-key, array<string, mixed>|null>
     */
    public function routesThrough(array $waypointSets, bool $includeGeometry = true): array
    {
        $results = [];
        $missing = [];

        foreach ($waypointSets as $key => $waypoints) {
            $waypoints = $this->normalizeWaypoints($waypoints);
            if (count($waypoints) < 2 || $this->baseUrl() === '') {
                $results[$key] = null;

                continue;
            }

            $coords = implode(';', array_map(fn ($point) => "{$point['lng']},{$point['lat']}", $waypoints));
            $ttl = $this->pathCacheTtl();
            $cacheKey = $this->routeCacheKey($coords);

            if ($ttl > 0 && ($cached = Cache::get($cacheKey)) !== null) {
                $results[$key] = $cached;
            } else {
                $missing[$key] = $coords;
            }
        }

        if ($missing === []) {
            return $results;
        }

        $profile = config('services.osrm.profile', 'driving');
        $timeout = (float) config('services.osrm.timeout', 4);
        $responses = Http::pool(function ($pool) use ($missing, $profile, $timeout, $includeGeometry) {
            foreach ($missing as $key => $coords) {
                $pool->as((string) $key)->timeout($timeout)->get(
                    "{$this->baseUrl()}/route/v1/{$profile}/{$coords}",
                    ['overview' => $includeGeometry ? 'full' : 'false', 'geometries' => 'geojson', 'steps' => 'false']
                );
            }
        }, 5);

        foreach ($missing as $key => $coords) {
            $response = $responses[$key] ?? null;
            $route = $response instanceof Response
                ? $this->parseRouteResponse($response, $includeGeometry)
                : null;

            if ($route !== null && ($ttl = $this->pathCacheTtl()) > 0) {
                Cache::put($this->routeCacheKey($coords), $route, $ttl);
            }

            $results[$key] = $route;
        }

        return $results;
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

    private function routeCacheKey(string $coords): string
    {
        return 'osrm_route:'.md5($this->baseUrl().'|'.config('services.osrm.profile', 'driving').'|'.$coords);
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
