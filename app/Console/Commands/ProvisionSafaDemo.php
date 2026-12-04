<?php

namespace App\Console\Commands;

use App\Models\Bus;
use App\Models\Route;
use App\Models\RouteStop;
use App\Models\Stop;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProvisionSafaDemo extends Command
{
    protected $signature = 'fleet:provision-safa-demo {fleet_vehicle_id : Fleet vehicle ID for Safa 01}';

    protected $description = 'Create or update the Safa 01 demo route, stops, and fleet-linked platform vehicle';

    private const BUS_NUMBER = 'ST-TEST-SAFA-01';

    public function handle(): int
    {
        $fleetVehicleId = (int) $this->argument('fleet_vehicle_id');
        if ($fleetVehicleId < 1) {
            $this->error('fleet_vehicle_id must be a positive integer.');

            return self::FAILURE;
        }

        $stopSpecs = [
            ['name' => 'Milan Chowk Stop', 'latitude' => 27.695169, 'longitude' => 85.340638],
            ['name' => 'KattyaniChowk Stop', 'latitude' => 27.695366, 'longitude' => 85.344466],
            ['name' => 'Sangam Chowk Stop', 'latitude' => 27.693196, 'longitude' => 85.340502],
        ];

        [$route, $bus] = DB::transaction(function () use ($stopSpecs, $fleetVehicleId) {
            $route = Route::firstOrCreate(
                ['name' => 'Safa 01 Demo Loop'],
                ['direction' => 'circular', 'description' => 'Demo public-transport loop for the Test ST Safa 01 GPS vehicle.'],
            );
            $route->fill(['direction' => 'circular', 'description' => 'Demo public-transport loop for the Test ST Safa 01 GPS vehicle.'])->save();

            foreach ($stopSpecs as $index => $spec) {
                $stop = Stop::firstOrCreate(['name' => $spec['name']], [
                    'latitude' => $spec['latitude'],
                    'longitude' => $spec['longitude'],
                ]);

                $routeStop = RouteStop::firstOrCreate(
                    ['route_id' => $route->id, 'stop_id' => $stop->id],
                    ['stop_name' => $stop->name, 'latitude' => $stop->latitude, 'longitude' => $stop->longitude, 'order' => $index + 1],
                );
                $routeStop->fill(['stop_name' => $stop->name, 'latitude' => $stop->latitude, 'longitude' => $stop->longitude, 'order' => $index + 1])->save();
            }

            $mapped = Bus::where('fleet_vehicle_id', $fleetVehicleId)->first();
            $numbered = Bus::where('bus_number', self::BUS_NUMBER)->first();
            if ($mapped && $numbered && ! $mapped->is($numbered)) {
                throw new \RuntimeException('Safa 01 fleet vehicle ID and bus number are already assigned to different buses.');
            }

            $bus = $mapped ?: $numbered ?: new Bus;
            $bus->fill([
                'name' => 'Safa 01',
                'bus_number' => self::BUS_NUMBER,
                'total_capacity' => 0,
                'hwid' => 'FLEET-VEHICLE-'.$fleetVehicleId,
                'status' => 'active',
                'route_id' => $route->id,
                'fleet_vehicle_id' => $fleetVehicleId,
            ])->save();

            return [$route, $bus];
        });

        $this->info("Safa 01 provisioned: bus #{$bus->id}, route #{$route->id}, fleet vehicle #{$fleetVehicleId}.");

        return self::SUCCESS;
    }
}
