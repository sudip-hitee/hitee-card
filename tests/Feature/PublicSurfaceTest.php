<?php

namespace Tests\Feature;

use App\Models\Bus;
use App\Models\ExternalTransitRoute;
use App\Models\ExternalTransitStop;
use App\Models\Route;
use App\Models\Stop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSurfaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_is_public(): void
    {
        $this->get('/')->assertStatus(200)
            ->assertSee('Automated fare collection', false)
            ->assertSee('Explore the live map', false);
    }

    public function test_landing_page_redirects_signed_in_users_to_dashboard(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_landing_page_seo_essentials(): void
    {
        $response = $this->get('/');
        $response->assertSee('application/ld+json', false)
            ->assertSee('og:title', false)
            ->assertSee('FAQPage', false)
            ->assertSee('<meta name="description"', false);
    }

    public function test_explore_page_is_public(): void
    {
        $this->get('/explore')->assertStatus(200)
            ->assertSee('Live transit map', false);
    }

    public function test_explore_data_endpoints_are_public(): void
    {
        Stop::create(['name' => 'Own Stop', 'latitude' => 27.7, 'longitude' => 85.3]);
        ExternalTransitStop::create(['source' => 'gaadiguide', 'external_id' => 'x1', 'name' => 'Community Stop', 'latitude' => 27.71, 'longitude' => 85.31]);
        Route::create(['name' => 'Own Route', 'direction' => 'inbound']);
        ExternalTransitRoute::create(['source' => 'gaadiguide', 'external_id' => 'r1', 'name' => 'Community Route', 'color' => '6060FF', 'stops' => []]);

        $payload = $this->getJson('/explore/data')->assertStatus(200)->json();
        $this->assertCount(2, $payload['stops']);
        $this->assertCount(2, $payload['routes']);

        $route = ExternalTransitRoute::first();
        $this->getJson("/explore/route/ext/{$route->id}")->assertStatus(200);

        Bus::create(['name' => 'Safa 01', 'bus_number' => 'BA 1', 'hwid' => 'hw-test', 'fleet_vehicle_id' => 1, 'latitude' => 27.7, 'longitude' => 85.3, 'status' => 'active']);
        $buses = $this->getJson('/explore/buses')->assertStatus(200)->json();
        $this->assertCount(1, $buses['buses']);
    }

    public function test_guest_sees_nudge_markup(): void
    {
        $this->get('/explore')->assertSee('xpNudge', false)
            ->assertSee('Keep exploring, or make it yours', false);
    }

    public function test_signed_in_user_never_gets_nudge_markup(): void
    {
        $this->actingAs(User::factory()->create());
        $response = $this->get('/explore');
        $response->assertStatus(200);
        $this->assertStringNotContainsString('id="xpNudge"', $response->getContent());
        $this->assertStringNotContainsString('Keep exploring, or make it yours', $response->getContent());
    }

    public function test_embed_mode_suppresses_chrome_and_nudge(): void
    {
        $response = $this->get('/explore?embed=1');
        $response->assertStatus(200);
        $this->assertStringNotContainsString('id="xpNudge"', $response->getContent());
        $this->assertStringNotContainsString('<div class="xp-top">', $response->getContent());

        // embed mode still contains the map shell
        $response->assertSee('xpMap', false);
    }

    public function test_explore_rate_limit_is_applied(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/explore/buses');
        }
        $this->getJson('/explore/buses')->assertStatus(429);
    }

    public function test_explore_parkings_are_public_and_sanitized(): void
    {
        \App\Models\Parking::withoutEvents(fn () => \Illuminate\Support\Facades\DB::table('parkings')->insert([
            'name' => 'Test Park', 'location' => 'Kathmandu', 'latitude' => 27.7, 'longitude' => 85.3,
            'status' => 'opened', 'total_capacity' => 40, 'owner_name' => 'Secret Owner', 'owner_phone' => '9800000000',
            'created_at' => now(), 'updated_at' => now(),
        ]));
        \Illuminate\Support\Facades\Cache::forget('explore-parkings');

        $payload = $this->getJson('/explore/parkings')->assertStatus(200)->json();
        $this->assertNotEmpty($payload['parkings']);
        $first = $payload['parkings'][0];
        $this->assertArrayHasKey('name', $first);
        $this->assertArrayNotHasKey('owner_phone', $first);
        $this->assertArrayNotHasKey('owner_name', $first);
    }
}
