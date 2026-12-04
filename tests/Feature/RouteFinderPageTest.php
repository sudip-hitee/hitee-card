<?php

namespace Tests\Feature;

use App\Models\Route;
use App\Models\Stop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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
            ->assertDontSee('Rs. 25.50');
    }

    public function test_web_route_finder_accepts_current_location_coordinates(): void
    {
        $user = User::factory()->create();
        $stop1 = Stop::create(['name' => 'Origin Stop', 'latitude' => 27.7000, 'longitude' => 85.3000]);
        $stop2 = Stop::create(['name' => 'Destination Stop', 'latitude' => 27.7100, 'longitude' => 85.3100]);
        $route = Route::create(['name' => 'Coordinate Route', 'direction' => 'inbound']);
        $route->stops()->createMany([
            ['stop_id' => $stop1->id, 'stop_name' => $stop1->name, 'latitude' => $stop1->latitude, 'longitude' => $stop1->longitude, 'order' => 1],
            ['stop_id' => $stop2->id, 'stop_name' => $stop2->name, 'latitude' => $stop2->latitude, 'longitude' => $stop2->longitude, 'order' => 2],
        ]);
        $this->artisan('transit:refresh-route-cache');

        $response = $this->actingAs($user)->get(route('route-finder.index', [
            'from_latitude' => 27.7004,
            'from_longitude' => 85.3004,
            'to' => $stop2->id,
        ]));

        $response->assertOk()
            ->assertSee('Walk')
            ->assertSee('Origin Stop')
            ->assertSee('Coordinate Route')
            ->assertSee('Boarding at')
            ->assertSee('Your location (27.7004, 85.3004)');
    }

    public function test_empty_coordinate_inputs_do_not_break_stop_based_search(): void
    {
        $user = User::factory()->create();
        $stop1 = Stop::create(['name' => 'Empty Coord A', 'latitude' => 27.7000, 'longitude' => 85.3000]);
        $stop2 = Stop::create(['name' => 'Empty Coord B', 'latitude' => 27.7100, 'longitude' => 85.3100]);
        $route = Route::create(['name' => 'Empty Coordinate Route', 'direction' => 'inbound']);
        $route->stops()->createMany([
            ['stop_id' => $stop1->id, 'stop_name' => $stop1->name, 'latitude' => $stop1->latitude, 'longitude' => $stop1->longitude, 'order' => 1],
            ['stop_id' => $stop2->id, 'stop_name' => $stop2->name, 'latitude' => $stop2->latitude, 'longitude' => $stop2->longitude, 'order' => 2],
        ]);
        $this->artisan('transit:refresh-route-cache');

        $response = $this->actingAs($user)->get(route('route-finder.index', [
            'from' => $stop1->id,
            'to' => $stop2->id,
            'from_latitude' => '',
            'from_longitude' => '',
            'to_latitude' => '',
            'to_longitude' => '',
        ]));

        $response->assertOk()
            ->assertSee('Empty Coordinate Route')
            ->assertDontSee('Boarding at');
    }

    public function test_fresh_route_finder_visit_renders_form_without_redirect(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('route-finder.index'));

        $response->assertOk()
            ->assertSee('id="from"', false)
            ->assertSee('useCurrentLocation');
    }

    public function test_stop_search_includes_places_only_when_requested(): void
    {
        $user = User::factory()->create();
        Stop::create(['name' => 'Ratna Park Stop', 'latitude' => 27.7, 'longitude' => 85.3]);
        $this->artisan('transit:refresh-route-cache');

        Http::fake([
            '*' => Http::response([[
                'osm_type' => 'node',
                'osm_id' => 123,
                'name' => 'Ratna Park',
                'display_name' => 'Ratna Park, Kathmandu',
                'lat' => '27.7062',
                'lon' => '85.3146',
            ]], 200),
        ]);
        config()->set('services.nominatim.base_url', 'http://nominatim.test');

        $plain = $this->actingAs($user)->getJson(route('search.stops', ['q' => 'ratna']));
        $plain->assertOk();
        $this->assertSame(['stop'], array_column($plain->json('results'), 'type'));

        $merged = $this->actingAs($user)->getJson(route('search.stops', ['q' => 'ratna', 'include_places' => 1]));
        $merged->assertOk();
        $results = $merged->json('results');
        $this->assertSame('stop', $results[0]['type']);
        $place = collect($results)->firstWhere('type', 'place');
        $this->assertNotNull($place);
        $this->assertSame('Ratna Park', $place['text']);
        $this->assertSame('Ratna Park, Kathmandu', $place['subtitle']);
        $this->assertEqualsWithDelta(85.3146, $place['lng'], 0.0001);
    }
}
