<?php

namespace App\Http\Controllers;

use App\Models\Bus;
use App\Models\ExternalTransitRoute;
use App\Models\ExternalTransitStop;
use App\Models\Route;
use App\Models\Stop;
use App\Services\RoutingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class TransitMapController extends Controller
{
    public function index(): View
    {
        return view('modules.transit_map.index');
    }

    /**
     * Lightweight index for the initial map load: all stops (own + community)
     * and every route's metadata without geometry.
     */
    public function data(): JsonResponse
    {
        $payload = Cache::remember('transit-map-index', 300, function () {
            $ownStops = Stop::query()->select(['id', 'name', 'latitude', 'longitude'])->get()
                ->map(fn (Stop $stop) => [
                    'id' => 'own-'.$stop->id,
                    'name' => $stop->name,
                    'latitude' => (float) $stop->latitude,
                    'longitude' => (float) $stop->longitude,
                    'source' => 'hitee',
                ]);

            $externalStops = ExternalTransitStop::query()->select(['id', 'external_id', 'name', 'latitude', 'longitude'])->get()
                ->map(fn (ExternalTransitStop $stop) => [
                    'id' => 'ext-'.$stop->external_id,
                    'name' => $stop->name,
                    'latitude' => (float) $stop->latitude,
                    'longitude' => (float) $stop->longitude,
                    'source' => 'community',
                ]);

            $ownRoutes = Route::query()->withCount('stops')->get()
                ->map(fn (Route $route) => [
                    'id' => 'own-'.$route->id,
                    'name' => $route->name,
                    'source' => 'hitee',
                    'color' => 'A51C30',
                    'operator' => null,
                    'stop_count' => $route->stops_count,
                    'direction' => $route->direction,
                ]);

            $externalRoutes = ExternalTransitRoute::query()->get()
                ->map(fn (ExternalTransitRoute $route) => [
                    'id' => 'ext-'.$route->id,
                    'name' => $route->name,
                    'source' => 'community',
                    'color' => $route->color ?: 'A51C30',
                    'operator' => $route->operator_name,
                    'mode' => $route->mode,
                    'is_loop' => $route->is_loop,
                    'distance_meters' => $route->distance_meters,
                    'duration_mins' => $route->duration_mins,
                    'stop_count' => count($route->stops ?? []),
                ]);

            // Cache plain arrays rather than Collection objects: serialized
            // collections can hydrate as incomplete class instances when a
            // request lands mid-deploy, and arrays are immune to that.
            return [
                'stops' => $ownStops->concat($externalStops)->values()->all(),
                'routes' => $ownRoutes->concat($externalRoutes)->values()->all(),
            ];
        });

        return response()->json($payload);
    }

    /**
     * Live positions of Fleet-backed buses for the moving-markers layer.
     */
    public function buses(): JsonResponse
    {
        $buses = Bus::query()
            ->whereNotNull('fleet_vehicle_id')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get(['id', 'name', 'bus_number', 'latitude', 'longitude', 'route_id', 'status'])
            ->map(fn ($bus) => [
                'id' => $bus->id,
                'name' => $bus->name,
                'bus_number' => $bus->bus_number,
                'latitude' => (float) $bus->latitude,
                'longitude' => (float) $bus->longitude,
                'route_id' => $bus->route_id,
                'status' => $bus->status,
            ])->values();

        return response()->json(['buses' => $buses]);
    }

    /**
     * Full detail for one route: geometry per direction + ordered stops.
     * Own-route geometry is snapped to the road network through OSRM and
     * cached by the stop-sequence hash so it self-invalidates when the
     * route is edited.
     */
    public function route(string $type, int $id): JsonResponse
    {
        if ($type === 'ext') {
            $route = ExternalTransitRoute::findOrFail($id);

            return response()->json([
                'name' => $route->name,
                'color' => $route->color ?: 'A51C30',
                'operator' => $route->operator_name,
                'mode' => $route->mode,
                'is_loop' => $route->is_loop,
                'distance_meters' => $route->distance_meters,
                'duration_mins' => $route->duration_mins,
                'directions' => $route->directions ?? [],
                'stops' => $route->stops ?? [],
                'geometry_type' => 'precomputed',
            ]);
        }

        $route = Route::with('stops')->findOrFail($id);
        $stops = $route->stops->map(fn ($stop) => [
            'name' => $stop->stop_name,
            'latitude' => (float) $stop->latitude,
            'longitude' => (float) $stop->longitude,
            'order' => $stop->order,
        ])->values();

        $signature = md5($stops->toJson());
        $geometry = Cache::remember('transit-map-own-geom-'.$route->id.'-'.$signature, 86400, function () use ($stops) {
            return $this->roadGeometry($stops);
        });

        return response()->json([
            'name' => $route->name,
            'color' => 'A51C30',
            'operator' => null,
            'mode' => 'bus',
            'is_loop' => false,
            'directions' => [[
                'direction_code' => 0,
                'name' => $route->name,
                'geometry' => $geometry['coordinates'],
                'geometry_source' => $geometry['source'],
            ]],
            'stops' => $stops,
        ]);
    }

    /**
     * Route the ordered stops through the OSRM road network; fall back to
     * straight stop-to-stop segments when routing is unavailable. Delegates
     * to the shared per-leg routing so intermediate stops cannot pull the
     * path into phantom one-way detours.
     *
     * @return array{coordinates: array<int, mixed>, source: string}
     */
    private function roadGeometry($stops): array
    {
        $fallback = $stops->map(fn ($stop) => [$stop['longitude'], $stop['latitude']])->values()->all();

        if (count($fallback) < 2) {
            return ['coordinates' => $fallback, 'source' => 'straight_line'];
        }

        $points = $stops->map(fn ($stop) => [
            'lat' => (float) $stop['latitude'],
            'lng' => (float) $stop['longitude'],
        ])->values()->all();

        $road = app(RoutingService::class)->routeThrough($points);
        if ($road !== null && count($road['coordinates'] ?? []) >= 2) {
            return [
                'coordinates' => collect($road['coordinates'])
                    ->map(fn ($coordinate) => [$coordinate['longitude'], $coordinate['latitude']])
                    ->values()->all(),
                'source' => 'road_network',
            ];
        }

        return ['coordinates' => $fallback, 'source' => 'straight_line'];
    }
}
