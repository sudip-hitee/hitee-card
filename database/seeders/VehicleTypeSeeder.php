<?php

namespace Database\Seeders;

use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class VehicleTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            ['key' => 'bus', 'label' => 'City Bus', 'supports_nfc' => true, 'discount_eligible' => true],
            ['key' => 'microbus', 'label' => 'Microbus', 'supports_nfc' => true, 'discount_eligible' => true],
            ['key' => 'safa_tempo', 'label' => 'Safa Tempo', 'supports_nfc' => true, 'discount_eligible' => false],
        ];

        foreach ($types as $type) {
            VehicleType::updateOrCreate(['key' => $type['key']], $type);
        }
    }
}
