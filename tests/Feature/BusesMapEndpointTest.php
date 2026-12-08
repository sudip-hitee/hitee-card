<?php

namespace Tests\Feature;

use App\Models\Bus;
use App\Models\BusLocation;
use App\Models\Route;
use App\Models\Stop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusesMapEndpointTest extends TestCase
{
    use RefreshDatabase;

    private function gpsBus(array $busAttributes = [], bool $withPosition = true): Bus
    {
        $route = Route::create(['name' => 'Ratnapark – Dhulikhel', 'direction' => 'inbound']);
        $bus = Bus::create(array_merge([
            'name' => 'Safa 01',
            'bus_number' => 'ST-TEST-01',
            'total_capacity' => 30,
            'hwid' => 'FLEET-VEHICLE-44',
            'status' => 'active',
            'fleet_vehicle_id' => 44,
            'route_id' => $route->id,
            'latitude' => 27.6955028,
            'longitude' => 85.3407089,
        ], $busAttributes));

        if ($withPosition) {
            BusLocation::create([
                'bus_id' => $bus->id,
                'fleet_position_id' => 1000 + $bus->id,
                'latitude' => 27.6955028,
                'longitude' => 85.3407089,
                'speed' => 24.5,
                'heading' => 90,
                'recorded_at' => now()->subMinutes(2),
            ]);
        }

        return $bus;
    }

    public function test_map_feed_lists_active_fleet_backed_buses_with_positions(): void
    {
        $this->gpsBus();

        $response = $this->getJson('/api/buses/map');

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonCount(1, 'content')
            ->assertJsonPath('content.0.name', 'Safa 01')
            ->assertJsonPath('content.0.bus_number', 'ST-TEST-01')
            ->assertJsonPath('content.0.route.name', 'Ratnapark – Dhulikhel')
            ->assertJsonPath('content.0.current_position.speed', 24.5)
            ->assertJsonStructure([
                'content' => [[
                    'id', 'name', 'bus_number', 'latitude', 'longitude',
                    'total_capacity', 'current_occupancy',
                    'current_position' => ['latitude', 'longitude', 'heading', 'speed', 'recorded_at'],
                    'route' => ['id', 'name', 'direction'],
                ]],
            ]);
    }

    public function test_map_feed_excludes_non_fleet_backed_and_inactive_buses(): void
    {
        $this->gpsBus();
        $this->gpsBus(['fleet_vehicle_id' => null, 'hwid' => 'X1', 'bus_number' => 'ST-NO-FLEET']);
        $this->gpsBus(['status' => 'inactive', 'hwid' => 'X2', 'fleet_vehicle_id' => 45, 'bus_number' => 'ST-INACTIVE']);

        $response = $this->getJson('/api/buses/map');

        $response->assertOk()->assertJsonCount(1, 'content');
    }

    public function test_map_feed_excludes_buses_without_coordinates(): void
    {
        $this->gpsBus(['latitude' => null, 'longitude' => null]);

        $response = $this->getJson('/api/buses/map');

        $response->assertOk()->assertJsonCount(0, 'content');
    }

    public function test_map_feed_tolerates_buses_without_position_history(): void
    {
        $this->gpsBus([], withPosition: false);

        $response = $this->getJson('/api/buses/map');

        $response->assertOk()
            ->assertJsonCount(1, 'content')
            ->assertJsonPath('content.0.current_position', null);
    }
}
