<?php

namespace App\Http\Controllers;

use App\Models\Stop;
use App\Services\Transit\RouteFinderService;
use Illuminate\Http\Request;

class RouteFinderController extends Controller
{
    public function index(Request $request, RouteFinderService $routeFinder)
    {
        $fromId = $request->integer('from') ?: null;
        $toId = $request->integer('to') ?: null;

        $fromStop = $fromId ? Stop::find($fromId) : null;
        $toStop = $toId ? Stop::find($toId) : null;
        $from = $fromStop?->name;
        $to = $toStop?->name;
        $options = collect();

        if ($fromStop && $toStop && $fromId !== $toId) {
            $options = collect($routeFinder->find($fromId, $toId));
        }

        return view('modules.route_finder.index', compact('from', 'to', 'fromId', 'toId', 'options'));
    }
}
