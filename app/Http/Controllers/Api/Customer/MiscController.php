<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\Parking;
use App\Models\Stop;
use App\Services\GeocodingService;
use App\Services\RoutingService;
use App\Services\Transit\RouteFinderService;
use App\Services\Transit\TransitRouteCache;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * @group CustomerApi
 *
 * @subgroup Misc
 */
class MiscController extends Controller
{
    /** @var array<int, array<string, mixed>> */
    private array $routePaths = [];

    /**
     * GET /api/misc/nearby
     *
     * Find nearby buses and/or parkings based on lat, long, and radius.
     * Items are filtered and sorted by road-network distance (OSRM) when the
     * routing backend is reachable; distance_source is 'straight_line' when
     * it falls back. Returns a combined or filtered list.
     *
     * @queryParam lat float required Latitude for proximity search.
     * @queryParam long float required Longitude for proximity search.
     * @queryParam radius float (optional) Search radius in km. Defaults to 10.
     * @queryParam type string (optional) Filter by type: 'bus' or 'parking'.
     */
    public function nearby(Request $request)
    {
        $request->validate([
            'lat' => 'required|numeric',
            'long' => 'required|numeric',
            'radius' => 'nullable|numeric',
            'type' => 'nullable|string|in:bus,parking',
        ]);

        $lat = (float) $request->lat;
        $lng = (float) $request->long;
        $radius = (float) $request->get('radius', 10);
        $type = $request->get('type');
        $perPage = 25;

        $haversine = '(6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))';
        $haversineBindings = [$lat, $lng, $lat];

        // Candidate sets — haversine pre-filter is safe because road distance
        // is never shorter than straight-line distance.
        $sets = [];

        if (! $type || $type === 'bus') {
            $sets['buses'] = Bus::fleetBacked()->with(['merchant:id,name', 'route:id,name,direction'])
                ->where('status', 'active')
                ->select('*')
                ->selectRaw("{$haversine} AS straight_distance", $haversineBindings)
                ->whereRaw("{$haversine} <= ?", [...$haversineBindings, $radius])
                ->get();
        }

        if (! $type || $type === 'parking') {
            $sets['parkings'] = Parking::with(['merchant:id,name', 'attributes:id,name,icon', 'media'])
                ->where('status', 'opened')
                ->where('is_hitee_verified', true)
                ->select('*')
                ->selectRaw("{$haversine} AS straight_distance", $haversineBindings)
                ->whereRaw("{$haversine} <= ?", [...$haversineBindings, $radius])
                ->get();
        }

        // One routing call covers every candidate type.
        $destinations = [];
        foreach ($sets as $items) {
            foreach ($items as $m) {
                $destinations[] = ['lat' => (float) $m->latitude, 'lng' => (float) $m->longitude];
            }
        }
        $road = app(RoutingService::class)->distancesFrom($lat, $lng, $destinations);

        $results = [];
        $pagination = [];
        $pageParams = [
            'buses' => 'bus_page',
            'parkings' => 'parking_page',
        ];

        $cursor = 0;
        foreach ($sets as $key => $items) {
            $items = $items->map(function ($m) use (&$cursor, $road) {
                $leg = $road[$cursor++] ?? null;
                $m->distance = $leg['distance_km'] ?? $m->straight_distance;
                $m->duration_min = $leg['duration_min'] ?? null;
                $m->distance_source = $leg === null ? 'straight_line' : 'road';

                return $m;
            })->filter(fn ($m) => $m->distance <= $radius)->sortBy('distance')->values();

            $pageParam = $pageParams[$key];
            $page = (int) $request->input($pageParam, 1);
            $paginator = new LengthAwarePaginator(
                $items->forPage($page, $perPage)->values(),
                $items->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'pageName' => $pageParam]
            );

            $results[$key] = collect($paginator->items())->map($this->nearbyMapper($key));
            $pagination[$key] = [
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
            ];
        }

