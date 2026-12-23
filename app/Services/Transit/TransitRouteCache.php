<?php

namespace App\Services\Transit;

use App\Models\Route;
use App\Models\Stop;
use App\Services\RoutePathService;
use Illuminate\Support\Facades\Storage;

class TransitRouteCache
{
    public const STORAGE_PATH = 'transit/route-finder.json';

    public const STOPS_STORAGE_PATH = 'transit/stops.json';

    /** @return array<string, mixed> */
    public function load(): array
    {
        if (Storage::exists(self::STORAGE_PATH)) {
            $data = json_decode((string) Storage::get(self::STORAGE_PATH), true);
            if (is_array($data) && isset($data['stops'], $data['routes'])) {
                return $data;
            }
        }

        return $this->refresh();
    }

    /** @return array<string, mixed> */
    public function refresh(): array
    {
        $stopData = $this->refreshStops();
        $routes = Route::with(['stops', 'fares.matrices', 'buses'])->orderBy('id')->get();
        $paths = app(RoutePathService::class)->legMetadataForRoutes($routes);

        $data = [
            'version' => 1,
            'generated_at' => now()->toIso8601String(),
            'stops' => $stopData['stops'],
            'routes' => $routes->map(function ($route) use ($paths) {
                $path = $paths[$route->id] ?? ['source' => 'straight_line', 'distance_km' => 0, 'duration_min' => null, 'legs' => []];

                return [
                    'id' => (int) $route->id,
                    'buses' => $route->buses->filter(fn ($bus) => $bus->fleet_vehicle_id !== null)->map(fn ($bus) => [
                        'id' => (int) $bus->id,
                        'bus_number' => $bus->bus_number,
                        'name' => $bus->name,
                        'vehicle_type' => $bus->vehicle_type ?? 'bus',
                    ])->values()->all(),
                    'name' => $route->name,
                    'direction' => $route->direction,
                    'stops' => $route->stops->map(fn ($stop) => [
                        'route_stop_id' => (int) $stop->id,
                        'stop_id' => (int) $stop->stop_id,
                        'name' => $stop->stop_name,
                        'latitude' => (float) $stop->latitude,
                        'longitude' => (float) $stop->longitude,
                        'order' => (int) $stop->order,
                    ])->values()->all(),
                    'fares' => $route->fares->map(fn ($fare) => [
                        'id' => (int) $fare->id,
                        'status' => $fare->status,
                        'effective_from' => $fare->effective_from ? (string) $fare->effective_from : null,
                        // Compact [from_route_stop_id, to_route_stop_id, amount]
                        // tuples keep the multi-megabyte route cache fast to decode.
                        'matrices' => $fare->matrices->map(fn ($matrix) => [
                            (int) $matrix->from_stop_id,
                            (int) $matrix->to_stop_id,
                            (float) $matrix->amount,
                        ])->values()->all(),
                    ])->values()->all(),
                    'path' => [
                        'source' => $path['source'] ?? 'straight_line',
                        'distance_km' => (float) ($path['distance_km'] ?? 0),
                        'duration_min' => $path['duration_min'] ?? null,
                        'legs' => collect($path['legs'] ?? [])->map(fn ($leg) => [
                            'distance_km' => (float) ($leg['distance_km'] ?? 0),
                            'duration_min' => $leg['duration_min'] ?? null,
                        ])->values()->all(),
                    ],
                ];
            })->values()->all(),
        ];

        $routesByStop = [];
        foreach ($data['routes'] as $routeIndex => $route) {
            foreach ($route['stops'] as $stop) {
                $routesByStop[(int) $stop['stop_id']][] = $routeIndex;
            }
        }
        $data['routes_by_stop'] = $routesByStop;

        $this->writeJsonAtomically(self::STORAGE_PATH, $data);

        return $data;
    }

    /** @return array<string, mixed> */
    public function loadStops(): array
    {
        if (Storage::exists(self::STOPS_STORAGE_PATH)) {
            $data = json_decode((string) Storage::get(self::STOPS_STORAGE_PATH), true);
            if (is_array($data) && isset($data['stops'])) {
                return $data;
            }
        }

        return $this->refreshStops();
    }

    /** @return array<string, mixed> */
    public function refreshStops(): array
    {
        $data = [
            'version' => 1,
            'generated_at' => now()->toIso8601String(),
            'stops' => Stop::orderBy('id')->get()->mapWithKeys(fn ($stop) => [
                $stop->id => [
                    'id' => (int) $stop->id,
                    'name' => $stop->name,
                    'latitude' => (float) $stop->latitude,
                    'longitude' => (float) $stop->longitude,
                ],
            ])->all(),
        ];

        $this->writeJsonAtomically(self::STOPS_STORAGE_PATH, $data);

        return $data;
    }

    /** @return array<int, array<string, mixed>> */
    public function searchStops(?string $search = null, int $limit = 20, int $page = 1): array
    {
        $stops = array_values($this->loadStops()['stops']);
        if ($search !== null && trim($search) !== '') {
            $needle = mb_strtolower(trim($search));
            $stops = array_values(array_filter($stops, fn (array $stop) => str_contains(mb_strtolower($stop['name']), $needle)));
        }

        $offset = max(0, ($page - 1) * $limit);

        return [
            'items' => array_slice($stops, $offset, $limit),
            'total' => count($stops),
            'has_more' => count($stops) > $offset + $limit,
        ];
    }

    /** @return array<string, mixed> */
    public function meta(): array
    {
        $data = $this->load();
        $path = $this->path();

        return [
            'version' => $data['version'] ?? 1,
            'generated_at' => $data['generated_at'] ?? null,
            'size_bytes' => filesize($path) ?: 0,
            'checksum' => hash_file('sha256', $path),
        ];
    }

    /** @return array<string, mixed> */
    public function stopsMeta(): array
    {
        $data = $this->loadStops();
        $path = $this->stopsPath();

        return [
            'version' => $data['version'] ?? 1,
            'generated_at' => $data['generated_at'] ?? null,
            'size_bytes' => filesize($path) ?: 0,
            'checksum' => hash_file('sha256', $path),
        ];
    }

    public function stopsPath(): string
    {
        return Storage::path(self::STOPS_STORAGE_PATH);
    }

    private function writeJsonAtomically(string $path, array $data): void
    {
        $temporaryPath = $path.'.tmp';
        Storage::put($temporaryPath, json_encode($data, JSON_UNESCAPED_UNICODE));
        Storage::move($temporaryPath, $path, true);
    }

    public function path(): string
    {
        return Storage::path(self::STORAGE_PATH);
    }
}
