<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\Parking;
use App\Models\Route;
use App\Models\Route as TransitRoute;
use App\Models\RouteStop;
use App\Services\RoutePathService;
use App\Services\RoutingService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * @group CustomerApi
 *
 * @subgroup Homepage
 *
 * APIs for the mobile app's main dashboard, including buses and parkings.
 */
class HomepageController extends Controller
{
    // ──────────────────────────────────────────────
    // LIST ENDPOINTS (search + pagination)
    // ──────────────────────────────────────────────

    /**
     * GET /api/buses (socket)
     *
     * Returns a searchable, paginated list of active buses for the homepage.
     * When latitude and longitude are provided, results are filtered and sorted
     * by road-network distance (OSRM); distance_source indicates 'road' or
     * 'straight_line' when routing is unavailable.
     * Use the 'buses' socket channel for real-time location updates.
     *
     * @queryParam search string (optional) Search by name or bus number. Example: KTM-01
     * @queryParam latitude float (optional) Latitude for proximity search.
     * @queryParam longitude float (optional) Longitude for proximity search.
     * @queryParam radius float (optional) Search radius in km. Defaults to 10.
     * @queryParam perPage integer (optional) Results per page. Defaults to 2.
     * @queryParam page integer (optional) Page number for pagination.
     */
    /**
     * GET /api/lines
     *
     * Transit lines that have at least one active fleet-backed bus — the
     * lines a user can actually track live. live_vehicle_count reflects a
     * position seen within the last 30 minutes.
     */
    public function listLines(Request $request)
    {
        $liveSince = now()->subMinutes(30);

        $trackable = fn ($query) => $query->where('status', 'active')->fleetBacked();

        // Default scope is lines with trackable vehicles — what the buses
        // map advertises. ?all=1 widens to every plannable line (routes with
        // at least two stops) for the route finder, where live vehicles are
        // irrelevant to journey planning.
        $all = $request->boolean('all');

        $lines = TransitRoute::with([
            'buses' => fn ($query) => $trackable($query)->with('currentPosition'),
            'stops',
        ])
            ->when(! $all, fn ($query) => $query->whereHas('buses', $trackable))
            ->when($all, fn ($query) => $query->has('stops', '>=', 2))
            ->orderBy('name')
            ->get()
            ->map(function ($route) use ($liveSince) {
                $endStop = fn ($stop) => $stop === null ? null : [
                    'name' => $stop->stop_name,
                    'latitude' => (float) $stop->latitude,
                    'longitude' => (float) $stop->longitude,
                ];

                return [
                    'id' => $route->id,
                    'name' => $route->name,
                    'direction' => $route->direction,
                    'origin' => $endStop($route->stops->first()),
                    'destination' => $endStop($route->stops->last()),
                    'vehicle_count' => $route->buses->count(),
                    'live_vehicle_count' => $route->buses
                        ->filter(fn ($bus) => $bus->currentPosition !== null
                            && $bus->currentPosition->recorded_at >= $liveSince)
                        ->count(),
                ];
            })
            ->values();

        return apiResponse(true, 'Lines fetched successfully', $lines);
    }

    /**
     * GET /api/buses/map
     *
     * Every active fleet-backed bus in one lightweight payload for the
     * travel screen map: current position, route membership and occupancy.
     * Positions ride on top of the Reverb stream client-side; this feed is
     * the initial plot and the bottom-sheet list.
     */
    public function busesMap()
    {
        $buses = Bus::with(['route:id,name,direction', 'currentPosition'])
            ->withCount('ongoingRides')
            ->where('status', 'active')
            ->fleetBacked()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('name')
            ->get()
            ->map(fn ($bus) => [
                'id' => $bus->id,
                'name' => $bus->name,
                'bus_number' => $bus->bus_number,
                'vehicle_type' => $bus->vehicle_type ?? 'bus',
                'latitude' => (float) $bus->latitude,
                'longitude' => (float) $bus->longitude,
                'total_capacity' => (int) $bus->total_capacity,
                'current_occupancy' => (int) $bus->ongoing_rides_count,
                'current_position' => $bus->currentPosition ? [
                    'latitude' => (float) $bus->currentPosition->latitude,
                    'longitude' => (float) $bus->currentPosition->longitude,
                    'heading' => $bus->currentPosition->heading !== null ? (float) $bus->currentPosition->heading : null,
                    'speed' => $bus->currentPosition->speed !== null ? (float) $bus->currentPosition->speed : null,
                    'recorded_at' => $bus->currentPosition->recorded_at->toDateTimeString(),
                ] : null,
                'route' => $bus->route ? [
                    'id' => $bus->route->id,
                    'name' => $bus->route->name,
                    'direction' => $bus->route->direction,
                ] : null,
            ])
            ->values();

        return apiResponse(true, 'Map buses fetched successfully', $buses);
    }

