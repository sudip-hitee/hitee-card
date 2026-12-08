<?php

namespace Tests\Feature;

use App\Models\Bus;
use App\Models\Route;
use App\Models\Stop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoutesMatchEndpointTest extends TestCase
{
    use RefreshDatabase;

    private function linkedRoute(array $stopNames, string $direction = 'inbound'): array
    {
        $route = Route::create(['name' => 'Test Route', 'direction' => $direction]);
        $stops = [];
        foreach ($stopNames as $index => $name) {
            $stop = Stop::create([
                'name' => $name,
                'latitude' => 27.70 + ($index * 0.01),
                'longitude' => 85.31 + ($index * 0.01),
            ]);
            $route->stops()->create([
                'stop_id' => $stop->id,
                'stop_name' => $name,
                'latitude' => $stop->latitude,
                'longitude' => $stop->longitude,
                'order' => $index + 1,
            ]);
            $stops[$name] = $stop;
        }
        Bus::create([
            'name' => 'Safa 01',
            'bus_number' => 'ST-TEST-01',
            'total_capacity' => 30,
            'hwid' => 'FLEET-VEHICLE-44',
            'status' => 'active',
            'fleet_vehicle_id' => 44,
            'route_id' => $route->id,
        ]);

        return [$route, $stops];
    }

    public function test_matches_route_serving_both_stops_in_order(): void
    {
        [, $stops] = $this->linkedRoute(['Ratnapark', 'Baneshwor', 'Dhulikhel']);

        $response = $this->getJson('/api/routes/match?from_stop_id='.$stops['Ratnapark']->id.'&to_stop_id='.$stops['Dhulikhel']->id);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonCount(1, 'content')
            ->assertJsonPath('content.0.name', 'Test Route');
    }

    public function test_reverse_order_does_not_match_one_way_routes(): void
    {
        [, $stops] = $this->linkedRoute(['Ratnapark', 'Baneshwor', 'Dhulikhel']);

        $response = $this->getJson('/api/routes/match?from_stop_id='.$stops['Dhulikhel']->id.'&to_stop_id='.$stops['Ratnapark']->id);

        $response->assertOk()->assertJsonCount(0, 'content');
    }

    public function test_routes_without_trackable_buses_do_not_match(): void
    {
        $route = Route::create(['name' => 'Ghost Route', 'direction' => 'inbound']);
        $from = Stop::create(['name' => 'Alpha', 'latitude' => 27.7, 'longitude' => 85.3]);
        $to = Stop::create(['name' => 'Beta', 'latitude' => 27.71, 'longitude' => 85.32]);
        $route->stops()->create(['stop_id' => $from->id, 'stop_name' => 'Alpha', 'latitude' => 27.7, 'longitude' => 85.3, 'order' => 1]);
        $route->stops()->create(['stop_id' => $to->id, 'stop_name' => 'Beta', 'latitude' => 27.71, 'longitude' => 85.32, 'order' => 2]);
        // No bus at all on this route.

        $response = $this->getJson('/api/routes/match?from_stop_id='.$from->id.'&to_stop_id='.$to->id);

        $response->assertOk()->assertJsonCount(0, 'content');
    }

    public function test_coordinates_resolve_to_nearest_stop(): void
    {
        [, $stops] = $this->linkedRoute(['Ratnapark', 'Baneshwor', 'Dhulikhel']);

        $response = $this->getJson('/api/routes/match?from_latitude='.$stops['Ratnapark']->latitude.'&from_longitude='.$stops['Ratnapark']->longitude.'&to_latitude='.$stops['Dhulikhel']->latitude.'&to_longitude='.$stops['Dhulikhel']->longitude);

        $response->assertOk()
            ->assertJsonCount(1, 'content')
            ->assertJsonPath('content.0.name', 'Test Route');
    }

    public function test_validation_requires_a_from_and_to(): void
    {
        $response = $this->getJson('/api/routes/match');

        $response->assertStatus(422);
    }

    public function test_circular_route_matches_stops_visited_twice(): void
    {
        $route = Route::create(['name' => 'Loop', 'direction' => 'circular']);
        $a = Stop::create(['name' => 'Loop A', 'latitude' => 27.7, 'longitude' => 85.3]);
        $b = Stop::create(['name' => 'Loop B', 'latitude' => 27.71, 'longitude' => 85.31]);
        // A appears at both ends of the loop — matching must see past the
        // duplicate instead of collapsing to the last occurrence.
        $route->stops()->create(['stop_id' => $a->id, 'stop_name' => 'Loop A', 'latitude' => 27.7, 'longitude' => 85.3, 'order' => 1]);
        $route->stops()->create(['stop_id' => $b->id, 'stop_name' => 'Loop B', 'latitude' => 27.71, 'longitude' => 85.31, 'order' => 2]);
        $route->stops()->create(['stop_id' => $a->id, 'stop_name' => 'Loop A', 'latitude' => 27.7, 'longitude' => 85.3, 'order' => 3]);
        Bus::create([
            'name' => 'Loop Bus', 'bus_number' => 'ST-LOOP', 'total_capacity' => 30,
            'hwid' => 'FLEET-VEHICLE-55', 'status' => 'active', 'fleet_vehicle_id' => 55,
            'route_id' => $route->id,
        ]);

        $response = $this->getJson('/api/routes/match?from_stop_id='.$a->id.'&to_stop_id='.$b->id);

        $response->assertOk()->assertJsonCount(1, 'content');
    }
}
