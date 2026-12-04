<?php

namespace App\Services\Transit;

use Illuminate\Support\Facades\Http;

/**
 * Precise walking distances along the actual road/footpath network via a
 * self-hosted OSRM foot-profile instance. Every method degrades to null when
 * the service is unconfigured, unreachable, or the coordinate cannot be
 * snapped to the walking network — callers must fall back to straight-line
 * estimates so journey planning never hard-depends on it.
 */
class WalkingRouter
{
    /**
     * Walking metrics from one origin to many candidate stops in a single
     * table call. Returned entries may individually be null when that
     * candidate is unroutable; the whole result is null when the service
     * itself is unavailable.
     *
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array<int, array{distance_km: float, duration_min: float}|null>|null
     */
    public function walkingTable(float $latitude, float $longitude, array $candidates): ?array
    {
        if (! $this->isEnabled() || $candidates === []) {
            return null;
        }

        $coordinates = $longitude.','.$latitude;
        foreach (array_values($candidates) as $candidate) {
            $coordinates .= ';'.((float) $candidate['longitude']).','.((float) $candidate['latitude']);
        }

        try {
            $response = Http::timeout($this->timeout())
                ->get($this->baseUrl().'/table/v1/foot/'.$coordinates, [
                    'sources' => '0',
                    'destinations' => implode(';', range(1, count($candidates))),
                    'annotations' => 'distance,duration',
                ]);

            if (! $response->ok() || $response->json('code') !== 'Ok') {
                return null;
            }

            $distances = $response->json('distances.0') ?? [];
            $durations = $response->json('durations.0') ?? [];
            $table = [];
            foreach (array_values($candidates) as $index => $candidate) {
                $distance = $distances[$index] ?? null;
                $duration = $durations[$index] ?? null;
                $table[$index] = $distance === null ? null : [
                    'distance_km' => round($distance / 1000, 2),
                    'duration_min' => round($this->durationMinutes($duration, $distance), 1),
                ];
            }

            return $table;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Precise walking route metrics and path geometry between two points.
     *
     * @return array{distance_km: float, duration_min: float, geometry: array<int, array<int, float>>}|null
     */
    public function walkingRoute(float $fromLatitude, float $fromLongitude, float $toLatitude, float $toLongitude): ?array
    {
        if (! $this->isEnabled()) {
            return null;
        }

        try {
            $response = Http::timeout($this->timeout())
                ->get($this->baseUrl().'/route/v1/foot/'.$fromLongitude.','.$fromLatitude.';'.$toLongitude.','.$toLatitude, [
                    'geometries' => 'geojson',
                    'overview' => 'full',
                ]);

            if (! $response->ok() || $response->json('code') !== 'Ok') {
                return null;
            }

            $route = $response->json('routes.0');
            if (! is_array($route) || ! isset($route['distance'], $route['duration'])) {
                return null;
            }

            return [
                'distance_km' => round(((float) $route['distance']) / 1000, 2),
                'duration_min' => round(((float) $route['duration']) / 60, 1),
                'geometry' => $route['geometry']['coordinates'] ?? [],
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    public function isEnabled(): bool
    {
        return $this->baseUrl() !== '';
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.osrm_foot.base_url', ''), '/');
    }

    private function timeout(): float
    {
        return (float) config('services.osrm_foot.timeout', 2);
    }

    /** OSRM durations can be null in table responses even when distance exists. */
    private function durationMinutes(?float $duration, float $distanceMeters): float
    {
        if ($duration !== null) {
            return $duration / 60;
        }

        return $distanceMeters / 1000 / 5 * 60; // 5 km/h walking fallback
    }
}
