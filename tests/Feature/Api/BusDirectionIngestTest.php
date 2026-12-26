<?php

namespace Tests\Feature\Api;

use App\Models\Bus;
use App\Models\Route;
use App\Services\Fleet\FleetLocationSync;
use Carbon\Carbon;

class BusDirectionIngestTest extends BusDirectionApiTest
{
    public function test_positions_streaming_through_ingest_persist_detected_direction(): void
    {
        config(['services.osrm.base_url' => null]); // deterministic straight-line geometry
        [$bus] = $this->createShuttleBus();
        $sync = app(FleetLocationSync::class);

        // 40 fixes at 15s cadence, driving along the exact stop line
        // (Westend 27.7/85.3 -> Northend 27.72/85.32, a 1:1 diagonal) at ~5 m/s
        $base = Carbon::now()->subMinutes(10);
        for ($i = 0; $i < 40; $i++) {
            $lat = 27.7005 + ($i + 1) * 75.0 / 110540.0 * 0.9;
            $result = $sync->ingestVehicle([
                'id' => 2002,
                'name' => 'KTM-SHUTTLE',
                'position' => [
                    'id' => 5000 + $i,
                    'lat' => $lat,
                    'lng' => 85.3000 + ($lat - 27.7000),
                    'speed_kph' => 18,
                    'course' => 20,
                    'valid' => true,
                    'recorded_at' => $base->copy()->addSeconds($i * 15)->toIso8601String(),
                ],
            ]);
            $this->assertSame('stored', $result['outcome']);
        }

        $this->assertSame('inbound', $bus->fresh()->current_direction);
    }

    public function test_unpaired_routes_never_gain_direction(): void
    {
        $sync = app(FleetLocationSync::class);
        $circular = Route::create(['name' => 'Ring (Circular)', 'direction' => 'circular']);
        $bus = Bus::create([
            'name' => 'RING-1',
            'bus_number' => 'BA 1 PA 1111',
            'total_capacity' => 30,
            'hwid' => 'BUS-HWID-RING',
            'status' => 'active',
            'fleet_vehicle_id' => 3003,
            'route_id' => $circular->id,
        ]);

        $result = $sync->ingestVehicle([
            'id' => 3003,
            'name' => 'RING-1',
            'position' => [
                'id' => 9001,
                'lat' => 27.7,
                'lng' => 85.3,
                'speed_kph' => 18,
                'course' => 20,
                'valid' => true,
                'recorded_at' => Carbon::now()->toIso8601String(),
            ],
        ]);

        $this->assertSame('stored', $result['outcome']);
        $this->assertNull($bus->fresh()->current_direction);
    }
}
