<?php

namespace App\Models;

use App\Traits\HasMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bus extends Model
{
    use HasMedia, SoftDeletes;

    protected $fillable = ['name', 'bus_number', 'total_capacity', 'hwid', 'status', 'vehicle_type', 'merchant_id', 'latitude', 'longitude', 'route_id', 'active_fare_id', 'fleet_vehicle_id'];

    protected $appends = ['featured_image_url'];

    protected $casts = [
        'merchant_id' => 'integer',
        'route_id' => 'integer',
        'active_fare_id' => 'integer',
        'fleet_vehicle_id' => 'integer',
        'total_capacity' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    /** Buses backed by the live Hitee Fleets integration, rather than demo/simulator records. */
    public function scopeFleetBacked(Builder $query): Builder
    {
        return $query->whereNotNull('fleet_vehicle_id');
    }

    public function ongoingRides()
    {
        return $this->morphMany(Ride::class, 'reference')->where('status', 'ongoing');
    }

    public function getFeaturedImageUrlAttribute()
    {
        return $this->getFirstMediaUrl('featured', asset('assets/img/no_image.png'));
    }

    public function merchant()
    {
        return $this->belongsTo(User::class, 'merchant_id');
    }

    public function assignedStaff()
    {
        return $this->belongsToMany(User::class, 'bus_user', 'bus_id', 'user_id')->withTimestamps();
    }

    public function route()
    {
        return $this->belongsTo(Route::class);
    }

    /**
     * The vehicle class lookup row — keyed on the type string rather than
     * an id, so buses stay valid even if lookup rows are reseeded.
     */
    public function vehicleType()
    {
        return $this->belongsTo(VehicleType::class, 'vehicle_type', 'key');
    }

    public function locations()
    {
        return $this->hasMany(BusLocation::class);
    }

    public function currentPosition()
    {
        return $this->hasOne(BusLocation::class)->latestOfMany('recorded_at');
    }

    public function activeFare()
    {
        return $this->belongsTo(Fare::class, 'active_fare_id');
    }

    public function merchantIncomes()
    {
        return $this->morphMany(MerchantIncome::class, 'reference');
    }

    public function totalIncome()
    {
        return $this->merchantIncomes()->sum('amount');
    }
}
