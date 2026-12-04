<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalTransitStop extends Model
{
    protected $fillable = [
        'source',
        'external_id',
        'name',
        'slug',
        'latitude',
        'longitude',
        'type',
        'source_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'source_updated_at' => 'datetime',
        ];
    }
}
