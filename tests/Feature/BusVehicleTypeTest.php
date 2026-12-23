<?php

namespace Tests\Feature;

use App\Models\Bus;
use App\Models\Role;
use App\Models\Route;
use App\Models\User;
use App\Models\VehicleType;
use App\Services\Transit\TransitRouteCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusVehicleTypeTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $merchant;

    protected Bus $bus;

    protected function setUp(): void
    {
        parent::setUp();

        VehicleType::create(['key' => 'bus', 'label' => 'City Bus', 'supports_nfc' => true, 'discount_eligible' => true]);
        VehicleType::create(['key' => 'safa_tempo', 'label' => 'Safa Tempo', 'supports_nfc' => true, 'discount_eligible' => false]);

        $this->admin = User::factory()->create();
        $this->admin->roles()->attach(
            Role::firstOrCreate(['slug' => 'super-admin'], ['name' => 'Super Admin'])
        );

        $this->merchant = User::factory()->create();
        $this->merchant->roles()->attach(
            Role::firstOrCreate(['slug' => 'merchant'], ['name' => 'Merchant'])
        );

        $route = Route::create(['name' => 'Type Route', 'direction' => 'inbound']);

        $this->bus = Bus::create([
            'name' => 'Type Bus',
            'bus_number' => 'BA 1 PA 7777',
            'hwid' => 'HWID-TYPE-1',
            'total_capacity' => 30,
            'status' => 'active',
            'vehicle_type' => 'bus',
            'route_id' => $route->id,
            'merchant_id' => $this->merchant->id,
            'fleet_vehicle_id' => 4242,
        ]);

        // Prime the cache with the original 'bus' classification: load()
        // self-heals a missing cache, so only a pre-existing stale snapshot
        // can prove the controller rebuilds it on reclassification.
        app(TransitRouteCache::class)->refresh();
    }

    private function updatePayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Type Bus',
            'bus_number' => 'BA 1 PA 7777',
            'hwid' => 'HWID-TYPE-1',
            'total_capacity' => 30,
            'status' => 'active',
            'vehicle_type' => 'safa_tempo',
            'route_id' => $this->bus->route_id,
            'merchant_id' => $this->merchant->id,
        ], $overrides);
    }

    public function test_edit_form_lists_vehicle_types(): void
    {
        $response = $this->actingAs($this->admin)->get(route('buses.edit', $this->bus->id));

        $response->assertOk()
            ->assertSee('Vehicle Type')
            ->assertSee('Safa Tempo');
    }

    public function test_index_ajax_includes_vehicle_type_badge(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson(route('buses.index').'?draw=1&start=0&length=10', ['X-Requested-With' => 'XMLHttpRequest']);

        $response->assertOk();
        $rows = $response->json('data');
        $this->assertNotEmpty($rows);
        // Must be raw HTML in the payload — when the column is missing from
        // rawColumns the server escapes it and the browser prints the tags.
        $this->assertStringStartsWith('<span', $rows[0]['vehicle_type_label']);
        $this->assertStringContainsString('City Bus', $rows[0]['vehicle_type_label']);
    }

    public function test_super_admin_can_reclassify_and_cache_refreshes(): void
    {
        $response = $this->actingAs($this->admin)
            ->put(route('buses.update', $this->bus->id), $this->updatePayload());

        $response->assertRedirect(route('buses.index'));
        $this->assertEquals('safa_tempo', $this->bus->fresh()->vehicle_type);

        // The controller rebuilds the transit cache on reclassification, so
        // the route's cached buses carry the new type immediately.
        $data = app(TransitRouteCache::class)->load();
        $route = collect($data['routes'])->firstWhere('id', $this->bus->route_id);
        $this->assertNotNull($route);
        $types = array_column($route['buses'], 'vehicle_type');
        $this->assertContains('safa_tempo', $types);
    }

    public function test_unknown_vehicle_type_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->put(route('buses.update', $this->bus->id), $this->updatePayload(['vehicle_type' => 'helicopter']))
            ->assertSessionHasErrors('vehicle_type');

        $this->assertEquals('bus', $this->bus->fresh()->vehicle_type);
    }

    public function test_merchant_cannot_reclassify_own_bus(): void
    {
        $this->actingAs($this->merchant)
            ->put(route('buses.update', $this->bus->id), $this->updatePayload());

        // Update itself is allowed for owners — the type simply stays put.
        $this->assertEquals('bus', $this->bus->fresh()->vehicle_type);
    }

    public function test_store_validates_vehicle_type(): void
    {
        $this->actingAs($this->admin)
            ->post(route('buses.store'), [
                'name' => 'New Bus',
                'bus_number' => 'BA 1 PA 8888',
                'hwid' => 'HWID-TYPE-2',
                'total_capacity' => 20,
                'status' => 'active',
                'vehicle_type' => 'hoverboard',
            ])
            ->assertSessionHasErrors('vehicle_type');

        $this->assertDatabaseMissing('buses', ['bus_number' => 'BA 1 PA 8888']);
    }
}
