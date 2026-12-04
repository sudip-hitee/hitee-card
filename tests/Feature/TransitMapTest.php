<?php

namespace Tests\Feature;

use App\Models\Bus;
use App\Models\ExternalTransitRoute;
use App\Models\ExternalTransitStop;
use App\Models\Route;
use App\Models\Stop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TransitMapTest extends TestCase
{
    use RefreshDatabase;

    private function actAsUser(): void
    {
        $this->actingAs(User::factory()->create());
    }

    public function test_map_page_loads(): void
    {
        $this->actAsUser();
        $this->get('/transit-map')->assertStatus(200);
    }

    public function test_data_endpoint_combines_own_and_community_network(): void
    {
        $this->actAsUser();
        Stop::create(['name' => 'Own Stop', 'latitude' => 27.7, 'longitude' => 85.3]);
        ExternalTransitStop::create(['source' => 'gaadiguide', 'external_id' => 'x1', 'name' => 'Community Stop', 'latitude' => 27.71, 'longitude' => 85.31]);
        $route = Route::create(['name' => 'Own Route', 'direction' => 'inbound']);
        ExternalTransitRoute::create(['source' => 'gaadiguide', 'external_id' => 'r1', 'name' => 'Community Route', 'color' => '6060FF', 'stops' => []]);

        $payload = $this->getJson('/transit-map/data')->assertStatus(200)->json();

        $this->assertCount(2, $payload['stops']);
        $this->assertCount(2, $payload['routes']);
        $this->assertSame('hitee', collect($payload['stops'])->firstWhere('name', 'Own Stop')['source']);
        $this->assertSame('community', collect($payload['routes'])->firstWhere('name', 'Community Route')['source']);
    }

    public function test_external_route_detail_returns_stored_directions(): void
    {
        $this->actAsUser();
        $route = ExternalTransitRoute::create([
            'source' => 'gaadiguide', 'external_id' => 'r1', 'name' => 'Community Route', 'color' => 'AABBCC',
            'directions' => [['direction_code' => 0, 'geometry' => [[85.3, 27.7], [85.31, 27.71]], 'geometry_source' => 'road_network']],
            'stops' => [['name' => 'A', 'latitude' => 27.7, 'longitude' => 85.3, 'order' => 0, 'preview_direction' => [0]]],
        ]);

        $payload = $this->getJson("/transit-map/route/ext/{$route->id}")->assertStatus(200)->json();
        $this->assertSame('AABBCC', $payload['color']);
        $this->assertSame('road_network', $payload['directions'][0]['geometry_source']);
    }

    public function test_own_route_detail_snaps_geometry_to_road_network(): void
    {
        config()->set('services.osrm.base_url', 'http://osrm.test');
        Http::fake(['*/route/v1/driving/*' => Http::response(['code' => 'Ok', 'routes' => [['geometry' => ['coordinates' => [[85.3, 27.7], [85.305, 27.705], [85.31, 27.71]]]]]])]);
        $this->actAsUser();

        $stop1 = Stop::create(['name' => 'S1', 'latitude' => 27.7, 'longitude' => 85.3]);
        $stop2 = Stop::create(['name' => 'S2', 'latitude' => 27.71, 'longitude' => 85.31]);
        $route = Route::create(['name' => 'Own Route', 'direction' => 'inbound']);
        $route->stops()->createMany([
            ['stop_id' => $stop1->id, 'stop_name' => 'S1', 'latitude' => 27.7, 'longitude' => 85.3, 'order' => 1],
            ['stop_id' => $stop2->id, 'stop_name' => 'S2', 'latitude' => 27.71, 'longitude' => 85.31, 'order' => 2],
        ]);

        $payload = $this->getJson("/transit-map/route/own/{$route->id}")->assertStatus(200)->json();
        $this->assertSame('road_network', $payload['directions'][0]['geometry_source']);
        $this->assertCount(3, $payload['directions'][0]['geometry']);
        $this->assertCount(2, $payload['stops']);
    }

    public function test_buses_endpoint_only_exposes_fleet_backed_buses(): void
    {
        $this->actAsUser();
        Bus::create(['name' => 'Real Bus', 'bus_number' => 'B1', 'latitude' => 27.7, 'longitude' => 85.3, 'fleet_vehicle_id' => 44, 'total_capacity' => 20, 'hwid' => 'HW1']);
        Bus::create(['name' => 'Demo Bus', 'bus_number' => 'B2', 'latitude' => 27.71, 'longitude' => 85.31, 'total_capacity' => 20, 'hwid' => 'HW2']);

        $payload = $this->getJson('/transit-map/buses')->assertStatus(200)->json();
        $this->assertCount(1, $payload['buses']);
        $this->assertSame('Real Bus', $payload['buses'][0]['name']);
    }
}
