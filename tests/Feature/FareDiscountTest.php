<?php

namespace Tests\Feature;

use App\Models\FareDiscount;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FareDiscountTest extends TestCase
{
    use RefreshDatabase;

    private function seedTypes(): void
    {
        VehicleType::create(['key' => 'bus', 'label' => 'City Bus', 'supports_nfc' => true, 'discount_eligible' => true]);
        VehicleType::create(['key' => 'safa_tempo', 'label' => 'Safa Tempo', 'supports_nfc' => true, 'discount_eligible' => false]);
    }

    public function test_wildcard_rule_applies_to_any_vehicle_type(): void
    {
        $this->seedTypes();
        FareDiscount::create([
            'kyc_type' => 'student', 'vehicle_type' => null, 'percent' => 45,
            'effective_from' => '2026-01-01', 'is_active' => true,
        ]);

        $this->assertEquals(45, FareDiscount::percentFor('student', 'bus'));
        $this->assertEquals(45, FareDiscount::percentFor('student', 'microbus'));
    }

    public function test_exact_vehicle_row_beats_wildcard(): void
    {
        $this->seedTypes();
        FareDiscount::create([
            'kyc_type' => 'student', 'vehicle_type' => null, 'percent' => 45,
            'effective_from' => '2026-01-01', 'is_active' => true,
        ]);
        FareDiscount::create([
            'kyc_type' => 'student', 'vehicle_type' => 'microbus', 'percent' => 25,
            'effective_from' => '2026-01-01', 'is_active' => true,
        ]);

        $this->assertEquals(25, FareDiscount::percentFor('student', 'microbus'));
        $this->assertEquals(45, FareDiscount::percentFor('student', 'bus'));
    }

    public function test_vehicle_type_opt_out_flag_zeroes_discount(): void
    {
        $this->seedTypes();
        FareDiscount::create([
            'kyc_type' => 'student', 'vehicle_type' => null, 'percent' => 45,
            'effective_from' => '2026-01-01', 'is_active' => true,
        ]);

        // safa_tempo is seeded discount_eligible=false — wildcard 45% must not apply.
        $this->assertEquals(0, FareDiscount::percentFor('student', 'safa_tempo'));
    }

    public function test_no_rule_means_no_discount(): void
    {
        $this->seedTypes();

        $this->assertEquals(0, FareDiscount::percentFor('tourist', 'bus'));
        $this->assertEquals(0, FareDiscount::percentFor('standard', 'bus'));
    }

    public function test_inactive_and_expired_rules_are_ignored(): void
    {
        $this->seedTypes();
        FareDiscount::create([
            'kyc_type' => 'student', 'vehicle_type' => null, 'percent' => 45,
            'effective_from' => '2026-01-01', 'is_active' => false,
        ]);
        FareDiscount::create([
            'kyc_type' => 'old_age', 'vehicle_type' => null, 'percent' => 45,
            'effective_from' => '2020-01-01', 'effective_to' => '2020-12-31', 'is_active' => true,
        ]);
        FareDiscount::create([
            'kyc_type' => 'tourist', 'vehicle_type' => null, 'percent' => 10,
            'effective_from' => now()->addYear()->toDateString(), 'is_active' => true,
        ]);

        $this->assertEquals(0, FareDiscount::percentFor('student', 'bus'));
        $this->assertEquals(0, FareDiscount::percentFor('old_age', 'bus'));
        $this->assertEquals(0, FareDiscount::percentFor('tourist', 'bus'));
    }

    public function test_apply_rounds_discounted_amount(): void
    {
        $this->seedTypes();
        FareDiscount::create([
            'kyc_type' => 'student', 'vehicle_type' => null, 'percent' => 45,
            'effective_from' => '2026-01-01', 'is_active' => true,
        ]);

        // 25 × 0.55 = 13.75 → 14
        $this->assertEquals(14.0, FareDiscount::apply(25.0, 'student', 'bus'));
        // Full fare when nothing matches
        $this->assertEquals(25.0, FareDiscount::apply(25.0, 'standard', 'bus'));
    }

    public function test_percent_for_rows_matches_query_resolution(): void
    {
        $this->seedTypes();
        FareDiscount::create([
            'kyc_type' => 'student', 'vehicle_type' => null, 'percent' => 45,
            'effective_from' => '2026-01-01', 'is_active' => true,
        ]);
        FareDiscount::create([
            'kyc_type' => 'student', 'vehicle_type' => 'microbus', 'percent' => 25,
            'effective_from' => '2026-01-01', 'is_active' => true,
        ]);

        $rows = FareDiscount::currentlyEffective()->get();

        $this->assertEquals(45, FareDiscount::percentForRows($rows, 'student', 'bus'));
        $this->assertEquals(25, FareDiscount::percentForRows($rows, 'student', 'microbus'));
        $this->assertEquals(0, FareDiscount::percentForRows($rows, 'student', 'safa_tempo'));
        $this->assertEquals(0, FareDiscount::percentForRows($rows, 'standard', 'bus'));
    }
}
