<?php

namespace App\Http\Controllers;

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
}
