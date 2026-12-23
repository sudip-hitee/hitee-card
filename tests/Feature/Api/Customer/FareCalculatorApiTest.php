<?php

namespace Tests\Feature\Api\Customer;

use App\Models\Bus;
use App\Models\Fare;
use App\Models\FareDiscount;
use App\Models\FareMatrix;
use App\Models\KycVerification;
use App\Models\Route;
use App\Models\RouteStop;
use App\Models\Stop;
use App\Models\User;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FareCalculatorApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Stop $stopA;

    private Stop $stopB;

    private Route $route;

    protected function setUp(): void
    {
        parent::setUp();

        VehicleType::create(['key' => 'bus', 'label' => 'City Bus', 'supports_nfc' => true, 'discount_eligible' => true]);

        $this->user = User::factory()->create();
        $this->stopA = Stop::create(['name' => 'Calc Stop A', 'latitude' => 27.7000, 'longitude' => 85.3000]);
        $this->stopB = Stop::create(['name' => 'Calc Stop B', 'latitude' => 27.7100, 'longitude' => 85.3100]);

        $this->route = Route::create(['name' => 'Calc Route', 'direction' => 'inbound']);
        RouteStop::create(['route_id' => $this->route->id, 'stop_id' => $this->stopA->id, 'order' => 1, 'stop_name' => 'Calc Stop A', 'latitude' => 27.7000, 'longitude' => 85.3000]);
        RouteStop::create(['route_id' => $this->route->id, 'stop_id' => $this->stopB->id, 'order' => 2, 'stop_name' => 'Calc Stop B', 'latitude' => 27.7100, 'longitude' => 85.3100]);

        $fare = Fare::create([
            'name' => 'Calc Fare', 'route_id' => $this->route->id,
            'status' => 'approved', 'effective_from' => now()->subDay(),
        ]);
        $routeStops = RouteStop::where('route_id', $this->route->id)->orderBy('order')->get();
        FareMatrix::create([
            'fare_id' => $fare->id,
            'from_stop_id' => $routeStops[0]->id,
            'to_stop_id' => $routeStops[1]->id,
            'amount' => 40,
        ]);

        Bus::create([
            'name' => 'Calc Bus', 'bus_number' => 'BA 9 PA 9999', 'hwid' => 'CALC-BUS-1',
            'status' => 'active', 'route_id' => $this->route->id, 'active_fare_id' => $fare->id,
            'fleet_vehicle_id' => 9001, 'vehicle_type' => 'bus',
        ]);

        FareDiscount::create([
            'kyc_type' => 'student', 'vehicle_type' => null, 'percent' => 45,
            'effective_from' => '2026-01-01', 'is_active' => true,
        ]);

        $this->artisan('transit:refresh-route-cache');
    }

    private function finderUrl(array $extra = []): string
    {
        $query = http_build_query(array_merge([
            'from_stop_id' => $this->stopA->id,
            'to_stop_id' => $this->stopB->id,
        ], $extra));

        return "/api/misc/route-finder?{$query}";
    }

    public function test_standard_rider_sees_full_fare_with_zero_discount(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson($this->finderUrl());

        $response->assertOk()
            ->assertJsonPath('content.0.legs.0.fare_pts', 40)
            ->assertJsonPath('content.0.legs.0.vehicle_type', 'bus')
            ->assertJsonPath('content.0.legs.0.vehicle_type_label', 'City Bus')
            ->assertJsonPath('content.0.legs.0.supports_nfc', true)
            ->assertJsonPath('content.0.legs.0.discount_percent', 0)
            ->assertJsonPath('content.0.legs.0.discounted_fare_pts', 40)
            ->assertJsonPath('content.0.total_discounted_fare_pts', 40)
            ->assertJsonPath('content.0.passenger_category', 'standard');
    }

    public function test_category_param_returns_discounted_fares(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson($this->finderUrl(['passenger_category' => 'student']));

        $response->assertOk()
            ->assertJsonPath('content.0.legs.0.fare_pts', 40)
            ->assertJsonPath('content.0.legs.0.discount_percent', 45)
            // 40 × 0.55 = 22
            ->assertJsonPath('content.0.legs.0.discounted_fare_pts', 22)
            ->assertJsonPath('content.0.total_discounted_fare_pts', 22)
            ->assertJsonPath('content.0.passenger_category', 'student');
    }

    public function test_verified_student_sees_discount_without_param(): void
    {
        KycVerification::create([
            'user_id' => $this->user->id,
            'full_name' => 'Student Rider',
            'id_type' => 'student_id',
            'id_number' => 'STU-1',
            'kyc_type' => 'student',
            'status' => 'approved',
            'verified_at' => now(),
        ]);
        Sanctum::actingAs($this->user);

        $response = $this->getJson($this->finderUrl());

        $response->assertOk()
            ->assertJsonPath('content.0.passenger_category', 'student')
            ->assertJsonPath('content.0.legs.0.discounted_fare_pts', 22);
    }

    public function test_unapproved_kyc_gets_no_discount(): void
    {
        KycVerification::create([
            'user_id' => $this->user->id,
            'full_name' => 'Pending Rider',
            'id_type' => 'student_id',
            'id_number' => 'STU-2',
            'kyc_type' => 'student',
            'status' => 'requested',
        ]);
        Sanctum::actingAs($this->user);

        $response = $this->getJson($this->finderUrl());

        $response->assertOk()
            ->assertJsonPath('content.0.passenger_category', 'standard')
            ->assertJsonPath('content.0.legs.0.discounted_fare_pts', 40);
    }

    public function test_invalid_category_param_is_rejected(): void
    {
        Sanctum::actingAs($this->user);

        $this->getJson($this->finderUrl(['passenger_category' => 'gold_member']))
            ->assertStatus(422);
    }

    public function test_profile_status_exposes_passenger_category(): void
    {
        KycVerification::create([
            'user_id' => $this->user->id,
            'full_name' => 'Senior Rider',
            'id_type' => 'citizenship',
            'id_number' => 'CIT-1',
            'kyc_type' => 'old_age',
            'status' => 'approved',
            'verified_at' => now(),
        ]);
        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/profile/status');

        $response->assertOk()
            ->assertJsonPath('content.kyc_type', 'old_age')
            ->assertJsonPath('content.passenger_category', 'old_age');
    }
}
