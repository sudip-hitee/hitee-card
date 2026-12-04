<?php

namespace Tests\Feature;

use App\Models\Route;
use App\Models\Stop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RouteFinderPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_route_finder_uses_cached_results_and_clear_fares(): void
    {
        $user = User::factory()->create();
        $stop1 = Stop::create(['name' => 'Stop A', 'latitude' => 27.7000, 'longitude' => 85.3000]);
        $stop2 = Stop::create(['name' => 'Stop B', 'latitude' => 27.7100, 'longitude' => 85.3100]);
        $route = Route::create(['name' => 'Fare Route', 'direction' => 'inbound']);
        $route->stops()->createMany([
            ['stop_id' => $stop1->id, 'stop_name' => $stop1->name, 'latitude' => $stop1->latitude, 'longitude' => $stop1->longitude, 'order' => 1],
            ['stop_id' => $stop2->id, 'stop_name' => $stop2->name, 'latitude' => $stop2->latitude, 'longitude' => $stop2->longitude, 'order' => 2],
        ]);
        $routeStop = $route->stops()->orderBy('order')->get();
        $fare = $route->fares()->create(['name' => 'Approved fare', 'status' => 'approved', 'effective_from' => now()->subDay()]);
        $fare->matrices()->create(['from_stop_id' => $routeStop[0]->id, 'to_stop_id' => $routeStop[1]->id, 'amount' => 25.5]);
        $this->artisan('transit:refresh-route-cache');

        $response = $this->actingAs($user)->get(route('route-finder.index', ['from' => $stop1->id, 'to' => $stop2->id]));

        $response->assertOk()
            ->assertSee('Fare Route')
            ->assertSee('25.5 pts')
            ->assertSee('Rs. 25.50');
    }
}
