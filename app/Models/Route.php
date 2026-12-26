<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Route extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'description', 'direction', 'pair_route_id'];

    public function stops()
    {
        return $this->hasMany(RouteStop::class)->orderBy('order');
    }

    public function pair()
    {
        return $this->belongsTo(Route::class, 'pair_route_id');
    }

    /**
     * The opposite-direction half of this shuttle service. An explicit
     * pair_route_id wins; otherwise fall back to the catalog convention of
     * matching "<base> (Going)" with "<base> (Return)". Null for circular
     * routes and unmatched names.
     */
    public function resolvedPair(): ?Route
    {
        if ($this->pair_route_id) {
            return $this->pair;
        }

        if ($this->direction === 'circular') {
            return null;
        }

        if (! preg_match('/^(.*)\((Going|Return)\)\s*$/', (string) $this->name, $m)) {
            return null;
        }

        $base = trim($m[1]);
        $suffix = $this->direction === 'inbound' ? '(Return)' : '(Going)';
        $opposite = $this->direction === 'inbound' ? 'outbound' : 'inbound';

        return static::where('direction', $opposite)
            ->where('name', $base.' '.$suffix)
            ->first();
    }

    public function fares()
    {
        return $this->hasMany(Fare::class);
    }

    public function buses()
    {
        return $this->hasMany(Bus::class);
    }
}
