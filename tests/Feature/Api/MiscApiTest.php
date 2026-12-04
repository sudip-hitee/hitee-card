<?php

namespace Tests\Feature\Api;

use App\Models\Bus;
use App\Models\Parking;
use App\Models\Route;
use App\Models\Stop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MiscApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test searching for stops.
     *
     * @return void
     */
    public function test_can_search_stops()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Stop::create(['name' => 'Kalanki', 'latitude' => 27.6939, 'longitude' => 85.2817]);
        Stop::create(['name' => 'Koteshwor', 'latitude' => 27.6756, 'longitude' => 85.3460]);
        $this->artisan('transit:refresh-route-cache');

        $response = $this->getJson('/api/misc/stops?search=Kala');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'content')
            ->assertJsonFragment(['name' => 'Kalanki']);
    }

    /**
     * Test route finder with a direct route.
     *
     * @return void
     */
    public function test_route_finder_direct_path()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $stop1 = Stop::create(['name' => 'Stop A', 'latitude' => 27.7000, 'longitude' => 85.3000]);
        $stop2 = Stop::create(['name' => 'Stop B', 'latitude' => 27.7100, 'longitude' => 85.3100]);
        $stop3 = Stop::create(['name' => 'Stop C', 'latitude' => 27.7200, 'longitude' => 85.3200]);

        $route = Route::create(['name' => 'Route 1', 'direction' => 'inbound', 'status' => 'active']);

        // Attach stops to route
        $route->stops()->createMany([
            ['stop_id' => $stop1->id, 'stop_name' => $stop1->name, 'latitude' => $stop1->latitude, 'longitude' => $stop1->longitude, 'order' => 1],
            ['stop_id' => $stop2->id, 'stop_name' => $stop2->name, 'latitude' => $stop2->latitude, 'longitude' => $stop2->longitude, 'order' => 2],
            ['stop_id' => $stop3->id, 'stop_name' => $stop3->name, 'latitude' => $stop3->latitude, 'longitude' => $stop3->longitude, 'order' => 3],
        ]);

        $this->artisan('transit:refresh-route-cache');

        $response = $this->getJson("/api/misc/route-finder?from_stop_id={$stop1->id}&to_stop_id={$stop3->id}");

        $response->assertStatus(200)
            ->assertJsonStructure(['status', 'content' => [['total_fare_pts', 'legs']]]);

        $this->assertNotEmpty($response->json('content'));
        $this->assertEquals('Route 1', $response->json('content.0.legs.0.route_name'));
    }

    /**
     * Test route finder validation.
     *
     * @return void
     */
    public function test_route_finder_validation()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Missing parameters
        $response = $this->getJson('/api/misc/route-finder');
        $response->assertStatus(422)
            ->assertJson([
                'status' => false,
            ])
            ->assertJsonStructure([
                'content' => ['from_stop_id', 'to_stop_id'],
            ]);

        // Same stop
        $stop = Stop::create(['name' => 'Stop A', 'latitude' => 27.7, 'longitude' => 85.3]);
        $response = $this->getJson("/api/misc/route-finder?from_stop_id={$stop->id}&to_stop_id={$stop->id}");
        $response->assertStatus(400);
    }

    /**
     * Test nearby API endpoint.
     *
     * @return void
     */
    public function test_can_fetch_nearby_items()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Create a bus nearby (Kalanki)
        Bus::create([
            'name' => 'Kalanki Express',
            'bus_number' => 'BA 1 PA 1234',
            'hwid' => 'BUS-001',
            'status' => 'active',
            'fleet_vehicle_id' => 1001,
            'latitude' => 27.6939,
            'longitude' => 85.2817,
        ]);

        // Create a parking nearby (Kalanki)
        $parking = Parking::create([
            'name' => 'Kalanki Parking',
            'location' => 'Kalanki Chowk',
            'status' => 'opened',
            'latitude' => 27.6940,
            'longitude' => 85.2818,
        ]);

        $parking->fees()->create([
            'title' => 'First Hour',
            'price_rs' => 20,
            'price_pts' => 20,
        ]);
        $parking->fees()->create([
            'title' => 'Onwards',
            'price_rs' => 10,
            'price_pts' => 10,
        ]);

        // Create a bus far away (Koteshwor - ~6km away)
        Bus::create([
            'name' => 'Koteshwor Bus',
            'bus_number' => 'BA 2 PA 5678',
            'hwid' => 'BUS-002',
            'status' => 'active',
            'fleet_vehicle_id' => 1002,
            'latitude' => 27.6756,
            'longitude' => 85.3460,
        ]);

        // Request nearby items within 1km of Kalanki
        $response = $this->getJson('/api/misc/nearby?lat=27.6939&long=85.2817&radius=1');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'content' => ['buses', 'parkings'],
                'paginate' => ['buses', 'parkings'],
            ]);

        $this->assertCount(1, $response->json('content.buses'));
        $this->assertCount(1, $response->json('content.parkings'));
        $this->assertEquals('Kalanki Express', $response->json('content.buses.0.name'));

        // Test filtering by type=bus
        $response = $this->getJson('/api/misc/nearby?lat=27.6939&long=85.2817&radius=1&type=bus');
        $response->assertStatus(200)
            ->assertJsonStructure(['content' => ['buses']])
            ->assertJsonMissingPath('content.parkings');

        // Test larger radius to include Koteshwor
        $response = $this->getJson('/api/misc/nearby?lat=27.6939&long=85.2817&radius=10&type=bus');
        $this->assertCount(2, $response->json('content.buses'));
    }

    /**
     * Unverified parkings are excluded from the nearby endpoint.
     */
    public function test_unverified_parkings_are_excluded_from_nearby()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Parking::create([
            'name' => 'Verified Parking',
            'location' => 'Kalanki Chowk',
            'status' => 'opened',
            'latitude' => 27.6940,
            'longitude' => 85.2818,
            'is_hitee_verified' => true,
        ]);

        Parking::create([
            'name' => 'Unverified Parking',
            'location' => 'Kalanki Chowk',
            'status' => 'opened',
            'latitude' => 27.6940,
            'longitude' => 85.2818,
            'is_hitee_verified' => false,
        ]);

        $response = $this->getJson('/api/misc/nearby?lat=27.6939&long=85.2817&radius=1&type=parking');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('content.parkings'));
        $this->assertEquals('Verified Parking', $response->json('content.parkings.0.name'));
    }

    public function test_route_finder_uses_route_stop_fare_matrix_and_formats_fares(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $stop1 = Stop::create(['name' => 'Stop A', 'latitude' => 27.7000, 'longitude' => 85.3000]);
        $stop2 = Stop::create(['name' => 'Stop B', 'latitude' => 27.7100, 'longitude' => 85.3100]);
        $stop3 = Stop::create(['name' => 'Stop C', 'latitude' => 27.7200, 'longitude' => 85.3200]);
        $route = Route::create(['name' => 'Fare Route', 'direction' => 'inbound']);
        $route->stops()->createMany([
            ['stop_id' => $stop1->id, 'stop_name' => $stop1->name, 'latitude' => $stop1->latitude, 'longitude' => $stop1->longitude, 'order' => 1],
            ['stop_id' => $stop2->id, 'stop_name' => $stop2->name, 'latitude' => $stop2->latitude, 'longitude' => $stop2->longitude, 'order' => 2],
            ['stop_id' => $stop3->id, 'stop_name' => $stop3->name, 'latitude' => $stop3->latitude, 'longitude' => $stop3->longitude, 'order' => 3],
        ]);
        $routeStops = $route->stops()->orderBy('order')->get();
        $fare = $route->fares()->create([
            'name' => 'Approved fare',
            'status' => 'approved',
            'effective_from' => now()->subDay(),
        ]);
        $fare->matrices()->create([
            'from_stop_id' => $routeStops[0]->id,
            'to_stop_id' => $routeStops[2]->id,
            'amount' => 25.50,
        ]);

        $this->artisan('transit:refresh-route-cache');
        $response = $this->getJson("/api/misc/route-finder?from_stop_id={$stop1->id}&to_stop_id={$stop3->id}");

        $response->assertStatus(200)
            ->assertJsonPath('content.0.total_fare_pts', 25.5)
            ->assertJsonPath('content.0.total_fare.amount', 25.5)
            ->assertJsonPath('content.0.total_fare.formatted', '25.5 pts')
            ->assertJsonPath('content.0.total_fare.complete', true)
            ->assertJsonPath('content.0.legs.0.fare_available', true)
            ->assertJsonPath('content.0.legs.0.from_stop_id', $stop1->id)
            ->assertJsonPath('content.0.legs.0.to_stop_id', $stop3->id);
    }

    public function test_route_finder_marks_missing_fares_unavailable_instead_of_free(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $stop1 = Stop::create(['name' => 'Stop A', 'latitude' => 27.7000, 'longitude' => 85.3000]);
        $stop2 = Stop::create(['name' => 'Stop B', 'latitude' => 27.7100, 'longitude' => 85.3100]);
        $route = Route::create(['name' => 'No Fare Route', 'direction' => 'inbound']);
        $route->stops()->createMany([
            ['stop_id' => $stop1->id, 'stop_name' => $stop1->name, 'latitude' => $stop1->latitude, 'longitude' => $stop1->longitude, 'order' => 1],
            ['stop_id' => $stop2->id, 'stop_name' => $stop2->name, 'latitude' => $stop2->latitude, 'longitude' => $stop2->longitude, 'order' => 2],
        ]);

        $this->artisan('transit:refresh-route-cache');
        $response = $this->getJson("/api/misc/route-finder?from_stop_id={$stop1->id}&to_stop_id={$stop2->id}");

        $response->assertStatus(200)
            ->assertJsonPath('content.0.total_fare_pts', null)
            ->assertJsonPath('content.0.total_fare.formatted', 'Fare unavailable')
            ->assertJsonPath('content.0.total_fare.complete', false)
            ->assertJsonPath('content.0.legs.0.fare_available', false);
    }

    public function test_transit_cache_can_be_downloaded_for_local_app_storage(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Stop::create(['name' => 'Cache Stop', 'latitude' => 27.7, 'longitude' => 85.3]);
        $this->artisan('transit:refresh-route-cache');

        $meta = $this->getJson('/api/misc/transit-cache/meta');
        $meta->assertStatus(200)
            ->assertJsonStructure(['content' => ['version', 'generated_at', 'size_bytes', 'checksum']]);
        $this->assertSame(64, strlen($meta->json('content.checksum')));

        $download = $this->get('/api/misc/transit-cache');
        $download->assertStatus(200)
            ->assertHeader('X-Transit-Cache-Checksum', $meta->json('content.checksum'));
        $this->assertStringContainsString('hitee-transit-cache.json', (string) $download->headers->get('content-disposition'));
    }

    public function test_route_finder_accepts_coordinates_and_returns_walking_guidance(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $stop1 = Stop::create(['name' => 'Origin Stop', 'latitude' => 27.7000, 'longitude' => 85.3000]);
        $stop2 = Stop::create(['name' => 'Destination Stop', 'latitude' => 27.7100, 'longitude' => 85.3100]);
        $route = Route::create(['name' => 'Walking Route', 'direction' => 'inbound']);
        $route->stops()->createMany([
            ['stop_id' => $stop1->id, 'stop_name' => $stop1->name, 'latitude' => $stop1->latitude, 'longitude' => $stop1->longitude, 'order' => 1],
            ['stop_id' => $stop2->id, 'stop_name' => $stop2->name, 'latitude' => $stop2->latitude, 'longitude' => $stop2->longitude, 'order' => 2],
        ]);
        $this->artisan('transit:refresh-route-cache');

        $response = $this->getJson('/api/misc/route-finder?'.http_build_query([
            'from_latitude' => 27.7005,
            'from_longitude' => 85.3005,
            'to_latitude' => 27.7105,
            'to_longitude' => 85.3105,
        ]));

        $response->assertStatus(200)
            ->assertJsonPath('content.0.access.type', 'walking')
            ->assertJsonPath('content.0.access.stop.name', 'Origin Stop')
            ->assertJsonPath('content.0.egress.type', 'walking')
            ->assertJsonPath('content.0.egress.stop.name', 'Destination Stop');
        $this->assertStringContainsString('Origin Stop', $response->json('content.0.access.instruction'));
        $this->assertStringContainsString('your destination', $response->json('content.0.egress.instruction'));
        $this->assertGreaterThan(0, $response->json('content.0.total_walking_distance_km'));
    }

    public function test_coordinate_inputs_must_be_complete_valid_pairs(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $stop = Stop::create(['name' => 'Validation Stop', 'latitude' => 27.7, 'longitude' => 85.3]);

        $this->getJson('/api/misc/route-finder?'.http_build_query([
            'from_latitude' => 'not-a-coordinate',
            'from_longitude' => 85.3,
            'to_stop_id' => $stop->id,
        ]))->assertStatus(422);

        $this->getJson('/api/misc/route-finder?'.http_build_query([
            'from_latitude' => 27.7,
            'to_stop_id' => $stop->id,
        ]))->assertStatus(422)
            ->assertJsonStructure(['content' => ['from_longitude']]);
    }

    public function test_random_far_coordinate_still_resolves_to_nearest_stop(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $stop1 = Stop::create(['name' => 'Nearest Origin', 'latitude' => 27.7000, 'longitude' => 85.3000]);
        $stop2 = Stop::create(['name' => 'Nearest Destination', 'latitude' => 27.7100, 'longitude' => 85.3100]);
        $route = Route::create(['name' => 'Random Coordinate Route', 'direction' => 'inbound']);
        $route->stops()->createMany([
            ['stop_id' => $stop1->id, 'stop_name' => $stop1->name, 'latitude' => $stop1->latitude, 'longitude' => $stop1->longitude, 'order' => 1],
            ['stop_id' => $stop2->id, 'stop_name' => $stop2->name, 'latitude' => $stop2->latitude, 'longitude' => $stop2->longitude, 'order' => 2],
        ]);
        $this->artisan('transit:refresh-route-cache');

        $response = $this->getJson('/api/misc/route-finder?'.http_build_query([
            'from_latitude' => 20,
            'from_longitude' => 80,
            'to_latitude' => 30,
            'to_longitude' => 90,
        ]));

        $response->assertStatus(200)
            ->assertJsonPath('content.0.access.stop.name', 'Nearest Origin')
            ->assertJsonPath('content.0.egress.stop.name', 'Nearest Destination')
            ->assertJsonPath('content.0.access.distance_source', 'straight_line');
        $this->assertGreaterThan(1000, $response->json('content.0.access.distance_km'));
    }

    public function test_walking_guidance_uses_foot_network_when_available(): void
    {
        config()->set('services.osrm_foot.base_url', 'http://osrm-foot.test');
        Sanctum::actingAs(User::factory()->create());

        $stop1 = Stop::create(['name' => 'Foot Origin', 'latitude' => 27.7000, 'longitude' => 85.3000]);
        $stop2 = Stop::create(['name' => 'Foot Destination', 'latitude' => 27.7100, 'longitude' => 85.3100]);
        $route = Route::create(['name' => 'Foot Network Route', 'direction' => 'inbound']);
        $route->stops()->createMany([
            ['stop_id' => $stop1->id, 'stop_name' => $stop1->name, 'latitude' => $stop1->latitude, 'longitude' => $stop1->longitude, 'order' => 1],
            ['stop_id' => $stop2->id, 'stop_name' => $stop2->name, 'latitude' => $stop2->latitude, 'longitude' => $stop2->longitude, 'order' => 2],
        ]);
        $this->artisan('transit:refresh-route-cache');

        Http::fake([
            '*/table/v1/foot/*' => Http::response([
                'code' => 'Ok',
                'distances' => [[120.0, 130.0]],
                'durations' => [[100.0, 110.0]],
            ]),
            '*/route/v1/foot/*' => Http::response([
                'code' => 'Ok',
                'routes' => [[
                    'distance' => 150.0,
                    'duration' => 126.0,
                    'geometry' => ['coordinates' => [[85.3000, 27.7000], [85.3003, 27.7002], [85.3005, 27.7005]]],
                ]],
            ]),
        ]);

        $response = $this->getJson('/api/misc/route-finder?'.http_build_query([
            'from_latitude' => 27.7005,
            'from_longitude' => 85.3005,
            'to_stop_id' => $stop2->id,
        ]));

        $response->assertStatus(200)
            ->assertJsonPath('content.0.access.distance_source', 'walking_network')
            ->assertJsonPath('content.0.access.distance_km', 0.15)
            ->assertJsonPath('content.0.access.duration_min', 2.1);
        $this->assertNotEmpty($response->json('content.0.access.geometry'));
    }

    public function test_walking_nearest_stop_prefers_walking_distance_over_straight_line(): void
    {
        config()->set('services.osrm_foot.base_url', 'http://osrm-foot.test');
        Sanctum::actingAs(User::factory()->create());

        $closeButBlocked = Stop::create(['name' => 'Close But Blocked', 'latitude' => 27.7001, 'longitude' => 85.3001]);
        $walkingNearer = Stop::create(['name' => 'Walking Nearer', 'latitude' => 27.7005, 'longitude' => 85.3005]);
        $destination = Stop::create(['name' => 'Far Destination', 'latitude' => 27.7100, 'longitude' => 85.3100]);
        $route = Route::create(['name' => 'Selection Route', 'direction' => 'inbound']);
        $route->stops()->createMany([
            ['stop_id' => $closeButBlocked->id, 'stop_name' => $closeButBlocked->name, 'latitude' => $closeButBlocked->latitude, 'longitude' => $closeButBlocked->longitude, 'order' => 1],
            ['stop_id' => $walkingNearer->id, 'stop_name' => $walkingNearer->name, 'latitude' => $walkingNearer->latitude, 'longitude' => $walkingNearer->longitude, 'order' => 2],
            ['stop_id' => $destination->id, 'stop_name' => $destination->name, 'latitude' => $destination->latitude, 'longitude' => $destination->longitude, 'order' => 3],
        ]);
        $this->artisan('transit:refresh-route-cache');

        // Candidates are sorted crow-fly: Close But Blocked, Walking Nearer, Far Destination.
        // The walking network says the second stop is much closer on foot (e.g. river crossing).
        Http::fake([
            '*/table/v1/foot/*' => Http::response([
                'code' => 'Ok',
                'distances' => [[900.0, 60.0, 5000.0]],
                'durations' => [[800.0, 50.0, 4000.0]],
            ]),
            '*/route/v1/foot/*' => Http::response([
                'code' => 'Ok',
                'routes' => [[
                    'distance' => 60.0,
                    'duration' => 48.0,
                    'geometry' => ['coordinates' => [[85.3005, 27.7005], [85.3000, 27.7000]]],
                ]],
            ]),
        ]);

        $response = $this->getJson('/api/misc/route-finder?'.http_build_query([
            'from_latitude' => 27.7000,
            'from_longitude' => 85.3000,
            'to_stop_id' => $destination->id,
        ]));

        $response->assertStatus(200)
            ->assertJsonPath('content.0.access.stop.name', 'Walking Nearer')
            ->assertJsonPath('content.0.access.distance_source', 'walking_network')
            ->assertJsonPath('content.0.access.distance_km', 0.06);
    }

    public function test_walking_guidance_falls_back_to_straight_line_when_foot_router_fails(): void
    {
        config()->set('services.osrm_foot.base_url', 'http://osrm-foot.test');
        Sanctum::actingAs(User::factory()->create());

        $stop1 = Stop::create(['name' => 'Fallback Origin', 'latitude' => 27.7000, 'longitude' => 85.3000]);
        $stop2 = Stop::create(['name' => 'Fallback Destination', 'latitude' => 27.7100, 'longitude' => 85.3100]);
        $route = Route::create(['name' => 'Fallback Route', 'direction' => 'inbound']);
        $route->stops()->createMany([
            ['stop_id' => $stop1->id, 'stop_name' => $stop1->name, 'latitude' => $stop1->latitude, 'longitude' => $stop1->longitude, 'order' => 1],
            ['stop_id' => $stop2->id, 'stop_name' => $stop2->name, 'latitude' => $stop2->latitude, 'longitude' => $stop2->longitude, 'order' => 2],
        ]);
        $this->artisan('transit:refresh-route-cache');

        Http::fake(fn () => Http::response('service unavailable', 503));

        $response = $this->getJson('/api/misc/route-finder?'.http_build_query([
            'from_latitude' => 27.7005,
            'from_longitude' => 85.3005,
            'to_stop_id' => $stop2->id,
        ]));

        $response->assertStatus(200)
            ->assertJsonPath('content.0.access.stop.name', 'Fallback Origin')
            ->assertJsonPath('content.0.access.distance_source', 'straight_line');
        $this->assertGreaterThan(0, $response->json('content.0.access.distance_km'));
    }

    public function test_stop_based_route_finder_does_not_add_walking_legs(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $stop1 = Stop::create(['name' => 'Stop Only A', 'latitude' => 27.7000, 'longitude' => 85.3000]);
        $stop2 = Stop::create(['name' => 'Stop Only B', 'latitude' => 27.7100, 'longitude' => 85.3100]);
        $route = Route::create(['name' => 'Stop Only Route', 'direction' => 'inbound']);
        $route->stops()->createMany([
            ['stop_id' => $stop1->id, 'stop_name' => $stop1->name, 'latitude' => $stop1->latitude, 'longitude' => $stop1->longitude, 'order' => 1],
            ['stop_id' => $stop2->id, 'stop_name' => $stop2->name, 'latitude' => $stop2->latitude, 'longitude' => $stop2->longitude, 'order' => 2],
        ]);
        $this->artisan('transit:refresh-route-cache');

        $this->getJson("/api/misc/route-finder?from_stop_id={$stop1->id}&to_stop_id={$stop2->id}")
            ->assertStatus(200)
            ->assertJsonPath('content.0.access', null)
            ->assertJsonPath('content.0.egress', null)
            ->assertJsonPath('content.0.total_walking_distance_km', 0);
    }

    public function test_stops_cache_can_be_downloaded_for_local_app_storage(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Stop::create(['name' => 'Stop Cache Only', 'latitude' => 27.7, 'longitude' => 85.3]);
        $this->artisan('transit:refresh-route-cache');

        $meta = $this->getJson('/api/misc/stops-cache/meta');
        $meta->assertStatus(200)
            ->assertJsonStructure(['content' => ['version', 'generated_at', 'size_bytes', 'checksum']]);

        $download = $this->get('/api/misc/stops-cache');
        $download->assertStatus(200)
            ->assertHeader('X-Stops-Cache-Checksum', $meta->json('content.checksum'));
        $this->assertStringContainsString('hitee-stops-cache.json', (string) $download->headers->get('content-disposition'));
    }

    public function test_place_suggestions_are_opt_in_and_come_after_stops(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Stop::create(['name' => 'Ratna Park Stop', 'latitude' => 27.7, 'longitude' => 85.3]);
        $this->artisan('transit:refresh-route-cache');

        Http::fake([
            '*' => Http::response([[
                'osm_type' => 'node',
                'osm_id' => 123,
                'name' => 'Ratna Park',
                'display_name' => 'Ratna Park, Kathmandu',
                'lat' => '27.7062',
                'lon' => '85.3146',
                'category' => 'leisure',
                'type' => 'park',
            ]], 200),
        ]);
        config()->set('services.nominatim.base_url', 'http://nominatim.test');

        // Default: no places, stops keep exact backward-compatible shape.
        $plain = $this->getJson('/api/misc/stops?search=ratna');
        $plain->assertStatus(200);
        $this->assertSame(['stop'], array_column($plain->json('content'), 'type'));

        // Opt-in: stop first, place after with coordinates and null id.
        $merged = $this->getJson('/api/misc/stops?search=ratna&include_places=1');
        $merged->assertStatus(200);
        $content = $merged->json('content');
        $this->assertSame('stop', $content[0]['type']);
        $place = collect($content)->firstWhere('type', 'place');
        $this->assertNotNull($place);
        $this->assertNull($place['id']);
        $this->assertSame('Ratna Park', $place['name']);
        $this->assertEqualsWithDelta(27.7062, $place['latitude'], 0.0001);
    }

    public function test_place_suggestions_degrade_gracefully_when_geocoder_is_down(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Stop::create(['name' => 'Fallback Stop', 'latitude' => 27.7, 'longitude' => 85.3]);
        $this->artisan('transit:refresh-route-cache');

        Http::fake(fn () => Http::response('down', 500));
        config()->set('services.nominatim.base_url', 'http://nominatim.test');

        $response = $this->getJson('/api/misc/stops?search=fallback&include_places=1');
        $response->assertStatus(200);
        $this->assertSame(['stop'], array_column($response->json('content'), 'type'));
    }
}
