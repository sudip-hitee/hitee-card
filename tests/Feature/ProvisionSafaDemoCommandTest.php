<?php

namespace Tests\Feature;

use App\Models\Bus;
use App\Models\Route;
use App\Models\RouteStop;
use App\Models\Stop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProvisionSafaDemoCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_provisions_safa_route_stops_and_fleet_linked_vehicle_idempotently(): void
    {
        $this->artisan('fleet:provision-safa-demo', ['fleet_vehicle_id' => 44])->assertSuccessful();
        $this->artisan('fleet:provision-safa-demo', ['fleet_vehicle_id' => 44])->assertSuccessful();

        $route = Route::where('name', 'Safa 01 Demo Loop')->first();
        $bus = Bus::where('bus_number', 'ST-TEST-SAFA-01')->first();

        $this->assertNotNull($route);
        $this->assertNotNull($bus);
        $this->assertSame(44, $bus->fleet_vehicle_id);
        $this->assertSame($route->id, $bus->route_id);
        $this->assertSame('FLEET-VEHICLE-44', $bus->hwid);
        $this->assertSame(1, Bus::count());
        $this->assertSame(3, Stop::count());
        $this->assertSame(3, RouteStop::where('route_id', $route->id)->count());
    }
}
