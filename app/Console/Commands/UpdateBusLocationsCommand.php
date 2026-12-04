<?php

namespace App\Console\Commands;

use App\Models\Bus;
use App\Models\RouteStop;
use App\Services\RoutingService;
use Illuminate\Console\Command;

class UpdateBusLocationsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bus:update-locations {--bus_id= : Update location for a specific bus}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Randomly update bus locations following their assigned routes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $busId = $this->option('bus_id');

        $query = Bus::where('status', 'active')->whereNotNull('route_id')->whereNull('fleet_vehicle_id');

        if ($busId) {
            $query->where('id', $busId);
        }

        $buses = $query->get();

        if ($buses->isEmpty()) {
            $this->info('No active buses found to update.');
            return;
        }

        $movements = [];

        foreach ($buses as $bus) {
            $currentPos = $bus->currentPosition;
            $stops = RouteStop::where('route_id', $bus->route_id)->orderBy('order')->get();

            if ($stops->isEmpty()) continue;

            $nextStop = null;
            $currentLat = null;
            $currentLng = null;

            if (!$currentPos) {
                // Start at the first stop
                $nextStop = $stops->first();
                $currentLat = $nextStop->latitude;
                $currentLng = $nextStop->longitude;
            } else {
                $currentLat = $currentPos->latitude;
                $currentLng = $currentPos->longitude;

                // Find nearest stop
                $haversine = "(6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))";

                $nearestStop = RouteStop::where('route_id', $bus->route_id)
                    ->select('*')
                    ->selectRaw("$haversine AS distance", [(float) $currentLat, (float) $currentLng, (float) $currentLat])
                    ->orderBy('distance')
                    ->first();

                if ($nearestStop) {
                    if ($nearestStop->distance > 1.0) { // More than 1km away
                        // Far from route, head to nearest stop to get back on track
                        $nextStop = $nearestStop;
                    } else {
                        // On or near route, head to the NEXT stop in sequence
                        $nextOrder = $nearestStop->order + 1;
                        if ($nextOrder > $stops->max('order')) {
                            $nextOrder = $stops->min('order');
                        }
                        $nextStop = $stops->where('order', $nextOrder)->first() ?? $stops->first();
                    }
                } else {
                    $nextStop = $stops->first();
                }
            }

            if ($nextStop) {
                $movements[] = [
                    'bus' => $bus,
                    'current_lat' => (float) $currentLat,
                    'current_lng' => (float) $currentLng,
                    'next_stop' => $nextStop,
                ];
            }
        }

        if ($movements === []) {
            $this->info('Bus locations updated successfully.');
            return;
        }

        $waypointSets = [];
        foreach ($movements as $index => $movement) {
            $waypointSets[$index] = [
                ['lat' => $movement['current_lat'], 'lng' => $movement['current_lng']],
                ['lat' => (float) $movement['next_stop']->latitude, 'lng' => (float) $movement['next_stop']->longitude],
            ];
        }

        $roadRoutes = app(RoutingService::class)->routesThrough($waypointSets);

        foreach ($movements as $index => $movement) {
            $bus = $movement['bus'];
            $currentLat = $movement['current_lat'];
            $currentLng = $movement['current_lng'];
            $nextStop = $movement['next_stop'];

            // Move 10-20% of the distance towards the next stop
            $moveFactor = rand(10, 20) / 100;
            $roadRoute = $roadRoutes[$index] ?? null;

            if ($roadRoute !== null && count($roadRoute['coordinates'] ?? []) > 1 && (float) $roadRoute['distance_km'] > 0) {
                $position = $this->pointAlongPath(
                    $roadRoute['coordinates'],
                    (float) $roadRoute['distance_km'] * $moveFactor
                );
            } else {
                $position = $this->straightLinePosition($currentLat, $currentLng, (float) $nextStop->latitude, (float) $nextStop->longitude, $moveFactor);
            }

            $newLat = $position['latitude'];
            $newLng = $position['longitude'];
            $heading = $position['heading'];

            $bus->locations()->create([
                'latitude' => $newLat,
                'longitude' => $newLng,
                'heading' => $heading,
                'recorded_at' => now(),
            ]);

            // Also update the Bus model's lat/lng for easy access
            $bus->update([
                'latitude' => $newLat,
                'longitude' => $newLng
            ]);

            // Broadcast the update
            try {
                broadcast(new \App\Events\BusLocationUpdated(
                    $bus->id,
                    $newLat,
                    $newLng,
                    $heading
                ));
            } catch (\Exception $e) {
                $this->warn("Broadcast failed for bus {$bus->id}: " . $e->getMessage());
            }
        }

        $this->info('Bus locations updated successfully.');
    }

    /**
     * Find the point at a given road distance along a dense route geometry.
     *
     * @param  array<int, array{latitude: float, longitude: float}>  $coordinates
     * @return array{latitude: float, longitude: float, heading: float|null}
     */
    private function pointAlongPath(array $coordinates, float $targetDistance): array
    {
        $coordinates = array_values($coordinates);
        $lastIndex = count($coordinates) - 1;

        if ($lastIndex < 1 || $targetDistance <= 0) {
            return [
                'latitude' => (float) $coordinates[0]['latitude'],
                'longitude' => (float) $coordinates[0]['longitude'],
                'heading' => $lastIndex >= 1 ? $this->bearing(
                    (float) $coordinates[0]['latitude'],
                    (float) $coordinates[0]['longitude'],
                    (float) $coordinates[1]['latitude'],
                    (float) $coordinates[1]['longitude'],
                ) : null,
            ];
        }

        $travelled = 0.0;

        for ($i = 1; $i <= $lastIndex; $i++) {
            $from = $coordinates[$i - 1];
            $to = $coordinates[$i];
            $segmentDistance = $this->haversine(
                (float) $from['latitude'],
                (float) $from['longitude'],
                (float) $to['latitude'],
                (float) $to['longitude'],
            );

            if ($segmentDistance <= 0) {
                continue;
            }

            if ($travelled + $segmentDistance >= $targetDistance) {
                $ratio = ($targetDistance - $travelled) / $segmentDistance;

                return [
                    'latitude' => (float) $from['latitude'] + ((float) $to['latitude'] - (float) $from['latitude']) * $ratio,
                    'longitude' => (float) $from['longitude'] + ((float) $to['longitude'] - (float) $from['longitude']) * $ratio,
                    'heading' => $this->bearing(
                        (float) $from['latitude'],
                        (float) $from['longitude'],
                        (float) $to['latitude'],
                        (float) $to['longitude'],
                    ),
                ];
            }

            $travelled += $segmentDistance;
        }

        $beforeLast = $coordinates[$lastIndex - 1];
        $last = $coordinates[$lastIndex];

        return [
            'latitude' => (float) $last['latitude'],
            'longitude' => (float) $last['longitude'],
            'heading' => $this->bearing(
                (float) $beforeLast['latitude'],
                (float) $beforeLast['longitude'],
                (float) $last['latitude'],
                (float) $last['longitude'],
            ),
        ];
    }

    /**
     * Fallback used only when the routing backend is unavailable.
     *
     * @return array{latitude: float, longitude: float, heading: float|null}
     */
    private function straightLinePosition(float $currentLat, float $currentLng, float $targetLat, float $targetLng, float $moveFactor): array
    {
        return [
            'latitude' => $currentLat + ($targetLat - $currentLat) * $moveFactor,
            'longitude' => $currentLng + ($targetLng - $currentLng) * $moveFactor,
            'heading' => $this->bearing($currentLat, $currentLng, $targetLat, $targetLng),
        ];
    }

    private function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function bearing(float $lat1, float $lon1, float $lat2, float $lon2): ?float
    {
        if ($lat1 === $lat2 && $lon1 === $lon2) {
            return null;
        }

        $lat1 = deg2rad($lat1);
        $lat2 = deg2rad($lat2);
        $dLon = deg2rad($lon2 - $lon1);

        $y = sin($dLon) * cos($lat2);
        $x = cos($lat1) * sin($lat2) - sin($lat1) * cos($lat2) * cos($dLon);

        return fmod(rad2deg(atan2($y, $x)) + 360, 360);
    }
}
