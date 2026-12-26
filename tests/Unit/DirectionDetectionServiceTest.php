<?php

namespace Tests\Unit;

use App\Services\DirectionDetectionService;
use App\Services\RoutePathService;
use App\Services\RoutingService;
use PHPUnit\Framework\TestCase;

class DirectionDetectionServiceTest extends TestCase
{
    private DirectionDetectionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new DirectionDetectionService(new RoutePathService(new RoutingService));
    }

    /**
     * Two counter-directed shuttle polylines overlapping the same north-south
     * road: discrimination must come purely from chainage slope sign.
     *
     * @return array{0: array<int, array{0: float, 1: float}>, 1: array<int, array{0: float, 1: float}>}
     */
    private function sharedCorridorPolylines(): array
    {
        $inbound = [];
        for ($i = 0; $i <= 40; $i++) {
            $inbound[] = [27.7000 + $i * 0.001, 85.3300]; // ~111m steps northward
        }

        return [$inbound, array_reverse($inbound)];
    }

    /**
     * @return array<int, array{ts: int, lat: float, lng: float}>
     */
    private function drive(float $startLat, float $metersPerFix, int $fixes, float $lng = 85.3300, int $cadence = 15, int $startTs = 1000000): array
    {
        $positions = [];
        $lat = $startLat;
        for ($i = 0; $i < $fixes; $i++) {
            $positions[] = ['ts' => $startTs + $i * $cadence, 'lat' => $lat, 'lng' => $lng];
            $lat += $metersPerFix / 110540.0;
        }

        return $positions;
    }

    public function test_forward_travel_along_inbound_detects_inbound(): void
    {
        [$inbound, $outbound] = $this->sharedCorridorPolylines();
        // 75m per 15s fix = 5 m/s northbound for 10 minutes
        $positions = $this->drive(27.7010, 75.0, 40);

        $this->assertSame('inbound', $this->service->replay($positions, $inbound, $outbound));
    }

    public function test_forward_travel_along_outbound_detects_outbound(): void
    {
        [$inbound, $outbound] = $this->sharedCorridorPolylines();
        $positions = $this->drive(27.7300, -75.0, 40);

        $this->assertSame('outbound', $this->service->replay($positions, $inbound, $outbound));
    }

    public function test_stationary_bus_yields_no_direction(): void
    {
        [$inbound, $outbound] = $this->sharedCorridorPolylines();
        $positions = $this->drive(27.7100, 0.0, 40);

        $this->assertNull($this->service->replay($positions, $inbound, $outbound));
    }

    public function test_reversal_eventually_flips_direction(): void
    {
        [$inbound, $outbound] = $this->sharedCorridorPolylines();
        // 6 minutes northbound, then turn around and drive 6 minutes southbound
        $north = $this->drive(27.7050, 75.0, 24);
        $endLat = 27.7050 + 24 * 75.0 / 110540.0;
        $south = $this->drive($endLat, -75.0, 24, 85.3300, 15, 1000000 + 24 * 15);

        $this->assertSame('outbound', $this->service->replay(array_merge($north, $south), $inbound, $outbound));
    }

    public function test_gps_jitter_does_not_produce_false_direction(): void
    {
        [$inbound, $outbound] = $this->sharedCorridorPolylines();
        // dwell jitter: alternating +-8m noise around a fixed point
        $positions = [];
        for ($i = 0; $i < 40; $i++) {
            $positions[] = [
                'ts' => 1000000 + $i * 15,
                'lat' => 27.7100 + ($i % 2 === 0 ? 1 : -1) * 8.0 / 110540.0,
                'lng' => 85.3300 + ($i % 3 === 0 ? 1 : -1) * 6.0 / 95500.0,
            ];
        }

        $this->assertNull($this->service->replay($positions, $inbound, $outbound));
    }

    public function test_positions_on_inbound_only_section_detect_by_position(): void
    {
        [$inbound] = $this->sharedCorridorPolylines();
        // outbound road physically separate, 500m east — positions never project onto it
        $outbound = array_map(fn ($p) => [$p[0], $p[1] + 0.005], array_reverse($inbound));

        $positions = $this->drive(27.7010, 75.0, 40);

        $this->assertSame('inbound', $this->service->replay($positions, $inbound, $outbound));
    }

    public function test_backward_travel_on_single_visible_geometry_means_opposite_direction(): void
    {
        [$inbound] = $this->sharedCorridorPolylines();
        $outbound = array_map(fn ($p) => [$p[0], $p[1] + 0.005], array_reverse($inbound));

        // moving south along the inbound-only road = physically outbound
        $positions = $this->drive(27.7300, -75.0, 40);

        $this->assertSame('outbound', $this->service->replay($positions, $inbound, $outbound));
    }

    public function test_off_corridor_positions_yield_no_direction(): void
    {
        [$inbound, $outbound] = $this->sharedCorridorPolylines();
        // driving parallel but 300m away from both polylines (e.g. off-service)
        $positions = $this->drive(27.7010, 75.0, 40, 85.3330);

        $this->assertNull($this->service->replay($positions, $inbound, $outbound));
    }

    public function test_too_few_positions_yield_no_direction(): void
    {
        [$inbound, $outbound] = $this->sharedCorridorPolylines();
        $positions = $this->drive(27.7010, 75.0, 3);

        $this->assertNull($this->service->replay($positions, $inbound, $outbound));
    }
}