        return apiResponse(true, 'Nearby items fetched successfully', $results, 200, [], $pagination);
    }

    private function nearbyMapper(string $type): callable
    {
        $distance = fn ($m) => [
            'distance_km' => isset($m->distance) ? round((float) $m->distance, 2) : null,
            'duration_min' => isset($m->duration_min) && $m->duration_min !== null ? round((float) $m->duration_min, 1) : null,
            'distance_source' => $m->distance_source ?? null,
        ];

        return match ($type) {
            'buses' => fn ($bus) => [
                'id' => $bus->id,
                'name' => $bus->name,
                'bus_number' => $bus->bus_number,
                'status' => $bus->status,
                'latitude' => $bus->latitude,
                'longitude' => $bus->longitude,
                ...$distance($bus),
                'merchant' => $bus->merchant?->name,
                'route' => $bus->route ? [
                    'id' => $bus->route->id,
                    'name' => $bus->route->name,
                    'direction' => $bus->route->direction,
                ] : null,
                'image_url' => $bus->featured_image_url,
                'type' => 'bus',
            ],
            'parkings' => fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'location' => $p->location,
                'status' => $p->status,
                'latitude' => $p->latitude,
                'longitude' => $p->longitude,
                ...$distance($p),
                'merchant' => $p->merchant?->name,
                'attributes' => $p->attributes->map(fn ($a) => [
                    'name' => $a->name,
                    'icon' => $a->icon_url,
                ]),
                'image_url' => $p->featured_image_url,
                'type' => 'parking',
            ],
            'service_partners' => fn ($sp) => [
                'id' => $sp->id,
                'name' => $sp->name,
                'service_type' => $sp->service_type,
                'address' => $sp->address,
                'latitude' => $sp->latitude,
                'longitude' => $sp->longitude,
                ...$distance($sp),
                'merchant' => $sp->merchant?->name,
                'type' => 'service_partner',
            ],
            'stops' => fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'latitude' => $s->latitude,
                'longitude' => $s->longitude,
                ...$distance($s),
                'type' => 'stop',
            ],
        };
    }

    /**
     * GET /api/misc/stops
     *
     * Search for stops by name.
     */
    public function searchStops(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|min:2',
            'include_places' => 'nullable|boolean',
        ]);

        $result = app(TransitRouteCache::class)->searchStops($request->get('search'), 20);
        $stops = collect($result['items'])->map(fn (array $stop) => [
            'id' => $stop['id'],
            'name' => $stop['name'],
            'latitude' => $stop['latitude'],
            'longitude' => $stop['longitude'],
            'type' => 'stop',
        ]);

        // Opt-in geocoded places after stops — same contract as the web route finder.
        if ($request->boolean('include_places') && trim((string) $request->get('search')) !== '') {
            foreach (app(GeocodingService::class)->searchPlaces((string) $request->get('search'), 5) as $place) {
                $stops->push([
                    'id' => null,
                    'name' => $place['name'],
                    'display_name' => $place['display_name'],
                    'latitude' => $place['latitude'],
                    'longitude' => $place['longitude'],
                    'type' => 'place',
                ]);
            }
        }

        return apiResponse(true, 'Stops fetched successfully', $stops);
    }

    /**
     * GET /api/misc/stops-cache/meta
     *
     * Lightweight metadata for the stop-autocomplete cache.
     */
    public function stopsCacheMeta()
    {
        return apiResponse(true, 'Stops cache metadata fetched successfully', app(TransitRouteCache::class)->stopsMeta());
    }

    /**
     * GET /api/misc/stops-cache
     *
     * Download only the stop-autocomplete cache for local use in the app.
     */
    public function stopsCacheDownload()
    {
        $cache = app(TransitRouteCache::class);
        $cache->loadStops();

        return response()->download($cache->stopsPath(), 'hitee-stops-cache.json', [
            'Content-Type' => 'application/json',
            'X-Stops-Cache-Checksum' => $cache->stopsMeta()['checksum'],
        ]);
    }

    /**
     * GET /api/misc/transit-cache/meta
     *
     * Small metadata endpoint mobile apps can poll before downloading the cache.
     */
    public function transitCacheMeta()
    {
        return apiResponse(true, 'Transit cache metadata fetched successfully', app(TransitRouteCache::class)->meta());
    }

    /**
     * GET /api/misc/transit-cache
     *
     * Download the complete transit cache for local/offline use in the app.
     */
    public function transitCacheDownload()
    {
        $cache = app(TransitRouteCache::class);
        $cache->load();

        return response()->download($cache->path(), 'hitee-transit-cache.json', [
            'Content-Type' => 'application/json',
            'X-Transit-Cache-Checksum' => $cache->meta()['checksum'],
        ]);
    }

    /**
     * GET /api/misc/route-finder
     *
     * Search for routes connecting two specific stop IDs using smart routing logic.
     * Leg distances use road-network routing when available and are marked with
     * distance_source.
     */
    public function routeFinder(Request $request)
    {
        $request->validate([
            'from_stop_id' => 'required_without:from_latitude|nullable|exists:stops,id',
            'to_stop_id' => 'required_without:to_latitude|nullable|exists:stops,id',
            'from_latitude' => 'required_with:from_longitude|nullable|numeric|between:-90,90',
            'from_longitude' => 'required_with:from_latitude|nullable|numeric|between:-180,180',
            'to_latitude' => 'required_with:to_longitude|nullable|numeric|between:-90,90',
            'to_longitude' => 'required_with:to_latitude|nullable|numeric|between:-180,180',
            'passenger_category' => 'nullable|string|in:student,old_age,tourist,standard',
        ]);

        try {
            $input = $request->only([
                'from_stop_id', 'to_stop_id',
                'from_latitude', 'from_longitude',
                'to_latitude', 'to_longitude',
            ]);
            // What-if exploration uses the requested category; otherwise the
            // rider's own verified KYC decides which fares they see.
            $input['passenger_category'] = $request->input('passenger_category')
                ?? $request->user()?->passenger_category
                ?? 'standard';
            $options = app(RouteFinderService::class)->plan($input);
        } catch (\InvalidArgumentException $exception) {
            return apiResponse(false, $exception->getMessage(), '', 400);
        }

        return apiResponse(true, 'Routes found successfully', $options);
    }
}
