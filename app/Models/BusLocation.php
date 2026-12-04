<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusLocation extends Model
{
    protected $fillable = [
        'bus_id',
        'fleet_position_id',
        'latitude',
        'longitude',
        'heading',
        'speed',
        'is_approximate',
        'recorded_at'
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'is_approximate' => 'boolean',
    ];

    public function bus()
    {
        return $this->belongsTo(Bus::class);
    }
}
