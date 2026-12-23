<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VehicleType extends Model
{
    protected $fillable = ['key', 'label', 'supports_nfc', 'discount_eligible'];

    protected $casts = [
        'supports_nfc' => 'boolean',
        'discount_eligible' => 'boolean',
    ];
}
