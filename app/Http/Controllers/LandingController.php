<?php

namespace App\Http\Controllers;

use App\Models\Bus;
use App\Models\ExternalTransitRoute;
use App\Models\ExternalTransitStop;
use App\Models\Route;
use App\Models\Stop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class LandingController extends Controller
{
    /**
     * Public landing page. Signed-in users go straight to their dashboard.
     */
    public function index(): View|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        $stats = Cache::remember('landing-stats', 300, function () {
            return [
                'routes' => Route::query()->count() + ExternalTransitRoute::query()->count(),
                'stops' => Stop::query()->count() + ExternalTransitStop::query()->count(),
                'buses_online' => Bus::query()->whereNotNull('fleet_vehicle_id')->whereNotNull('latitude')->count(),
                'districts' => 6,
            ];
        });

        return view('landing', compact('stats'));
    }
}