    public function listBuses(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'radius' => 'nullable|numeric',
            'perPage' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $perPage = (int) $request->get('perPage', 2);
        $perPage = max(1, min($perPage, 100));

        $query = Bus::with(['merchant:id,name', 'route:id,name,direction,pair_route_id'])
            ->withCount('ongoingRides')
            ->where('status', 'active')
            ->fleetBacked();

        // Search by name or bus_number
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('bus_number', 'like', "%{$search}%")
            );
        }

        // Proximity filter/sort — inputs validated before reaching SQL
        $lat = $request->get('latitude') ?? $request->get('lat');
        $lng = $request->get('longitude') ?? $request->get('lon') ?? $request->get('lng');
        $lat = is_numeric($lat) ? (float) $lat : null;
        $lng = is_numeric($lng) ? (float) $lng : null;

        if ($lat !== null && $lng !== null) {
            $radius = (float) $request->get('radius', 10);
            $buses = $this->paginateByRoadDistance($query, $lat, $lng, $radius, $perPage, max(1, (int) $request->get('page', 1)));
        } else {
            $buses = $query->orderBy('name')->paginate($perPage);
        }

        // Resolve shuttle pairings in one query for the whole page instead
        // of one per row — the catalog is small and mostly convention-paired.
        $routeCatalog = Route::select('id', 'name', 'direction', 'pair_route_id')->get();
        $byNameDirection = $routeCatalog->keyBy(fn ($r) => $r->direction.'|'.$r->name);
        $pairIdFor = function ($route) use ($routeCatalog, $byNameDirection) {
            if (! $route) {
                return null;
            }
            if ($route->pair_route_id) {
                return $routeCatalog->firstWhere('id', $route->pair_route_id)?->id;
            }
            if ($route->direction === 'circular'
                || ! preg_match('/^(.*)\((Going|Return)\)\s*$/', (string) $route->name, $m)) {
                return null;
            }
            $suffix = $route->direction === 'inbound' ? '(Return)' : '(Going)';
            $opposite = $route->direction === 'inbound' ? 'outbound' : 'inbound';

            return $byNameDirection->get($opposite.'|'.trim($m[1]).' '.$suffix)?->id;
        };

        $mapped = collect($buses->items())->map(fn ($bus) => [
            'id' => $bus->id,
            'name' => $bus->name,
            'bus_number' => $bus->bus_number,
            'vehicle_type' => $bus->vehicle_type ?? 'bus',
            'status' => $bus->status,
            'latitude' => $bus->latitude,
            'longitude' => $bus->longitude,
            'distance_km' => isset($bus->distance) ? round((float) $bus->distance, 2) : null,
            'duration_min' => isset($bus->duration_min) && $bus->duration_min !== null ? round((float) $bus->duration_min, 1) : null,
            'distance_source' => $bus->distance_source ?? null,
            'merchant' => $bus->merchant?->name,
            'current_direction' => $bus->current_direction,
            'pair_route_id' => $pairIdFor($bus->route),
            'route' => $bus->route ? [
                'id' => $bus->route->id,
                'name' => $bus->route->name,
                'direction' => $bus->route->direction,
            ] : null,
            'image_url' => $bus->featured_image_url,
            'total_capacity' => (int) $bus->total_capacity,
            'current_occupancy' => (int) $bus->ongoing_rides_count,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Buses fetched successfully',
            'meta' => [],
            'paginate' => [
                'total' => $buses->total(),
                'per_page' => $buses->perPage(),
                'current_page' => $buses->currentPage(),
                'last_page' => $buses->lastPage(),
            ],
            'content' => $mapped,
        ]);
    }

    /**
     * GET /api/parkings
     *
     * Returns a searchable, paginated list of active parking lots.
     * When latitude and longitude are provided, results are filtered and sorted
     * by road-network distance (OSRM); distance_source indicates 'road' or
     * 'straight_line' when routing is unavailable.
     *
     * @queryParam search string (optional) Search by name or location. Example: Durbar
     * @queryParam latitude float (optional) Latitude for proximity search.
     * @queryParam longitude float (optional) Longitude for proximity search.
     * @queryParam radius float (optional) Search radius in km. Defaults to 10.
     * @queryParam perPage integer (optional) Results per page. Defaults to 2.
     * @queryParam page integer (optional) Page number for pagination.
     */
    public function listParkings(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'radius' => 'nullable|numeric',
            'perPage' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $perPage = (int) $request->get('perPage', 2);
        $perPage = max(1, min($perPage, 100));

        $query = Parking::with(['merchant:id,name', 'attributes:id,name,icon', 'media', 'fees'])
            ->withCount('ongoingRides')
            ->where('status', 'opened')
            ->where('is_hitee_verified', true);

        // Search by name or location
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%")
            );
        }

        // Proximity filter/sort — inputs validated before reaching SQL
        $lat = $request->get('latitude') ?? $request->get('lat');
        $lng = $request->get('longitude') ?? $request->get('lon') ?? $request->get('lng');
        $lat = is_numeric($lat) ? (float) $lat : null;
        $lng = is_numeric($lng) ? (float) $lng : null;

        if ($lat !== null && $lng !== null) {
            $radius = (float) $request->get('radius', 10);
            $parkings = $this->paginateByRoadDistance($query, $lat, $lng, $radius, $perPage, max(1, (int) $request->get('page', 1)));
        } else {
            $parkings = $query->orderBy('name')->paginate($perPage);
        }

        $mapped = collect($parkings->items())->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'location' => $p->location,
            'status' => $p->status,
            'latitude' => $p->latitude,
            'longitude' => $p->longitude,
            'distance_km' => isset($p->distance) ? round((float) $p->distance, 2) : null,
            'duration_min' => isset($p->duration_min) && $p->duration_min !== null ? round((float) $p->duration_min, 1) : null,
            'distance_source' => $p->distance_source ?? null,
            'merchant' => $p->merchant?->name,
            'fees' => $p->fees->map(fn ($f) => [
                'title' => $f->title,
                'subtitle' => $f->subtitle,
                'price_rs' => (float) $f->price_rs,
                'price_pts' => (float) $f->price_pts,
            ]),
            'attributes' => $p->attributes->map(fn ($a) => [
                'name' => $a->name,
                'icon' => $a->icon_url,
            ]),
            'image_url' => $p->featured_image_url,
            'total_capacity' => (int) $p->total_capacity,
            'current_occupancy' => (int) $p->ongoing_rides_count,
            'gallery' => $p->media->where('collection_name', 'gallery')->map(fn ($m) => [
                'id' => $m->id,
                'url' => $m->url,
            ])->values(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Parkings fetched successfully',
            'meta' => ['disclaimer' => 'Parking fees are charged in Hitee Points (pts). 1 Rs = 1 pt.'],
            'paginate' => [
                'total' => $parkings->total(),
                'per_page' => $parkings->perPage(),
                'current_page' => $parkings->currentPage(),
                'last_page' => $parkings->lastPage(),
            ],
            'content' => $mapped,
        ]);
    }

    /**
     * Filter + sort candidates by road-network distance (OSRM), falling back
     * to straight-line distance when the routing backend is unavailable or a
     * destination is unroutable.
     */
    private function paginateByRoadDistance($query, float $lat, float $lng, float $radius, int $perPage, int $page): LengthAwarePaginator
    {
        $haversine = '(6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))';
        $bindings = [$lat, $lng, $lat];

        // Straight-line pre-filter: road distance is never shorter than
        // haversine, so every match inside the road radius is in this set.
        if (empty($query->getQuery()->columns)) {
            $query->select('*');
        }
        $candidates = $query->selectRaw("{$haversine} AS straight_distance", $bindings)
            ->whereRaw("{$haversine} <= ?", [...$bindings, $radius])
            ->get();

        $road = app(RoutingService::class)->distancesFrom(
            $lat, $lng,
            $candidates->map(fn ($m) => ['lat' => (float) $m->latitude, 'lng' => (float) $m->longitude])->all()
        );

        $items = $candidates->map(function ($m, $i) use ($road) {
            $leg = $road[$i] ?? null;
            $m->distance = $leg['distance_km'] ?? $m->straight_distance;
            $m->duration_min = $leg['duration_min'] ?? null;
            $m->distance_source = $leg === null ? 'straight_line' : 'road';

            return $m;
        })->filter(fn ($m) => $m->distance <= $radius)->sortBy('distance')->values();

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page
        );
    }

    /**
     * GET /api/buses/{id} (socket)
     *
     * route.path is the road-following path through the ordered stops when OSRM
     * is available; path.source is 'straight_line' when it is not. Pass
     * include_path=0 when polling only the live position.
     *
     * @queryParam include_path boolean (optional) Include route path geometry. Defaults to true.
     */
    public function showBus(Request $request, $id)
    {
        $bus = Bus::fleetBacked()->with([
            'merchant:id,name',
            'route.stops',
            'route.pair',
            'activeFare.matrices.fromStop',
            'activeFare.matrices.toStop',
            'currentPosition',
        ])->withCount('ongoingRides')->find($id);

        if (! $bus) {
            return apiResponse(false, 'Bus not found', '', 404);
        }

        $includePath = $request->boolean('include_path', true);
        $routePathService = app(RoutePathService::class);
        $routePath = $includePath && $bus->route ? $routePathService->forStops($bus->route->stops) : null;

        // Direction-aware routing: when detection has confidently placed the
        // bus on the opposite half of its shuttle service, active_route is
        // the paired direction — its stops and geometry are what the vehicle
        // is actually running right now.
        $activeRoute = $bus->route;
        if ($bus->route && $bus->current_direction && $bus->current_direction !== $bus->route->direction) {
            $pair = $bus->route->resolvedPair();
            if ($pair && $pair->direction === $bus->current_direction) {
                $activeRoute = $pair;
            }
        }
        $activeRoutePath = null;
        if ($activeRoute && $includePath) {
            $activeRoutePath = $activeRoute->id === $bus->route?->id
                ? $routePath
                : $routePathService->forStops($activeRoute->stops);
        }
        $activeRouteStops = $activeRoute ? $activeRoute->stops : collect();
        $terminusStop = $activeRouteStops->last();

        $data = [
            'id' => $bus->id,
            'name' => $bus->name,
            'bus_number' => $bus->bus_number,
            'vehicle_type' => $bus->vehicle_type ?? 'bus',
            'total_capacity' => (int) $bus->total_capacity,
            'current_occupancy' => (int) $bus->ongoing_rides_count,
            'status' => $bus->status,
            'latitude' => $bus->latitude,
            'longitude' => $bus->longitude,
            'current_direction' => $bus->current_direction,
            'heading_to' => $bus->current_direction && $terminusStop ? $terminusStop->stop_name : null,
            'active_route' => $activeRoute ? [
                'id' => $activeRoute->id,
                'name' => $activeRoute->name,
                'direction' => $activeRoute->direction,
                'stops' => $activeRouteStops->map(fn ($s) => [
                    'id' => $s->id,
                    'name' => $s->stop_name,
                    'latitude' => $s->latitude,
                    'longitude' => $s->longitude,
                    'order' => $s->order,
                ]),
                'path' => $activeRoutePath ? $routePathService->apiPayload($activeRoutePath) : null,
            ] : null,
            'current_position' => $bus->currentPosition ? [
                'latitude' => (float) $bus->currentPosition->latitude,
                'longitude' => (float) $bus->currentPosition->longitude,
                'heading' => $bus->currentPosition->heading !== null ? (float) $bus->currentPosition->heading : null,
                'speed' => $bus->currentPosition->speed !== null ? (float) $bus->currentPosition->speed : null,
                'approximate' => (bool) $bus->currentPosition->is_approximate,
                'recorded_at' => $bus->currentPosition->recorded_at->toDateTimeString(),
                'recorded_at_human' => $bus->currentPosition->recorded_at->diffForHumans(),
            ] : null,
            'merchant' => $bus->merchant?->name,
            'image_url' => $bus->featured_image_url,
            'route' => $bus->route ? [
                'id' => $bus->route->id,
                'name' => $bus->route->name,
                'direction' => $bus->route->direction,
                'stops' => $bus->route->stops->map(fn ($s) => [
                    'id' => $s->id,
                    'name' => $s->stop_name,
                    'latitude' => $s->latitude,
                    'longitude' => $s->longitude,
                    'order' => $s->order,
                ]),
                'path' => $routePath ? $routePathService->apiPayload($routePath) : null,
            ] : null,
            'active_fare' => $bus->activeFare ? [
                'id' => $bus->activeFare->id,
                'name' => $bus->activeFare->name,
                'effective_from' => $bus->activeFare->effective_from,
                'matrix' => $bus->activeFare->matrices->map(fn ($m) => [
                    'from' => $m->fromStop?->stop_name,
                    'to' => $m->toStop?->stop_name,
                    'amount' => (float) $m->amount,
                ]),
            ] : null,
        ];

        return apiResponse(true, 'Bus details fetched successfully', $data);
    }

    /**
     * GET /api/routes/{id}
     *
     * Returns a transit route with its ordered stops and road-following path.
     * path.source is 'straight_line' when the routing backend is unavailable.
     */
    /**
     * GET /api/routes/match
     *
     * Routes that serve both stops in travel order (from before to) — the
     * resolution step when a user types a from/to pair manually on the
     * buses map. Accepts stop ids or coordinates resolved to the nearest
     * stop of any route.
     */
    public function matchRoutes(Request $request)
    {
        $request->validate([
            'from_stop_id' => 'required_without:from_latitude|nullable|integer|exists:stops,id',
            'to_stop_id' => 'required_without:to_latitude|nullable|integer|exists:stops,id',
            'from_latitude' => 'required_with:from_longitude|nullable|numeric|between:-90,90',
            'from_longitude' => 'required_with:from_latitude|nullable|numeric|between:-180,180',
            'to_latitude' => 'required_with:to_longitude|nullable|numeric|between:-90,90',
            'to_longitude' => 'required_with:to_latitude|nullable|numeric|between:-180,180',
        ]);

        $fromStopId = $request->integer('from_stop_id') ?: null;
        $toStopId = $request->integer('to_stop_id') ?: null;

        foreach (['from' => &$fromStopId, 'to' => &$toStopId] as $prefix => &$stopId) {
            if ($stopId === null) {
                $lat = $request->get("{$prefix}_latitude");
                $lng = $request->get("{$prefix}_longitude");
                $nearest = RouteStop::query()
                    ->selectRaw('stop_id, (6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))) AS distance', [$lat, $lng, $lat])
                    ->orderBy('distance')
                    ->first();
                $stopId = $nearest?->stop_id;
            }
        }

        if (! $fromStopId || ! $toStopId) {
            return apiResponse(false, 'Could not resolve stops for the given input', '', 422);
        }

        $routes = TransitRoute::with('stops')
            ->whereHas('buses', fn ($q) => $q->where('status', 'active')->fleetBacked())
            ->get()
            ->filter(function ($route) use ($fromStopId, $toStopId) {
                // Circular routes can visit the same stop twice — any
                // from-occurrence before any to-occurrence counts as serving.
                $fromOrders = $route->stops->where('stop_id', $fromStopId)->pluck('order');
                $toOrders = $route->stops->where('stop_id', $toStopId)->pluck('order');
                foreach ($fromOrders as $fromOrder) {
                    foreach ($toOrders as $toOrder) {
                        if ($fromOrder < $toOrder) {
                            return true;
                        }
                    }
                }

                return false;
            })
            ->map(fn ($route) => [
                'id' => $route->id,
                'name' => $route->name,
                'direction' => $route->direction,
            ])
            ->values();

        return apiResponse(true, 'Matching routes fetched successfully', $routes);
    }

    public function showRoute($id)
    {
        $route = TransitRoute::with('stops')->find($id);

        if (! $route) {
            return apiResponse(false, 'Route not found', '', 404);
        }

        $routePathService = app(RoutePathService::class);
        $routePath = $routePathService->forStops($route->stops);

        return apiResponse(true, 'Route details fetched successfully', [
            'id' => $route->id,
            'name' => $route->name,
            'direction' => $route->direction,
            'stops' => $route->stops->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->stop_name,
                'latitude' => $s->latitude,
                'longitude' => $s->longitude,
                'order' => $s->order,
            ]),
            'path' => $routePathService->apiPayload($routePath),
        ]);
    }

    /**
     * GET /api/parkings/{id}
     */
    public function showParking($id)
    {
        $parking = Parking::with(['merchant:id,name', 'attributes:id,name,icon', 'media', 'fees'])
            ->withCount('ongoingRides')
            ->where('is_hitee_verified', true)
            ->find($id);

        if (! $parking) {
            return apiResponse(false, 'Parking not found', '', 404);
        }

        $data = [
            'id' => $parking->id,
            'name' => $parking->name,
            'location' => $parking->location,
            'total_capacity' => (int) $parking->total_capacity,
            'current_occupancy' => (int) $parking->ongoing_rides_count,
            'status' => $parking->status,
            'latitude' => $parking->latitude,
            'longitude' => $parking->longitude,
            'merchant' => $parking->merchant?->name,
            'fees' => $parking->fees->map(fn ($f) => [
                'title' => $f->title,
                'subtitle' => $f->subtitle,
                'price_rs' => (float) $f->price_rs,
                'price_pts' => (float) $f->price_pts,
            ]),
            'attributes' => $parking->attributes->map(fn ($a) => [
                'name' => $a->name,
                'icon' => $a->icon_url,
            ]),
            'image_url' => $parking->featured_image_url,
            'gallery' => $parking->media->where('collection_name', 'gallery')->map(fn ($m) => [
                'id' => $m->id,
                'url' => $m->url,
            ])->values(),
        ];

        return apiResponse(true, 'Parking details fetched successfully', $data);
    }
}
