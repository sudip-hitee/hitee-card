<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Place search via a self-hosted Nominatim geocoder.
 *
 * Returns an empty array when the backend is unconfigured or unreachable —
 * callers must keep working with stop-only suggestions in that case.
 */
class GeocodingService
{
    /**
     * Forward place search, normalized for autocomplete responses.
     *
     * @return array<int, array{osm_type: string|null, osm_id: int|null, name: string, display_name: string, latitude: float, longitude: float, category: string|null, type: string|null}>
     */
    public function searchPlaces(string $query, int $limit = 5): array
    {
        $query = trim($query);
        $baseUrl = rtrim((string) config('services.nominatim.base_url', ''), '/');
        if ($query === '' || $baseUrl === '') {
            return [];
        }

        $cacheKey = 'geocode:'.md5(mb_strtolower($query)).':'.$limit;
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = Http::timeout((float) config('services.nominatim.timeout', 3))
                ->acceptJson()
                ->get($baseUrl.'/search', [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'limit' => $limit,
                ]);
        } catch (\Throwable) {
            return [];
        }

        if (! $response->successful()) {
            return [];
        }

        $places = collect($response->json() ?? [])->map(fn (array $place) => [
            'osm_type' => $place['osm_type'] ?? null,
            'osm_id' => isset($place['osm_id']) ? (int) $place['osm_id'] : null,
            'name' => (string) ($place['name'] ?? $place['display_name'] ?? ''),
            'display_name' => (string) ($place['display_name'] ?? ''),
            'latitude' => (float) ($place['lat'] ?? 0),
            'longitude' => (float) ($place['lon'] ?? 0),
            'category' => $place['category'] ?? null,
            'type' => $place['type'] ?? null,
        ])->filter(fn (array $place) => $place['name'] !== '' && $place['latitude'] !== 0.0)->values()->all();

        Cache::put($cacheKey, $places, (int) config('services.nominatim.cache_ttl', 600));

        return $places;
    }
}
