<?php

namespace App\Services;

use Illuminate\Support\Collection;

/**
 * Builds an ordered route path, preferring the road network and degrading to
 * straight stop-to-stop lines when routing is unavailable.
 */
class RoutePathService
{
    public function __construct(private RoutingService $routing) {}

    /**
     * @param  Collection<int, object>  $stops
     * @return array<string, mixed>
     */
    public function forStops(Collection $stops): array
    {
        return $this->forPoints($stops->map(fn ($stop) => [
            'lat' => (float) $stop->latitude,
            'lng' => (float) $stop->longitude,
        ])->all());
    }

    /**
     * Build paths for many routes at once. Keys are route IDs.
     *
     * @param  Collection<int, object>  $routes
     * @return array<int, array<string, mixed>>
     */
    public function forRoutes(Collection $routes): array
    {
        $pointSets = $routes->mapWithKeys(fn ($route) => [
            $route->id => $route->stops->map(fn ($stop) => [
                'lat' => (float) $stop->latitude,
                'lng' => (float) $stop->longitude,
            ])->all(),
        ])->all();

        $roadPaths = $this->routing->routesThrough($pointSets);
        $paths = [];

        foreach ($pointSets as $routeId => $points) {
            $road = $roadPaths[$routeId] ?? null;
            $paths[$routeId] = $road !== null
                ? ['source' => 'road'] + $road
                : $this->straightLinePath($points);
        }

        return $paths;
    }

    /**
     * @param  array<int, array{lat: float, lng: float}>  $points
     * @return array<string, mixed>
     */
    public function forPoints(array $points): array
    {
        $points = array_values(array_filter($points, fn ($point) => isset($point['lat'], $point['lng']) && is_numeric($point['lat']) && is_numeric($point['lng'])
        ));

        $road = $this->routing->routeThrough($points);
        if ($road !== null) {
            return ['source' => 'road'] + $road;
        }

        return $this->straightLinePath($points);
    }

    /**
     * Road-following paths for many point sets in one pooled routing batch.
     * Keys are preserved; missing road data degrades per set to the same
     * straight-line path forPoints would produce.
     *
     * @param  array<array-key, array<int, array<string, mixed>>>  $pointSets
     * @return array<array-key, array<string, mixed>>
     */
    public function forPointSets(array $pointSets): array
    {
        $normalized = [];
        foreach ($pointSets as $key => $points) {
            $points = array_values(array_filter($points, fn ($point) => isset($point['lat'], $point['lng']) && is_numeric($point['lat']) && is_numeric($point['lng'])));
            if (count($points) >= 2) {
                $normalized[$key] = $points;
            }
        }

        if ($normalized === []) {
            return [];
        }

        $roads = $this->routing->routesThrough($normalized);
        $paths = [];
        foreach ($normalized as $key => $points) {
            $road = $roads[$key] ?? null;
            $paths[$key] = $road !== null
                ? ['source' => 'road'] + $road
                : $this->straightLinePath($points);
        }

        return $paths;
    }

    /**
     * Build only stop-to-stop leg metadata for route finding. Geometry is
     * intentionally omitted because it can be very large across the network.
     *
     * @param  Collection<int, object>  $routes
     * @return array<int, array<string, mixed>>
     */
    public function legMetadataForRoutes(Collection $routes): array
    {
        $pointSets = $routes->mapWithKeys(fn ($route) => [
            $route->id => $route->stops->map(fn ($stop) => [
                'lat' => (float) $stop->latitude,
                'lng' => (float) $stop->longitude,
            ])->all(),
        ])->all();

        $roadPaths = $this->routing->routesThrough($pointSets, false);
        $paths = [];

        foreach ($pointSets as $routeId => $points) {
            $road = $roadPaths[$routeId] ?? null;
            $path = $road !== null
                ? ['source' => 'road'] + $road
                : $this->straightLinePath($points);

            $paths[$routeId] = [
                'source' => $path['source'],
                'distance_km' => $path['distance_km'],
                'duration_min' => $path['duration_min'] ?? null,
                'legs' => $path['legs'],
            ];
        }

        return $paths;
    }

    /**
     * Distance across consecutive path segments. Indexes use stop positions,
     * so travelling from stop 0 to stop 2 sums legs 0 and 1.
     */
    public function distanceBetweenIndexes(array $path, int $startIndex, int $endIndex): float
    {
        $distance = 0.0;
        for ($i = $startIndex + 1; $i <= $endIndex; $i++) {
            $distance += (float) ($path['legs'][$i - 1]['distance_km'] ?? 0);
        }

        return $distance;
    }

    /**
     * Public API representation of a path.
     *
     * @return array<string, mixed>
     */
    public function apiPayload(array $path): array
    {
        return [
            'source' => $path['source'],
            'distance_km' => round((float) $path['distance_km'], 2),
            'duration_min' => isset($path['duration_min']) && $path['duration_min'] !== null
                ? round((float) $path['duration_min'], 1)
                : null,
            'coordinates' => $path['coordinates'],
            'legs' => collect($path['legs'] ?? [])->map(fn ($leg) => [
                'distance_km' => round((float) ($leg['distance_km'] ?? 0), 2),
                'duration_min' => isset($leg['duration_min']) && $leg['duration_min'] !== null
                    ? round((float) $leg['duration_min'], 1)
                    : null,
            ])->all(),
        ];
    }

    /**
     * @param  array<int, array{lat: float, lng: float}>  $points
     * @return array<string, mixed>
     */
    private function straightLinePath(array $points): array
    {
        $coordinates = array_map(fn ($point) => [
            'latitude' => (float) $point['lat'],
            'longitude' => (float) $point['lng'],
        ], $points);

        $legs = [];
        $distance = 0.0;
        for ($i = 1; $i < count($points); $i++) {
            $legDistance = $this->haversine(
                (float) $points[$i - 1]['lat'],
                (float) $points[$i - 1]['lng'],
                (float) $points[$i]['lat'],
                (float) $points[$i]['lng'],
            );
            $distance += $legDistance;
            $legs[] = ['distance_km' => $legDistance, 'duration_min' => null];
        }

        return [
            'source' => 'straight_line',
            'coordinates' => $coordinates,
            'distance_km' => $distance,
            'duration_min' => null,
            'legs' => $legs,
        ];
    }

    private function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
