<?php

namespace Tests\Feature;

use App\Models\Bus;
use App\Models\BusLocation;
use App\Models\Route;
use App\Models\Stop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UpdateBusLocationsCommandTest extends TestCase
{
    use RefreshDatabase;

    private function createBusOnTwoStopRoute(): array
    {
        $stopA = Stop::create(['name' => 'Stop A', 'latitude' => 27.7000, 'longitude' => 85.3000]);
        $stopB = Stop::create(['name' => 'Stop B', 'latitude' => 27.7100, 'longitude' => 85.3100]);

        $route = Route::create(['name' => 'Route 1', 'direction' => 'inbound']);
        $route->stops()->createMany([
            ['stop_id' => $stopA->id, 'stop_name' => $stopA->name, 'latitude' => $stopA->latitude, 'longitude' => $stopA->longitude, 'order' => 1],
            ['stop_id' => $stopB->id, 'stop_name' => $stopB->name, 'latitude' => $stopB->latitude, 'longitude' => $stopB->longitude, 'order' => 2],
        ]);

        $bus = Bus::create([
            'name' => 'KTM-01',
            'bus_number' => 'BA 1 PA 1234',
            'total_capacity' => 40,
            'hwid' => 'BUS-HWID-01',
            'status' => 'active',
            'route_id' => $route->id,
        ]);

        BusLocation::create([
            'bus_id' => $bus->id,
            'latitude' => 27.7000,
            'longitude' => 85.3000,
            'recorded_at' => now(),
        ]);

        return [$bus, $stopA, $stopB];
    }

    private function fakeBentRoadRoute(): void
    {
        config(['services.osrm.base_url' => 'https://osrm.test']);
        config(['services.osrm.path_cache_ttl' => 0]);

        Http::preventStrayRequests();
        Http::fake([
            'osrm.test/*' => Http::response([
                'code' => 'Ok',
                'routes' => [[
                    'distance' => 2100,
                    'duration' => 300,
                    'geometry' => [
                        'type' => 'LineString',
                        'coordinates' => [
                            [85.3000, 27.7000],
                            [85.3100, 27.7000],
                            [85.3100, 27.7100],
                        ],
                    ],
                    'legs' => [
                        ['distance' => 2100, 'duration' => 300],
                    ],
                ]],
            ]),
        ]);
    }

    public function test_simulated_bus_movement_follows_the_road_geometry_instead_of_the_straight_chord(): void
    {
        $this->fakeBentRoadRoute();
        [$bus] = $this->createBusOnTwoStopRoute();

        $this->artisan('bus:update-locations', ['--bus_id' => $bus->id])->assertSuccessful();

        $location = $bus->locations()->latest('id')->first();

        $this->assertNotNull($location);
        $this->assertEqualsWithDelta(27.7000, (float) $location->latitude, 0.000001);
        $this->assertGreaterThan(85.3000, (float) $location->longitude);
        $this->assertLessThan(85.3100, (float) $location->longitude);
        $this->assertNotNull($location->heading);
        $this->assertEqualsWithDelta(90, (float) $location->heading, 1);
    }

    public function test_simulated_bus_movement_still_updates_when_routing_is_unavailable(): void
    {
        [$bus] = $this->createBusOnTwoStopRoute();

        $this->artisan('bus:update-locations', ['--bus_id' => $bus->id])->assertSuccessful();

        $location = $bus->locations()->latest('id')->first();

        $this->assertNotNull($location);
        $this->assertGreaterThan(27.7000, (float) $location->latitude);
        $this->assertLessThan(27.7100, (float) $location->latitude);
        $this->assertGreaterThan(85.3000, (float) $location->longitude);
        $this->assertLessThan(85.3100, (float) $location->longitude);
    }

    public function test_simulation_skips_fleet_tracked_buses(): void
    {
        [$bus] = $this->createBusOnTwoStopRoute();
        $bus->forceFill(['fleet_vehicle_id' => 44])->save();
        $initialCount = $bus->locations()->count();

        $this->artisan('bus:update-locations')->assertSuccessful();

        $this->assertSame($initialCount, $bus->locations()->count());
    }
}
