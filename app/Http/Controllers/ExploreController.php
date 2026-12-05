<?php

namespace App\Http\Controllers;

use App\Models\Parking;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ExploreController extends Controller
{
    /**
     * Public transit network explorer. Data endpoints are shared with the
     * signed-in transit map because their payloads are already public-safe
     * geography; this page only changes the chrome around them.
     */
    public function index(): View
    {
        return view('explore', [
            'embedded' => request()->boolean('embed'),
        ]);
    }

    /**
     * Public-safe parking directory for the explorer map. Only fields a
     * customer may see: never owner contact details, staff or money flows.
     */
    public function parkings()
    {
        $parkings = Cache::remember('explore-parkings', 300, function () {
            return Parking::query()
                ->where('status', 'opened')
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->with(['fees' => fn ($q) => $q->orderBy('order')])
                ->get()
                ->map(fn (Parking $p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'location' => $p->location,
                    'latitude' => (float) $p->latitude,
                    'longitude' => (float) $p->longitude,
                    'capacity' => $p->total_capacity,
                    'verified' => (bool) $p->is_hitee_verified,
                    'image' => $p->featured_image_url,
                    'fees' => $p->fees->map(fn ($f) => [
                        'title' => $f->title,
                        'subtitle' => $f->subtitle,
                        'price_rs' => $f->price_rs,
                    ])->values()->all(),
                ])
                ->values()
                ->all();
        });

        return response()->json(['parkings' => $parkings]);
    }
}
