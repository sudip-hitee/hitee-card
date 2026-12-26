<?php

namespace App\Services\Fleet;

use App\Events\BusLocationUpdated;
use App\Models\Bus;
use App\Models\BusLocation;
use App\Services\DirectionDetectionService;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class FleetLocationSync
{
    /** @return array<string, mixed> */
    public function ingestWebhook(array $payload): array
    {
        Validator::make($payload, [
            'event' => ['required', 'in:vehicle.position_updated'],
            'event_id' => ['required', 'string', 'max:100'],
            'emitted_at' => ['required', 'date'],
            'vehicle' => ['required', 'array'],
        ])->validate();

        return $this->ingestVehicle($payload['vehicle']);
    }

    /** @return array<string, mixed> */
    public function ingestVehicle(array $vehicle): array
    {
        $data = Validator::make($vehicle, $this->vehicleRules())->validate();
        $position = $data['position'];
        $fleetVehicleId = (int) $data['id'];
        $fleetPositionId = (int) $position['id'];

        $bus = Bus::where('fleet_vehicle_id', $fleetVehicleId)->first();
        if (! $bus) {
            return ['outcome' => 'unmapped', 'stored' => false, 'current' => false, 'fleet_vehicle_id' => $fleetVehicleId];
        }

        if (BusLocation::where('fleet_position_id', $fleetPositionId)->exists()) {
            return ['outcome' => 'duplicate', 'stored' => false, 'current' => false, 'bus_id' => $bus->id, 'fleet_position_id' => $fleetPositionId];
        }

        try {
            $location = DB::transaction(function () use ($bus, $position, $fleetPositionId) {
                return BusLocation::create([
                    'bus_id' => $bus->id,
                    'fleet_position_id' => $fleetPositionId,
                    'latitude' => (float) $position['lat'],
                    'longitude' => (float) $position['lng'],
                    'heading' => isset($position['course']) ? (float) $position['course'] : null,
                    'speed' => isset($position['speed_kph']) ? (float) $position['speed_kph'] : null,
                    'is_approximate' => array_key_exists('valid', $position)
                        ? ! (bool) $position['valid']
                        : (bool) ($position['approximate'] ?? false),
                    'recorded_at' => Carbon::parse($position['recorded_at']),
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            return ['outcome' => 'duplicate', 'stored' => false, 'current' => false, 'bus_id' => $bus->id, 'fleet_position_id' => $fleetPositionId];
        }

        $latest = BusLocation::where('bus_id', $bus->id)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();
        $isCurrent = $latest && (int) $latest->fleet_position_id === $fleetPositionId;

        if ($isCurrent) {
            $bus->forceFill([
                'latitude' => (float) $position['lat'],
                'longitude' => (float) $position['lng'],
            ])->save();

            try {
                app(DirectionDetectionService::class)->updateBus($bus);
            } catch (Throwable $e) {
                Log::warning('fleet integration: direction detection failed', ['bus_id' => $bus->id, 'error' => $e->getMessage()]);
            }

            try {
                broadcast(new BusLocationUpdated(
                    $bus->id,
                    (float) $position['lat'],
                    (float) $position['lng'],
                    isset($position['course']) ? (float) $position['course'] : null,
                    isset($position['speed_kph']) ? (float) $position['speed_kph'] : null,
                    array_key_exists('valid', $position) ? ! (bool) $position['valid'] : (bool) ($position['approximate'] ?? false),
                    $data['status'] ?? null,
                    array_key_exists('ignition', $position) ? (bool) $position['ignition'] : null,
                    $bus->current_direction,
                ));
            } catch (Throwable $e) {
                Log::warning('fleet integration: local position broadcast failed', ['bus_id' => $bus->id, 'error' => $e->getMessage()]);
            }
        }

        return [
            'outcome' => 'stored',
            'stored' => true,
            'current' => $isCurrent,
            'bus_id' => $bus->id,
            'bus_location_id' => $location->id,
            'fleet_position_id' => $fleetPositionId,
        ];
    }

    /**
     * @param  array<int, int>  $vehicleIds
     * @return array<string, int>
     */
    public function reconcile(array $vehicleIds): array
    {
        $baseUrl = rtrim((string) config('services.fleet.base_url', ''), '/');
        $token = (string) config('services.fleet.api_token', '');
        if ($baseUrl === '' || $token === '') {
            throw new RuntimeException('Fleet integration API is not configured.');
        }

        $vehicleIds = array_values(array_unique(array_map('intval', $vehicleIds)));
        $counts = ['fetched' => 0, 'stored' => 0, 'current' => 0, 'duplicate' => 0, 'unmapped' => 0, 'no_position' => 0, 'invalid' => 0];
        if ($vehicleIds === []) {
            return $counts;
        }

        $response = Http::connectTimeout((float) config('services.fleet.connect_timeout_seconds', 2))
            ->timeout((float) config('services.fleet.timeout_seconds', 8))
            ->withToken($token)
            ->acceptJson()
            ->get($baseUrl.'/api/integrations/v1/vehicles/live', ['vehicle_ids' => $vehicleIds])
            ->throw();

        $vehicles = $response->json('content.vehicles');
        if (! is_array($vehicles)) {
            throw new RuntimeException('Fleet integration API returned an invalid payload.');
        }

        $counts['fetched'] = count($vehicles);
        foreach ($vehicles as $vehicle) {
            if (! is_array($vehicle) || empty($vehicle['position'])) {
                $counts['no_position']++;

                continue;
            }

            try {
                $result = $this->ingestVehicle($vehicle);
                $counts[$result['outcome']]++;
                $counts['current'] += $result['current'] ? 1 : 0;
            } catch (ValidationException) {
                $counts['invalid']++;
            }
        }

        return $counts;
    }

    /** @return array<string, array<int, mixed>> */
    private function vehicleRules(): array
    {
        return [
            'id' => ['required', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'max:20'],
            'position' => ['required', 'array'],
            'position.id' => ['required', 'integer', 'min:1'],
            'position.lat' => ['required', 'numeric', 'between:-90,90'],
            'position.lng' => ['required', 'numeric', 'between:-180,180'],
            'position.speed_kph' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'position.ignition' => ['nullable', 'boolean'],
            'position.course' => ['nullable', 'numeric', 'min:0', 'max:360'],
            'position.valid' => ['nullable', 'boolean'],
            'position.approximate' => ['nullable', 'boolean'],
            'position.recorded_at' => ['required', 'date'],
        ];
    }
}
