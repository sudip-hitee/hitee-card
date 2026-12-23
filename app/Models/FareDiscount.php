<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Regulatory discount policy as data.
 *
 * Key-matched (not foreign-keyed) on two dimensions:
 *  - kyc_type matches kyc_verifications.kyc_type enum values. It cannot be a
 *    real FK because that column is an enum, not a table.
 *  - vehicle_type matches vehicle_types.key / buses.vehicle_type. NULL is the
 *    wildcard applying to every vehicle type.
 *
 * Resolution rule: an exact vehicle-type row beats the NULL wildcard, so a
 * 0% row for e.g. safa_tempo opts that class out of a broader discount.
 * No row at all means no discount.
 */
class FareDiscount extends Model
{
    protected $fillable = [
        'kyc_type',
        'vehicle_type',
        'percent',
        'effective_from',
        'effective_to',
        'is_active',
    ];

    protected $casts = [
        'percent' => 'integer',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'is_active' => 'boolean',
    ];

    public function scopeCurrentlyEffective(Builder $query, ?Carbon $at = null): Builder
    {
        $at ??= now();

        return $query->where('is_active', true)
            ->whereDate('effective_from', '<=', $at)
            ->where(fn (Builder $q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $at));
    }

    /**
     * Resolve the discount percent for a rider category on a vehicle type.
     * Exact vehicle-type rows win over the NULL wildcard; ties break toward
     * the most recent effective_from. Returns 0 when no rule matches, and
     * always 0 when the vehicle class is flagged not discount-eligible.
     */
    public static function percentFor(string $kycType, ?string $vehicleType, ?Carbon $at = null): int
    {
        if (! static::vehicleTypeDiscountEligible($vehicleType)) {
            return 0;
        }

        $rows = static::currentlyEffective($at)
            ->where('kyc_type', $kycType)
            ->where(fn (Builder $q) => $q->whereNull('vehicle_type')->orWhere('vehicle_type', $vehicleType))
            ->orderByRaw('vehicle_type is null') // exact match first, wildcard last
            ->orderByDesc('effective_from')
            ->get();

        return (int) ($rows->first()?->percent ?? 0);
    }

    /**
     * In-memory variant for batch resolution (route finder): the same
     * precedence logic applied to a pre-loaded row collection.
     *
     * @param  Collection<int, FareDiscount>  $rows
     */
    public static function percentForRows($rows, string $kycType, ?string $vehicleType): int
    {
        if (! static::vehicleTypeDiscountEligible($vehicleType)) {
            return 0;
        }

        $match = $rows
            ->where('kyc_type', $kycType)
            ->filter(fn ($row) => $row->vehicle_type === null || $row->vehicle_type === $vehicleType)
            ->sortBy([
                fn ($a, $b) => ($a->vehicle_type === null ? 1 : 0) <=> ($b->vehicle_type === null ? 1 : 0),
                fn ($a, $b) => strcmp((string) $b->effective_from, (string) $a->effective_from),
            ])
            ->first();

        return (int) ($match?->percent ?? 0);
    }

    /**
     * Master switch per vehicle class. Unknown types default to eligible —
     * opt-out is a deliberate admin decision, not a data-gap accident.
     */
    public static function vehicleTypeDiscountEligible(?string $vehicleType): bool
    {
        if ($vehicleType === null) {
            return true;
        }

        $eligible = VehicleType::where('key', $vehicleType)->value('discount_eligible');

        return $eligible === null ? true : (bool) $eligible;
    }

    /**
     * Apply the discount for a category/vehicle pair to a base amount,
     * rounded to the nearest rupee.
     */
    public static function apply(float $amount, string $kycType, ?string $vehicleType, ?Carbon $at = null): float
    {
        $percent = static::percentFor($kycType, $vehicleType, $at);
        if ($percent <= 0) {
            return $amount;
        }

        return round($amount * (100 - $percent) / 100);
    }
}
