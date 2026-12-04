<?php

namespace App\Services\Transit;

use App\Models\ExternalTransitRoute;
use App\Models\ExternalTransitStop;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Imports the GaadiGuide community transit dataset into the external transit
 * tables. Rows are upserted by (source, external_id): existing rows are only
 * rewritten when the upstream payload actually changes, new rows are inserted.
 * Nothing is ever deleted — rows missing upstream simply stop being refreshed.
 *
 * Direction geometry is enhanced through the self-hosted OSRM instance so the
 * plotted line follows the real road network instead of straight stop-to-stop
 * segments; the original geometry is kept whenever snapping fails.
 */
class GaadiGuideSyncService
{
    public const SOURCE = 'gaadiguide';

    /** @return array{stops: array<string, int>, routes: array<string, int>} */
    public function sync(?callable $progress = null): array
    {
        $stats = [
            'stops' => ['created' => 0, 'updated' => 0, 'unchanged' => 0],
            'routes' => ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'failed' => 0],
        ];

        $this->syncStops($stats['stops']);
        $this->syncRoutes($stats['routes'], $progress);

        return $stats;
    }

    /** @param array<string, int> $stats */
    private function syncStops(array &$stats): void
    {
        $stops = $this->get('/api/stops', ['limit' => '-1']);
        $items = is_array($stops) && array_is_list($stops) ? $stops : ($stops['data'] ?? $stops['stops'] ?? []);

        foreach ($items as $item) {
            if (! isset($item['id'], $item['name'], $item['lat'], $item['lng'])) {
                continue;
            }

            $attributes = [
                'name' => $item['name'],
                'slug' => $item['slug'] ?? null,
                'latitude' => $item['lat'],
                'longitude' => $item['lng'],
                'type' => $item['type'] ?? null,
                'source_updated_at' => $item['updatedAt'] ?? null,
            ];

            $existing = ExternalTransitStop::where('source', self::SOURCE)->where('external_id', $item['id'])->first();
            if (! $existing) {
                ExternalTransitStop::create($attributes + ['source' => self::SOURCE, 'external_id' => $item['id']]);
                $stats['created']++;
            } elseif ($this->dirty($existing, $attributes)) {
                $existing->update($attributes);
                $stats['updated']++;
            } else {
                $stats['unchanged']++;
            }
        }
    }

    /**
     * @param  array<string, int>  $stats
     */
    private function syncRoutes(array &$stats, ?callable $progress): void
    {
        $page = 1;
        do {
            $routes = $this->get('/api/routes', ['limit' => 100, 'page' => $page]);
            $items = is_array($routes) && array_is_list($routes) ? $routes : ($routes['data'] ?? $routes['routes'] ?? []);
            $fetched = count($items);

            foreach ($items as $summary) {
                $slug = $summary['slug'] ?? null;
                if (! $slug) {
                    continue;
                }

                try {
                    $this->syncRoute($slug, $summary, $stats);
                } catch (\Throwable $e) {
                    $stats['failed']++;
                    Log::warning('GaadiGuide route sync failed', ['slug' => $slug, 'error' => $e->getMessage()]);
                }

                if ($progress) {
                    $progress($slug);
                }
            }

            $page++;
        } while ($fetched >= 100);
    }

    /** @param array<string, mixed> $summary @param array<string, int> $stats */
    private function syncRoute(string $slug, array $summary, array &$stats): void
    {
        $detail = $this->get("/api/routes/{$slug}/map/complete");
        if (! is_array($detail) || ! isset($detail['id'])) {
            $stats['failed']++;

            return;
        }

        $directions = [];
        foreach ($detail['directions'] ?? [] as $direction) {
            if (! isset($direction['geom']['coordinates'])) {
                continue;
            }
            $directions[] = [
                'direction_code' => $direction['directionCode'] ?? 0,
                'name' => $direction['name'] ?? $detail['slug'],
                'origin_stop_id' => $direction['originStopId'] ?? null,
                'destination_stop_id' => $direction['destinationStopId'] ?? null,
                'distance_meters' => $direction['distanceMeters'] ?? null,
                'geometry' => $this->enhancedGeometry($detail, $direction),
                'geometry_source' => $this->lastGeometrySource,
            ];
        }

        $stops = collect($detail['stops'] ?? [])
            ->sortBy('order')
            ->map(fn (array $stop) => [
                'external_id' => $stop['id'] ?? null,
                'name' => $stop['name'] ?? null,
                'latitude' => $stop['lat'] ?? null,
                'longitude' => $stop['lng'] ?? null,
                'order' => $stop['order'] ?? 0,
                'preview_direction' => $stop['previewDirection'] ?? [],
            ])->values()->all();

        $attributes = [
            'slug' => $detail['slug'] ?? $slug,
            'name' => $summary['name'] ?? $detail['directions'][0]['name'] ?? $slug,
            'color' => $detail['color'] ?? $summary['color'] ?? null,
            'mode' => $detail['mode'] ?? $summary['mode'] ?? null,
            'operator_name' => $summary['operator']['name'] ?? $summary['operatorName'] ?? null,
            'is_loop' => (bool) ($detail['isLoop'] ?? $summary['isLoop'] ?? false),
            'distance_meters' => isset($summary['distanceMeters']) ? (int) round($summary['distanceMeters']) : null,
            'duration_mins' => isset($summary['durationMins']) ? (int) round($summary['durationMins']) : null,
            'directions' => $directions,
            'stops' => $stops,
            'payload_hash' => md5(json_encode([$directions, $stops, $detail['color'] ?? null])),
            'source_updated_at' => $summary['updatedAt'] ?? null,
        ];

        $existing = ExternalTransitRoute::where('source', self::SOURCE)->where('external_id', $detail['id'])->first();
        if (! $existing) {
            ExternalTransitRoute::create($attributes + ['source' => self::SOURCE, 'external_id' => $detail['id']]);
            $stats['created']++;
        } elseif ($existing->payload_hash !== $attributes['payload_hash']) {
            $existing->update($attributes);
            $stats['updated']++;
        } else {
            $stats['unchanged']++;
        }
    }

    private ?string $lastGeometrySource = 'original';

    /**
     * Snap the coarse stop-to-stop geometry onto the road network by routing
     * the ordered stops through OSRM. Falls back to the upstream geometry
     * whenever routing fails so plotting is never worse than the source.
     *
     * @param  array<string, mixed>  $detail
     * @param  array<string, mixed>  $direction
     * @return array<int, array<int, float>>
     */
    private function enhancedGeometry(array $detail, array $direction): array
    {
        $original = $direction['geom']['coordinates'] ?? [];
        $this->lastGeometrySource = 'original';

        $osrmBase = rtrim((string) config('services.osrm.base_url', ''), '/');
        if ($osrmBase === '' || count($original) < 2) {
            return $original;
        }

        $stopsInDirection = collect($detail['stops'] ?? [])
            ->filter(fn (array $stop) => in_array($direction['directionCode'] ?? 0, $stop['previewDirection'] ?? [$direction['directionCode'] ?? 0]))
            ->sortBy('order');

        // OSRM route supports limited waypoints; the stop sequence is dense
        // enough that a sample keeps the shape faithful.
        $waypoints = $stopsInDirection->map(fn (array $stop) => ($stop['lng'] ?? 0).','.($stop['lat'] ?? 0))->values();
        if ($waypoints->count() < 2) {
            return $original;
        }
        if ($waypoints->count() > 40) {
            $step = (int) ceil($waypoints->count() / 40);
            $waypoints = $waypoints->filter(fn ($v, $i) => $i % $step === 0 || $i === $waypoints->count() - 1)->values();
        }

        try {
            $response = Http::timeout((float) config('services.osrm.timeout', 4))
                ->get($osrmBase.'/route/v1/driving/'.$waypoints->implode(';'), [
                    'geometries' => 'geojson',
                    'overview' => 'full',
                ]);

            $coordinates = $response->json('routes.0.geometry.coordinates');
            if ($response->ok() && $response->json('code') === 'Ok' && is_array($coordinates) && count($coordinates) >= 2) {
                $this->lastGeometrySource = 'road_network';

                return $coordinates;
            }
        } catch (\Throwable) {
            // fall through to the original geometry
        }

        return $original;
    }

    /** @return array<string, mixed>|array<int, mixed>|null */
    private function get(string $path, array $query = []): mixed
    {
        $response = Http::timeout((float) config('services.gaadiguide.timeout', 20))
            ->acceptJson()
            ->withUserAgent('Hitee-Transit-Map-Sync/1.0')
            ->get(rtrim((string) config('services.gaadiguide.base_url'), '/').$path, $query);

        if (! $response->ok()) {
            throw new \RuntimeException("GaadiGuide API {$path} returned {$response->status()}");
        }

        return $response->json();
    }

    /** @param array<string, mixed> $attributes */
    private function dirty(ExternalTransitStop $stop, array $attributes): bool
    {
        return $stop->name !== $attributes['name']
            || (float) $stop->latitude !== (float) $attributes['latitude']
            || (float) $stop->longitude !== (float) $attributes['longitude'];
    }
}
