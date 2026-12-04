<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalTransitRoute extends Model
{
    protected $fillable = [
        'source',
        'external_id',
        'slug',
        'name',
        'color',
        'mode',
        'operator_name',
        'is_loop',
        'distance_meters',
        'duration_mins',
        'directions',
        'stops',
        'payload_hash',
        'source_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'is_loop' => 'boolean',
            'directions' => 'array',
            'stops' => 'array',
            'source_updated_at' => 'datetime',
        ];
    }
}
