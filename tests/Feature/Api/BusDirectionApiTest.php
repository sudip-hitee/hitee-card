<?php

namespace Tests\Feature\Api;

use App\Models\Bus;
use App\Models\Route;
use App\Models\Stop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusDirectionApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Bus, 1: Route, 2: Route}
     */
    protected function createShuttleBus(): array
    {
        $west = Stop::create(['name' => 'Westend', 'latitude' => 27.7000, 'longitude' => 85.3000]);
        $mid = Stop::create(['name' => 'Midtown', 'latitude' => 27.7100, 'longitude' => 85.3100]);
        $north = Stop::create(['name' => 'Northend', 'latitude' => 27.7200, 'longitude' => 85.3200]);

        $going = Route::create(['name' => 'Westend - Northend (Going)', 'direction' => 'inbound']);
        $going->stops()->createMany([
            ['stop_id' => $west->id, 'stop_name' => $west->name, 'latitude' => $west->latitude, 'longitude' => $west->longitude, 'order' => 1],
            ['stop_id' => $mid->id, 'stop_name' => $mid->name, 'latitude' => $mid->latitude, 'longitude' => $mid->longitude, 'order' => 2],
            ['stop_id' => $north->id, 'stop_name' => $north->name, 'latitude' => $north->latitude, 'longitude' => $north->longitude, 'order' => 3],
        ]);

        $return = Route::create(['name' => 'Westend - Northend (Return)', 'direction' => 'outbound']);
        $return->stops()->createMany([
            ['stop_id' => $north->id, 'stop_name' => $north->name, 'latitude' => $north->latitude, 'longitude' => $north->longitude, 'order' => 1],
            ['stop_id' => $mid->id, 'stop_name' => $mid->name, 'latitude' => $mid->latitude, 'longitude' => $mid->longitude, 'order' => 2],
            ['stop_id' => $west->id, 'stop_name' => $west->name, 'latitude' => $west->latitude, 'longitude' => $west->longitude, 'order' => 3],
        ]);

        $bus = Bus::create([
            'name' => 'KTM-SHUTTLE',
            'bus_number' => 'BA 1 PA 9999',
            'total_capacity' => 30,
            'hwid' => 'BUS-HWID-SHUTTLE',
            'status' => 'active',
            'fleet_vehicle_id' => 2002,
            'route_id' => $going->id,
        ]);

        return [$bus, $going, $return];
    }

    public function test_pair_resolution_follows_going_return_name_convention(): void
    {
        [, $going, $return] = $this->createShuttleBus();

        $this->assertSame($return->id, $going->resolvedPair()?->id);
        $this->assertSame($going->id, $return->resolvedPair()?->id);
    }

    public function test_explicit_pair_route_id_wins_over_convention(): void
    {
        [, $going, $return] = $this->createShuttleBus();
        $other = Route::create(['name' => 'Unrelated', 'direction' => 'outbound']);
        $going->update(['pair_route_id' => $other->id]);

        $this->assertSame($other->id, $going->fresh()->resolvedPair()?->id);
        $this->assertSame($going->id, $return->resolvedPair()?->id);
    }

    public function test_circular_routes_have_no_pair(): void
    {
        $circular = Route::create(['name' => 'Ring Road (Circular)', 'direction' => 'circular']);

        $this->assertNull($circular->resolvedPair());
    }

    public function test_bus_details_fall_back_to_assigned_route_when_direction_unknown(): void
    {
        [$bus, $going] = $this->createShuttleBus();

        $response = $this->getJson('/api/buses/'.$bus->id.'?include_path=0');

        $response->assertStatus(200)
            ->assertJsonPath('content.current_direction', null)
            ->assertJsonPath('content.heading_to', null)
            ->assertJsonPath('content.active_route.id', $going->id);
    }

    public function test_bus_details_present_pair_route_when_running_opposite_direction(): void
    {
        [$bus, $going, $return] = $this->createShuttleBus();
        $bus->forceFill(['current_direction' => 'outbound'])->save();

        $response = $this->getJson('/api/buses/'.$bus->id.'?include_path=0');

        $response->assertStatus(200)
            ->assertJsonPath('content.current_direction', 'outbound')
            ->assertJsonPath('content.route.id', $going->id)
            ->assertJsonPath('content.active_route.id', $return->id)
            ->assertJsonPath('content.active_route.direction', 'outbound')
            ->assertJsonPath('content.heading_to', 'Westend');
    }

    public function test_bus_details_keep_assigned_route_when_direction_matches(): void
    {
        [$bus, $going] = $this->createShuttleBus();
        $bus->forceFill(['current_direction' => 'inbound'])->save();

        $response = $this->getJson('/api/buses/'.$bus->id.'?include_path=0');

        $response->assertStatus(200)
            ->assertJsonPath('content.current_direction', 'inbound')
            ->assertJsonPath('content.active_route.id', $going->id)
            ->assertJsonPath('content.heading_to', 'Northend');
    }

    public function test_bus_listing_exposes_direction_and_pair_fields(): void
    {
        [$bus, $going, $return] = $this->createShuttleBus();
        $bus->forceFill(['current_direction' => 'outbound'])->save();

        $response = $this->getJson('/api/buses?perPage=100');

        $response->assertStatus(200);
        $row = collect($response->json('content'))->firstWhere('id', $bus->id);
        $this->assertSame('outbound', $row['current_direction']);
        $this->assertSame($return->id, $row['pair_route_id']);
    }
}
