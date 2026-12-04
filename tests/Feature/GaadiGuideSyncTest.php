<?php

namespace Tests\Feature;

use App\Models\ExternalTransitRoute;
use App\Models\ExternalTransitStop;
use App\Services\Transit\GaadiGuideSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GaadiGuideSyncTest extends TestCase
{
    use RefreshDatabase;

    public static array $stopsPayload = [];

    public static array $routesPayload = [];

    private function fakeGaadiGuide(array $routeDetailOverrides = []): void
    {
        self::$stopsPayload = [
            ['id' => 'stop-1', 'name' => 'Naya Buspark', 'lat' => 27.735087, 'lng' => 85.308239, 'type' => 'bus_stop', 'slug' => 'naya-buspark', 'updatedAt' => '2026-09-01T17:30:45.874Z'],
            ['id' => 'stop-2', 'name' => 'Dhulikhel Stop', 'lat' => 27.621500, 'lng' => 85.539800, 'type' => 'bus_stop', 'slug' => 'dhulikhel-stop', 'updatedAt' => '2026-09-01T17:30:45.874Z'],
        ];
        self::$routesPayload = [
            ['id' => 'route-ext-1', 'slug' => 'dhulikhel-new-buspark', 'name' => 'Dhulikhel - New Buspark', 'color' => '6060FF', 'mode' => 'bus', 'isLoop' => false, 'distanceMeters' => 32661.4, 'durationMins' => 130, 'updatedAt' => '2026-09-01T17:31:21.605Z'],
        ];

        Http::fake(function ($request) use ($routeDetailOverrides) {
            $url = $request->url();

            if (str_contains($url, '/api/stops')) {
                return Http::response(self::$stopsPayload);
            }

            if (str_contains($url, '/map/complete')) {
                return Http::response(array_merge([
                    'id' => 'route-ext-1',
                    'mode' => 'bus',
                    'color' => '6060FF',
                    'isLoop' => false,
                    'slug' => 'dhulikhel-new-buspark',
                    'directions' => [[
                        'directionCode' => 0,
                        'name' => 'Dhulikhel - New Buspark',
                        'originStopId' => 'stop-1',
                        'destinationStopId' => 'stop-2',
                        'distanceMeters' => 32661.4,
                        'geom' => ['type' => 'LineString', 'coordinates' => [[85.308239, 27.735087], [85.5398, 27.6215]]],
                        'updatedAt' => '2026-09-01T17:31:21.605Z',
                    ]],
                    'stops' => [
                        ['order' => 0, 'id' => 'stop-1', 'name' => 'Naya Buspark', 'slug' => 'naya-buspark', 'lat' => 27.735087, 'lng' => 85.308239, 'previewDirection' => [0, 1]],
                        ['order' => 1, 'id' => 'stop-2', 'name' => 'Dhulikhel Stop', 'slug' => 'dhulikhel-stop', 'lat' => 27.6215, 'lng' => 85.5398, 'previewDirection' => [0, 1]],
                    ],
                ], $routeDetailOverrides));
            }

            if (str_contains($url, '/api/routes')) {
                return Http::response(self::$routesPayload);
            }

            // OSRM routing enhancement
            if (str_contains($url, '/route/v1/driving/')) {
                return Http::response([
                    'code' => 'Ok',
                    'routes' => [['geometry' => ['coordinates' => [[85.308239, 27.735087], [85.4, 27.68], [85.5398, 27.6215]]]]],
                ]);
            }

            return Http::response('not found', 404);
        });
    }

    public function test_sync_imports_stops_and_routes_with_road_geometry(): void
    {
        config()->set('services.osrm.base_url', 'http://osrm.test');
        $this->fakeGaadiGuide();

        $stats = app(GaadiGuideSyncService::class)->sync();

        $this->assertSame(2, $stats['stops']['created']);
        $this->assertSame(1, $stats['routes']['created']);

        $route = ExternalTransitRoute::sole();
        $this->assertSame('Dhulikhel - New Buspark', $route->name);
        $this->assertSame('6060FF', $route->color);
        // Road-network geometry has the extra intermediate coordinate OSRM returned.
        $this->assertSame('road_network', $route->directions[0]['geometry_source']);
        $this->assertCount(3, $route->directions[0]['geometry']);
        $this->assertCount(2, $route->stops);
    }

    public function test_sync_updates_existing_rows_and_inserts_new_ones_without_duplicates(): void
    {
        config()->set('services.osrm.base_url', 'http://osrm.test');
        $this->fakeGaadiGuide();
        app(GaadiGuideSyncService::class)->sync();

        // Second run with identical payloads — everything unchanged, no duplicates.
        $stats = app(GaadiGuideSyncService::class)->sync();
        $this->assertSame(0, $stats['stops']['created']);
        $this->assertSame(2, $stats['stops']['unchanged']);
        $this->assertSame(0, $stats['routes']['created']);
        $this->assertSame(1, $stats['routes']['unchanged']);
        $this->assertSame(2, ExternalTransitStop::count());
        $this->assertSame(1, ExternalTransitRoute::count());

        // Third run: stop moved upstream — existing row must be updated, not duplicated.
        // Http::fake callbacks stack in Laravel, so mutate the shared payload
        // instead of registering a second fake (the first one's catch-all
        // would shadow it).
        self::$stopsPayload = [
            ['id' => 'stop-1', 'name' => 'Naya Buspark', 'lat' => 27.736, 'lng' => 85.309, 'type' => 'bus_stop', 'slug' => 'naya-buspark', 'updatedAt' => '2026-09-02T00:00:00Z'],
            ['id' => 'stop-2', 'name' => 'Dhulikhel Stop', 'lat' => 27.6215, 'lng' => 85.5398, 'type' => 'bus_stop', 'slug' => 'dhulikhel-stop', 'updatedAt' => '2026-09-01T17:30:45Z'],
            ['id' => 'stop-3', 'name' => 'New Stop', 'lat' => 27.7, 'lng' => 85.4, 'type' => 'bus_stop', 'slug' => 'new-stop', 'updatedAt' => '2026-09-02T00:00:00Z'],
        ];
        self::$routesPayload = [];

        $stats = app(GaadiGuideSyncService::class)->sync();
        $this->assertSame(1, $stats['stops']['created']);
        $this->assertSame(1, $stats['stops']['updated']);
        $this->assertSame(1, $stats['stops']['unchanged']);
        $this->assertSame(3, ExternalTransitStop::count());
        $this->assertSame(27.736, (float) ExternalTransitStop::where('external_id', 'stop-1')->sole()->latitude);
    }

    public function test_geometry_falls_back_to_original_when_osrm_is_unavailable(): void
    {
        config()->set('services.osrm.base_url', '');
        $this->fakeGaadiGuide();

        app(GaadiGuideSyncService::class)->sync();

        $route = ExternalTransitRoute::sole();
        $this->assertSame('original', $route->directions[0]['geometry_source']);
        $this->assertCount(2, $route->directions[0]['geometry']);
    }
}
