<?php

namespace Tests\Feature;

use App\Models\Bus;
use App\Models\BusLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SyncFleetLocationsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_reconcile_fetches_mapped_vehicle_positions_from_fleet_api(): void
    {
        config([
            'services.fleet.base_url' => 'https://fleet.test',
            'services.fleet.api_token' => 'integration-token',
        ]);
        $bus = Bus::create([
            'name' => 'Safa 01',
            'bus_number' => 'ST-TEST-SAFA-01',
            'total_capacity' => 0,
            'hwid' => 'FLEET-VEHICLE-44',
            'status' => 'active',
            'fleet_vehicle_id' => 44,
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'fleet.test/api/integrations/v1/vehicles/live*' => Http::response([
                'status' => true,
                'message' => 'OK',
                'content' => [
                    'generated_at' => now()->toIso8601String(),
                    'vehicles' => [[
                        'id' => 44,
                        'name' => 'Safa 01',
                        'position' => [
                            'id' => 1001,
                            'lat' => 27.6955028,
                            'lng' => 85.3407089,
                            'speed_kph' => 18,
                            'course' => 132,
                            'valid' => true,
                            'recorded_at' => '2026-12-04T01:00:00+05:45',
                        ],
                    ]],
                ],
            ]),
        ]);

        $this->artisan('fleet:sync-locations')->assertSuccessful();

        $this->assertDatabaseHas('bus_locations', ['bus_id' => $bus->id, 'fleet_position_id' => 1001]);
        $this->assertSame(27.6955028, $bus->fresh()->latitude);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer integration-token'));
    }

    public function test_reconcile_fails_clearly_when_fleet_api_is_not_configured(): void
    {
        config(['services.fleet.base_url' => null, 'services.fleet.api_token' => null]);
        Bus::create([
            'name' => 'Safa 01',
            'bus_number' => 'ST-TEST-SAFA-01',
            'total_capacity' => 0,
            'hwid' => 'FLEET-VEHICLE-44',
            'status' => 'active',
            'fleet_vehicle_id' => 44,
        ]);

        $this->artisan('fleet:sync-locations')->assertFailed();

        $this->assertSame(0, BusLocation::count());
    }
}
