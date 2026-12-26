<?php

namespace Tests\Feature\Api;

use App\Models\Bus;
use App\Models\Route;
use App\Models\Stop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoutePathApiTest extends TestCase
{
    use RefreshDatabase;

    private function enableRouting(): void
    {
        config(['services.osrm.base_url' => 'https://osrm.test']);
        config(['services.osrm.path_cache_ttl' => 0]);

        Http::preventStrayRequests();
        Http::fake(function ($request) {
            if (! preg_match('#/route/v1/driving/([^?]+)#', $request->url(), $matches)) {
                return Http::response(['code' => 'Bad'], 400);
            }

            $points = array_map(
                fn ($pair) => array_map('floatval', explode(',', $pair)),
                explode(';', urldecode($matches[1]))
            );
            $a = $points[0];
            $b = $points[count($points) - 1];
            $mid = [($a[0] + $b[0]) / 2 + 0.005, ($a[1] + $b[1]) / 2 + 0.005];

            return Http::response([
                'code' => 'Ok',
                'routes' => [[
                    'distance' => 2000,
                    'duration' => 300,
                    'geometry' => [
                        'type' => 'LineString',
                        'coordinates' => [$a, $mid, $b],
                    ],
                    'legs' => [
                        ['distance' => 2000, 'duration' => 300],
                    ],
                ]],
            ]);
        });
    }

    private function createRoutedBus(): array
    {
        $stop1 = Stop::create(['name' => 'Stop A', 'latitude' => 27.7000, 'longitude' => 85.3000]);
        $stop2 = Stop::create(['name' => 'Stop B', 'latitude' => 27.7100, 'longitude' => 85.3100]);
        $stop3 = Stop::create(['name' => 'Stop C', 'latitude' => 27.7200, 'longitude' => 85.3200]);

        $route = Route::create(['name' => 'Route 1', 'direction' => 'inbound']);
        $route->stops()->createMany([
            ['stop_id' => $stop1->id, 'stop_name' => $stop1->name, 'latitude' => $stop1->latitude, 'longitude' => $stop1->longitude, 'order' => 1],
            ['stop_id' => $stop2->id, 'stop_name' => $stop2->name, 'latitude' => $stop2->latitude, 'longitude' => $stop2->longitude, 'order' => 2],
            ['stop_id' => $stop3->id, 'stop_name' => $stop3->name, 'latitude' => $stop3->latitude, 'longitude' => $stop3->longitude, 'order' => 3],
        ]);

        $bus = Bus::create([
            'name' => 'KTM-01',
            'bus_number' => 'BA 1 PA 1234',
            'total_capacity' => 40,
            'hwid' => 'BUS-HWID-01',
            'status' => 'active',
            'fleet_vehicle_id' => 1001,
            'route_id' => $route->id,
        ]);

        return [$bus, $route, [$stop1, $stop2, $stop3]];
    }

    public function test_bus_details_include_road_following_route_path(): void
    {
        $this->enableRouting();
        [$bus] = $this->createRoutedBus();
        $bus->locations()->create([
            'latitude' => 27.7000,
            'longitude' => 85.3000,
            'heading' => 91.25,
            'speed' => 24.5,
            'recorded_at' => now(),
        ]);

        $response = $this->getJson('/api/buses/'.$bus->id);

        $response->assertStatus(200)
            ->assertJsonPath('content.route.path.source', 'road')
            ->assertJsonPath('content.route.path.distance_km', 4)
            ->assertJsonPath('content.route.path.duration_min', 10)
            ->assertJsonPath('content.current_position.heading', 91.25)
            ->assertJsonPath('content.current_position.speed', 24.5);

        $this->assertCount(5, $response->json('content.route.path.coordinates'));
        $this->assertEquals(2.0, $response->json('content.route.path.legs.0.distance_km'));
        $this->assertEquals(2.0, $response->json('content.route.path.legs.1.distance_km'));
        $this->assertEqualsWithDelta(27.71, $response->json('content.route.path.coordinates.1.latitude'), 0.0001);
        $this->assertEqualsWithDelta(85.31, $response->json('content.route.path.coordinates.1.longitude'), 0.0001);
    }

    public function test_bus_details_fall_back_to_marked_straight_line_path_without_routing(): void
    {
        [$bus] = $this->createRoutedBus();

        $response = $this->getJson('/api/buses/'.$bus->id);

        $response->assertStatus(200)
            ->assertJsonPath('content.route.path.source', 'straight_line');

        $this->assertCount(3, $response->json('content.route.path.coordinates'));
    }

    public function test_bus_details_can_omit_path_for_live_position_polling(): void
    {
        $this->enableRouting();
        [$bus] = $this->createRoutedBus();

        $response = $this->getJson('/api/buses/'.$bus->id.'?include_path=0');

        $response->assertStatus(200)
            ->assertJsonPath('content.route.path', null);
    }

    public function test_web_route_path_endpoint_returns_road_coordinates(): void
    {
        $this->enableRouting();
        [, $route] = $this->createRoutedBus();

        $response = $this->actingAs(User::factory()->create())->getJson('/routes/'.$route->id.'/path');

        $response->assertStatus(200)
            ->assertJsonPath('content.source', 'road')
            ->assertJsonPath('content.distance_km', 4);

        $this->assertCount(5, $response->json('content.coordinates'));
    }

    public function test_route_details_include_road_following_path(): void
    {
        $this->enableRouting();
        [, $route] = $this->createRoutedBus();

        $response = $this->getJson('/api/routes/'.$route->id);

        $response->assertStatus(200)
            ->assertJsonPath('content.id', $route->id)
            ->assertJsonPath('content.path.source', 'road')
            ->assertJsonPath('content.path.distance_km', 4);

        $this->assertCount(3, $response->json('content.stops'));
        $this->assertCount(5, $response->json('content.path.coordinates'));
    }

    public function test_route_finder_uses_road_leg_distances(): void
    {
        $this->enableRouting();
        [, , $stops] = $this->createRoutedBus();
        Sanctum::actingAs(User::factory()->create());
        $this->artisan('transit:refresh-route-cache');

        $response = $this->getJson("/api/misc/route-finder?from_stop_id={$stops[0]->id}&to_stop_id={$stops[2]->id}");

        $response->assertStatus(200)
            ->assertJsonPath('content.0.legs.0.distance_km', 4)
            ->assertJsonPath('content.0.legs.0.distance_source', 'road')
            ->assertJsonPath('content.0.total_distance_km', 4);

        // Legs carry road-snapped geometry for client plotting — resolved
        // through the routing backend once per unique leg, then cached.
        $geometry = $response->json('content.0.legs.0.geometry');
        $this->assertNotNull($geometry);
        $this->assertSame('road', $geometry['source']);
        $this->assertNotEmpty($geometry['coordinates']);

        // Two leg calls for the cache refresh metadata, two more resolving
        // the leg geometry (caching is disabled in tests).
        Http::assertSentCount(4);
    }

    public function test_web_route_path_preview_returns_road_coordinates(): void
    {
        $this->enableRouting();

        $response = $this->actingAs(User::factory()->create())->postJson('/route-path-preview', [
            'waypoints' => [
                ['lat' => 27.7000, 'lng' => 85.3000],
                ['lat' => 27.7100, 'lng' => 85.3100],
                ['lat' => 27.7200, 'lng' => 85.3200],
            ],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('content.source', 'road')
            ->assertJsonPath('content.distance_km', 4);

        $this->assertCount(5, $response->json('content.coordinates'));
    }

    public function test_route_path_requests_each_stop_pair_as_an_isolated_two_point_leg(): void
    {
        $this->enableRouting();
        [, $route] = $this->createRoutedBus();

        $this->getJson('/api/routes/'.$route->id);

        // Every routing request must carry exactly one stop pair — feeding the
        // whole sequence to one multi-waypoint request lets one-way and turn
        // restrictions at intermediate stops drag the line into detours no
        // vehicle actually drives.
        Http::assertSent(function ($request) {
            if (! preg_match('#/route/v1/driving/([^?]+)#', $request->url(), $matches)) {
                return true;
            }

            return substr_count($matches[1], ';') === 1;
        });
        Http::assertSentCount(2);
    }

    public function test_route_path_degrades_a_failed_leg_to_a_straight_segment_without_losing_the_route(): void
    {
        config(['services.osrm.base_url' => 'https://osrm.test']);
        config(['services.osrm.path_cache_ttl' => 0]);

        Http::preventStrayRequests();
        Http::fake(function ($request) {
            // Fail only the first pair (Stop A -> Stop B).
            if (str_contains($request->url(), '85.3,27.7;85.31,27.71')) {
                return Http::response(['code' => 'Error'], 500);
            }

            return Http::response([
                'code' => 'Ok',
                'routes' => [[
                    'distance' => 2000,
                    'duration' => 300,
                    'geometry' => [
                        'type' => 'LineString',
                        'coordinates' => [[85.31, 27.71], [85.315, 27.715], [85.32, 27.72]],
                    ],
                    'legs' => [['distance' => 2000, 'duration' => 300]],
                ]],
            ]);
        });
        [, $route] = $this->createRoutedBus();

        $response = $this->getJson('/api/routes/'.$route->id);

        $response->assertStatus(200)
            ->assertJsonPath('content.path.source', 'road');

        // The failed leg still occupies its slot (haversine, no duration) so
        // leg indexes continue to align with the stop sequence, and the
        // healthy leg contributes its road distance.
        $legs = $response->json('content.path.legs');
        $this->assertCount(2, $legs);
        $this->assertNull($legs[0]['duration_min']);
        $this->assertEquals(2.0, $legs[1]['distance_km']);
        $this->assertGreaterThan(0.5, $legs[0]['distance_km']);
    }

    public function test_metadata_only_resolution_does_not_poison_later_geometry_requests(): void
    {
        config(['services.osrm.base_url' => 'https://osrm.test']);
        // Caching stays ENABLED here — the regression this guards against only
        // exists when legs are cached: a metadata-first fetch (transit cache
        // rebuild) used to satisfy a later geometry request with empty
        // coordinates, silently straight-lining plotted routes for a day.
        config(['services.osrm.path_cache_ttl' => 3600]);

        Http::preventStrayRequests();
        Http::fake(function ($request) {
            if (! preg_match('#/route/v1/driving/([^?]+)#', $request->url(), $matches)) {
                return Http::response(['code' => 'Bad'], 400);
            }

            $points = array_map(
                fn ($pair) => array_map('floatval', explode(',', $pair)),
                explode(';', urldecode($matches[1]))
            );
            $a = $points[0];
            $b = $points[count($points) - 1];
            $withGeometry = str_contains($request->url(), 'overview=full');

            return Http::response([
                'code' => 'Ok',
                'routes' => [[
                    'distance' => 2000,
                    'duration' => 300,
                    'geometry' => [
                        'type' => 'LineString',
                        'coordinates' => $withGeometry ? [$a, $b] : [],
                    ],
                    'legs' => [['distance' => 2000, 'duration' => 300]],
                ]],
            ]);
        });
        [, $route] = $this->createRoutedBus();

        // Metadata-first resolution, as the transit cache rebuild does.
        Artisan::call('transit:refresh-route-cache');

        // A later geometry request must still carry real coordinates.
        $response = $this->getJson('/api/routes/'.$route->id);

        $response->assertStatus(200)
            ->assertJsonPath('content.path.source', 'road');
        $this->assertNotEmpty($response->json('content.path.coordinates'));
    }
}
