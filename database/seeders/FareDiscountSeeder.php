<?php

namespace Database\Seeders;

use App\Models\FareDiscount;
use Illuminate\Database\Seeder;

class FareDiscountSeeder extends Seeder
{
    /**
     * Seed the regulatory discount policy. Wildcard rows (null vehicle_type)
     * apply to every vehicle class; exact-type rows can override them per
     * class — e.g. a 0% safa_tempo row opts tempos out entirely.
     */
    public function run(): void
    {
        $rules = [
            ['kyc_type' => 'student', 'vehicle_type' => null, 'percent' => 45],
            ['kyc_type' => 'old_age', 'vehicle_type' => null, 'percent' => 45],
        ];

        foreach ($rules as $rule) {
            FareDiscount::updateOrCreate(
                [
                    'kyc_type' => $rule['kyc_type'],
                    'vehicle_type' => $rule['vehicle_type'],
                    'effective_from' => '2026-01-01',
                ],
                [
                    'percent' => $rule['percent'],
                    'effective_to' => null,
                    'is_active' => true,
                ],
            );
        }
    }
}
