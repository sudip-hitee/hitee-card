<?php

namespace Tests\Feature\CardManagement;

use App\Models\BalanceIn;
use App\Models\Bus;
use App\Models\Card;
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
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Server-side discount enforcement at tap-out: the rider's approved KYC
 * category decides what they actually pay — never the client.
 */
class DiscountedTapTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Card $card;

    private Bus $bus;

    private array $device;

    protected function setUp(): void
    {
        parent::setUp();

        VehicleType::create(['key' => 'bus', 'label' => 'City Bus', 'supports_nfc' => true, 'discount_eligible' => true]);
        VehicleType::create(['key' => 'safa_tempo', 'label' => 'Safa Tempo', 'supports_nfc' => true, 'discount_eligible' => false]);

        FareDiscount::create([
            'kyc_type' => 'student', 'vehicle_type' => null, 'percent' => 45,
            'effective_from' => '2026-01-01', 'is_active' => true,
        ]);

        $this->user = User::factory()->create();

        BalanceIn::create([
            'user_id' => $this->user->id,
            'amount' => 100,
            'type' => 'manual',
            'status' => 'completed',
            'gateway_name' => 'Test',
            'transaction_id' => 'TXN-DISC-1',
        ]);

        $this->card = Card::create([
            'user_id' => $this->user->id,
            'card_uid' => 'D1S2C3D4',
            'card_number' => '1122334455',
            'hitee_card_number' => '1122334455',
            'status' => 'ACTIVE',
        ]);

        $route = Route::create(['name' => 'Discount Route', 'direction' => 'inbound']);
        $stopA = Stop::create(['name' => 'Disc Stop A', 'latitude' => 27.7, 'longitude' => 85.3]);
        $stopB = Stop::create(['name' => 'Disc Stop B', 'latitude' => 27.71, 'longitude' => 85.31]);
        RouteStop::create(['route_id' => $route->id, 'stop_id' => $stopA->id, 'order' => 1, 'stop_name' => 'Disc Stop A', 'latitude' => 27.7, 'longitude' => 85.3]);
        RouteStop::create(['route_id' => $route->id, 'stop_id' => $stopB->id, 'order' => 2, 'stop_name' => 'Disc Stop B', 'latitude' => 27.71, 'longitude' => 85.31]);

        $this->bus = Bus::create([
            'name' => 'Discount Bus',
            'bus_number' => 'BA 1 PA 5555',
            'hwid' => 'E60-DISC-TEST',
            'status' => 'ACTIVE',
            'route_id' => $route->id,
            'vehicle_type' => 'bus',
        ]);

        $fare = Fare::create([
            'name' => 'Discount Fare',
            'route_id' => $route->id,
            'status' => 'approved',
            'effective_from' => now(),
        ]);
        FareMatrix::create([
            'fare_id' => $fare->id,
            'from_stop_id' => $stopA->id,
            'to_stop_id' => $stopB->id,
            'amount' => 40,
        ]);
        $this->bus->update(['active_fare_id' => $fare->id]);

        $response = $this->postJson('/api/v1/devices/register', [
            'deviceId' => 'E60-DISC-TEST',
            'vehicleId' => 'BUS-DISC',
            'routeId' => 'ROUTE-DISC',
            'terminalNumber' => '393230303032',
        ]);
        $response->assertCreated();
        $this->device = $response->json('data.device');
    }

    private function tap(array $overrides = [])
    {
        return $this->postJson('/api/v1/validator/tap', array_merge([
            'card_uid' => 'D1S2C3D4',
            'device_id' => 'E60-DISC-TEST',
            'lat' => 27.7,
            'lon' => 85.3,
        ], $overrides), ['Authorization' => 'Bearer '.$this->device['apiToken']]);
    }

    private function roundTrip(): TestResponse
    {
        $this->tap()->assertOk();
        Cache::flush();
        $this->travel(6)->seconds();

        return $this->tap(['lat' => 27.71, 'lon' => 85.31]);
    }

    public function test_unverified_rider_pays_full_fare(): void
    {
        $response = $this->roundTrip();

        // Rs 40 full fare → 4000 minor units on the wire, 60 left.
        $response->assertOk()
            ->assertJsonPath('data.fare', 4000)
            ->assertJsonPath('data.balance_after', 6000);

        $this->assertDatabaseHas('balance_outs', [
            'card_id' => $this->card->id,
            'amount' => 40,
            'type' => 'fare_deduction',
        ]);
    }

    public function test_approved_student_pays_discounted_fare(): void
    {
        KycVerification::create([
            'user_id' => $this->user->id,
            'full_name' => 'Student Rider',
            'id_type' => 'student_id',
            'id_number' => 'STU-DISC',
            'kyc_type' => 'student',
            'status' => 'approved',
            'verified_at' => now(),
        ]);

        $response = $this->roundTrip();

        // 40 × 0.55 = 22 → 2200 minor units on the wire.
        $response->assertOk()
            ->assertJsonPath('data.fare', 2200)
            ->assertJsonPath('data.balance_after', 7800);

        $this->assertDatabaseHas('balance_outs', [
            'card_id' => $this->card->id,
            'amount' => 22,
            'type' => 'fare_deduction',
        ]);
        $this->assertEquals(78, $this->user->fresh()->balance());
    }

    public function test_pending_kyc_pays_full_fare(): void
    {
        KycVerification::create([
            'user_id' => $this->user->id,
            'full_name' => 'Pending Rider',
            'id_type' => 'student_id',
            'id_number' => 'STU-PEND',
            'kyc_type' => 'student',
            'status' => 'requested',
        ]);

        $response = $this->roundTrip();

        $response->assertOk()
            ->assertJsonPath('data.fare', 4000);
    }

    public function test_newer_pending_kyc_does_not_shadow_older_approved_one(): void
    {
        KycVerification::create([
            'user_id' => $this->user->id,
            'full_name' => 'Verified Student',
            'id_type' => 'student_id',
            'id_number' => 'STU-OLD',
            'kyc_type' => 'student',
            'status' => 'approved',
            'verified_at' => now()->subMonths(6),
            'created_at' => now()->subMonths(6),
            'updated_at' => now()->subMonths(6),
        ]);
        KycVerification::create([
            'user_id' => $this->user->id,
            'full_name' => 'Verified Student',
            'id_type' => 'student_id',
            'id_number' => 'STU-RENEW',
            'kyc_type' => 'student',
            'status' => 'requested',
        ]);

        $response = $this->roundTrip();

        // The approved record still governs — renewal in progress must not
        // strip the discount: 40 × 0.55 = 22.
        $response->assertOk()
            ->assertJsonPath('data.fare', 2200);
    }

    public function test_discount_ineligible_vehicle_type_charges_full_fare(): void
    {
        KycVerification::create([
            'user_id' => $this->user->id,
            'full_name' => 'Student On Tempo',
            'id_type' => 'student_id',
            'id_number' => 'STU-TEMPO',
            'kyc_type' => 'student',
            'status' => 'approved',
            'verified_at' => now(),
        ]);
        $this->bus->update(['vehicle_type' => 'safa_tempo']);

        $response = $this->roundTrip();

        // Tempos are flagged discount-ineligible — student pays full fare.
        $response->assertOk()
            ->assertJsonPath('data.fare', 4000);
    }
}
