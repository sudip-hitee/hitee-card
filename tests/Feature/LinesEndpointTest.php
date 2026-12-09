<?php

namespace Tests\Feature;

use App\Models\Bus;
use App\Models\BusLocation;
use App\Models\Route;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LinesEndpointTest extends TestCase
{
    use RefreshDatabase;

    private function routeWithBus(array $busAttributes = [], ?array $positionedAt = null): Route
    {
        $route = Route::create(['name' => 'Ratnapark – Dhulikhel', 'direction' => 'circular']);
        $route->stops()->create([
            'stop_name' => 'Ratnapark', 'latitude' => 27.7063, 'longitude' => 85.3156, 'order' => 1,
        ]);
        $route->stops()->create([
            'stop_name' => 'Baneshwor', 'latitude' => 27.6935, 'longitude' => 85.3428, 'order' => 2,
        ]);
        $route->stops()->create([
            'stop_name' => 'Dhulikhel', 'latitude' => 27.6252, 'longitude' => 85.5562, 'order' => 3,
        ]);
        $bus = Bus::create(array_merge([
            'name' => 'Safa 01',
            'bus_number' => 'ST-TEST-01',
            'total_capacity' => 0,
            'hwid' => 'FLEET-VEHICLE-44',
            'status' => 'active',
            'fleet_vehicle_id' => 44,
            'route_id' => $route->id,
        ], $busAttributes));

        if ($positionedAt !== null) {
            BusLocation::create([
                'bus_id' => $bus->id,
                'fleet_position_id' => 1001,
                'latitude' => 27.6955028,
                'longitude' => 85.3407089,
                'recorded_at' => $positionedAt['recorded_at'],
            ]);
        }

        return $route;
    }

    public function test_lines_include_routes_with_trackable_buses(): void
    {
        $this->routeWithBus([], ['recorded_at' => now()->subMinutes(5)]);

        $response = $this->getJson('/api/lines');

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonCount(1, 'content')
            ->assertJsonPath('content.0.name', 'Ratnapark – Dhulikhel')
            ->assertJsonPath('content.0.vehicle_count', 1)
            ->assertJsonPath('content.0.live_vehicle_count', 1)
            ->assertJsonPath('content.0.origin.name', 'Ratnapark')
            ->assertJsonPath('content.0.destination.name', 'Dhulikhel')
            ->assertJsonPath('content.0.origin.latitude', 27.7063);
    }

    public function test_stale_positions_are_not_counted_as_live(): void
    {
        $this->routeWithBus([], ['recorded_at' => now()->subMinutes(45)]);

        $response = $this->getJson('/api/lines');

        $response->assertOk()
            ->assertJsonPath('content.0.vehicle_count', 1)
            ->assertJsonPath('content.0.live_vehicle_count', 0);
    }

    public function test_routes_without_fleet_backed_buses_are_excluded(): void
    {
        // Bus exists but has no fleet vehicle link.
        $this->routeWithBus(['fleet_vehicle_id' => null]);

        // Plain route with no buses at all.
        Route::create(['name' => 'Empty Line', 'direction' => 'circular']);

        $response = $this->getJson('/api/lines');

        $response->assertOk()->assertJsonCount(0, 'content');
    }

    public function test_inactive_buses_do_not_make_a_line_available(): void
    {
        $this->routeWithBus(['status' => 'inactive']);

        $response = $this->getJson('/api/lines');

        $response->assertOk()->assertJsonCount(0, 'content');
    }

    public function test_all_scope_includes_lines_without_trackable_buses(): void
    {
        $this->routeWithBus([], ['recorded_at' => now()->subMinutes(5)]);

        $empty = \App\Models\Route::create(['name' => 'Planned Only Line', 'direction' => 'inbound']);
        $empty->stops()->create(['stop_name' => 'Alpha', 'latitude' => 27.7, 'longitude' => 85.3, 'order' => 1]);
        $empty->stops()->create(['stop_name' => 'Beta', 'latitude' => 27.71, 'longitude' => 85.31, 'order' => 2]);

        $this->getJson('/api/lines')->assertJsonCount(1, 'content');

        $response = $this->getJson('/api/lines?all=1');

        $response->assertOk()
            ->assertJsonCount(2, 'content')
            ->assertJsonPath('content.0.vehicle_count', 0);
    }
}
