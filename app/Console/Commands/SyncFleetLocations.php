<?php

namespace App\Console\Commands;

use App\Models\Bus;
use App\Services\Fleet\FleetLocationSync;
use Illuminate\Console\Command;
use Throwable;

class SyncFleetLocations extends Command
{
    protected $signature = 'fleet:sync-locations';

    protected $description = 'Reconcile fleet-tracked bus positions from the Hitee Fleets integration API';

    public function handle(FleetLocationSync $sync): int
    {
        $vehicleIds = Bus::whereNotNull('fleet_vehicle_id')
            ->orderBy('fleet_vehicle_id')
            ->pluck('fleet_vehicle_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($vehicleIds === []) {
            $this->info('No fleet-tracked buses are configured.');

            return self::SUCCESS;
        }

        try {
            $counts = $sync->reconcile($vehicleIds);
        } catch (Throwable $e) {
            $this->error('Fleet location reconciliation failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Fleet reconciliation complete: %d fetched, %d stored, %d current, %d duplicate, %d unmapped, %d without position, %d invalid.',
            $counts['fetched'], $counts['stored'], $counts['current'], $counts['duplicate'], $counts['unmapped'], $counts['no_position'], $counts['invalid'],
        ));

        return self::SUCCESS;
    }
}
