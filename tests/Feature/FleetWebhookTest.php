<?php

namespace Tests\Feature;

use App\Events\BusLocationUpdated;
use App\Models\Bus;
use App\Models\BusLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class FleetWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function bus(int $fleetVehicleId = 44): Bus
    {
        return Bus::create([
            'name' => 'Safa 01',
            'bus_number' => 'ST-TEST-SAFA-01',
            'total_capacity' => 0,
            'hwid' => 'FLEET-VEHICLE-'.$fleetVehicleId,
            'status' => 'active',
            'fleet_vehicle_id' => $fleetVehicleId,
        ]);
    }

    private function payload(int $vehicleId, int $positionId, string $recordedAt, float $lat = 27.6955028, float $lng = 85.3407089): array
    {
        return [
            'event' => 'vehicle.position_updated',
            'event_id' => 'position:'.$positionId,
            'emitted_at' => now()->toIso8601String(),
            'vehicle' => [
                'id' => $vehicleId,
                'name' => 'Safa 01',
                'plate' => '0001',
                'status' => 'moving',
                'position' => [
                    'id' => $positionId,
                    'lat' => $lat,
                    'lng' => $lng,
                    'speed_kph' => 18,
                    'course' => 132,
                    'ignition' => true,
                    'valid' => true,
                    'recorded_at' => $recordedAt,
                ],
            ],
        ];
    }

    private function postPayload(array $payload, string $secret = 'test-secret', ?string $signature = null)
    {
        $body = json_encode($payload);
        $timestamp = (string) time();

        return $this->call('POST', '/api/integrations/fleet/positions', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_FLEET_TIMESTAMP' => $timestamp,
            'HTTP_X_FLEET_SIGNATURE' => $signature ?? hash_hmac('sha256', $timestamp.$body, $secret),
        ], $body);
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.fleet.webhook_secret' => 'test-secret']);
    }

    public function test_signed_position_stores_location_updates_bus_and_broadcasts(): void
    {
        Event::fake([BusLocationUpdated::class]);
        $bus = $this->bus();

        $response = $this->postPayload($this->payload(44, 1001, '2026-12-04T01:00:00+05:45'));

        $response->assertOk()->assertJsonPath('content.outcome', 'stored');
        $this->assertDatabaseHas('bus_locations', [
            'bus_id' => $bus->id,
            'fleet_position_id' => 1001,
            'speed' => 18,
            'heading' => 132,
            'is_approximate' => false,
        ]);
        $this->assertSame(27.6955028, $bus->fresh()->latitude);
        Event::assertDispatched(BusLocationUpdated::class, fn ($event) => $event->busId === $bus->id && $event->speed === 18.0 && $event->status === 'moving' && $event->ignition === true);
    }

    public function test_invalid_signature_returns_401_and_stores_nothing(): void
    {
        Event::fake([BusLocationUpdated::class]);
        $this->bus();

        $this->postPayload($this->payload(44, 1001, '2026-12-04T01:00:00+05:45'), signature: 'bad-signature')
            ->assertStatus(401);

        $this->assertSame(0, BusLocation::count());
        Event::assertNotDispatched(BusLocationUpdated::class);
    }

    public function test_duplicate_position_is_idempotent(): void
    {
        $this->bus();
        $payload = $this->payload(44, 1001, '2026-12-04T01:00:00+05:45');

        $this->postPayload($payload)->assertOk();
        $this->postPayload($payload)->assertOk()->assertJsonPath('content.outcome', 'duplicate');

        $this->assertSame(1, BusLocation::count());
    }

    public function test_out_of_order_position_is_stored_without_overwriting_newer_current_position(): void
    {
        $bus = $this->bus();

        $this->postPayload($this->payload(44, 1002, '2026-12-04T01:01:00+05:45', 27.696, 85.341))->assertOk();
        $this->postPayload($this->payload(44, 1001, '2026-12-04T01:00:00+05:45', 27.695, 85.340))->assertOk();

        $this->assertSame(2, BusLocation::count());
        $this->assertSame(27.696, $bus->fresh()->latitude);
        $this->assertSame(1002, $bus->fresh(['currentPosition'])->currentPosition->fleet_position_id);
    }

    public function test_unmapped_vehicle_is_acknowledged_without_storing(): void
    {
        $this->bus(44);

        $this->postPayload($this->payload(45, 1001, '2026-12-04T01:00:00+05:45'))
            ->assertOk()
            ->assertJsonPath('content.outcome', 'unmapped');

        $this->assertSame(0, BusLocation::count());
    }

    public function test_invalid_coordinates_return_422_and_store_nothing(): void
    {
        $this->bus();
        $payload = $this->payload(44, 1001, '2026-12-04T01:00:00+05:45', 91.0, 85.34);

        $this->postPayload($payload)->assertStatus(422);

        $this->assertSame(0, BusLocation::count());
    }
}
