<?php

namespace App\Http\Controllers;

use App\Models\Stop;
use App\Services\Transit\RouteFinderService;
use Illuminate\Http\Request;

class RouteFinderController extends Controller
{
    public function index(Request $request, RouteFinderService $routeFinder)
    {
        // Validation applies only to an actual search submission — a fresh
        // page visit has no query keys and must render the empty form.
        $searchKeys = ['from', 'to', 'from_latitude', 'from_longitude', 'to_latitude', 'to_longitude'];
        if (collect($searchKeys)->contains(fn (string $key) => $request->query->has($key))) {
            $request->validate([
                'from' => 'required_without:from_latitude|nullable|integer|exists:stops,id',
                'to' => 'required_without:to_latitude|nullable|integer|exists:stops,id',
                'from_latitude' => 'required_with:from_longitude|nullable|numeric|between:-90,90',
                'from_longitude' => 'required_with:from_latitude|nullable|numeric|between:-180,180',
                'to_latitude' => 'required_with:to_longitude|nullable|numeric|between:-90,90',
                'to_longitude' => 'required_with:to_latitude|nullable|numeric|between:-180,180',
            ]);
        }

        $fromId = $request->integer('from') ?: null;
        $toId = $request->integer('to') ?: null;
        $input = [
            'from_stop_id' => $fromId,
            'to_stop_id' => $toId,
        ];
        foreach (['from', 'to'] as $prefix) {
            if ($request->filled($prefix.'_latitude') && $request->filled($prefix.'_longitude')) {
                $input[$prefix.'_latitude'] = $request->input($prefix.'_latitude');
                $input[$prefix.'_longitude'] = $request->input($prefix.'_longitude');
            }
        }

        $fromStop = $fromId ? Stop::find($fromId) : null;
        $toStop = $toId ? Stop::find($toId) : null;
        $from = $fromStop?->name ?? (isset($input['from_latitude']) ? 'Current location' : null);
        $to = $toStop?->name ?? (isset($input['to_latitude']) ? 'Destination location' : null);
        $options = collect();
        $error = null;
        $journey = null;

        if (($fromStop || isset($input['from_latitude'])) && ($toStop || isset($input['to_latitude']))) {
            try {
                $options = collect($routeFinder->plan($input));
            } catch (\InvalidArgumentException $exception) {
                $error = $exception->getMessage();
            }
        }

        if ($options->isNotEmpty()) {
            $first = $options->first();
            $legs = $first['legs'];
            $journey = [
                'from' => [
                    'type' => isset($input['from_latitude']) ? 'location' : 'stop',
                    'label' => isset($input['from_latitude'])
                        ? 'Your location ('.round((float) $input['from_latitude'], 5).', '.round((float) $input['from_longitude'], 5).')'
                        : $from,
                    'resolved' => $legs[0]['from_stop'] ?? null,
                    'walk' => $first['access']['distance_km'] ?? null,
                ],
                'to' => [
                    'type' => isset($input['to_latitude']) ? 'location' : 'stop',
                    'label' => isset($input['to_latitude'])
                        ? 'Destination location ('.round((float) $input['to_latitude'], 5).', '.round((float) $input['to_longitude'], 5).')'
                        : $to,
                    'resolved' => $legs[count($legs) - 1]['to_stop'] ?? null,
                    'walk' => $first['egress']['distance_km'] ?? null,
                ],
            ];
        }

        return view('modules.route_finder.index', compact('from', 'to', 'fromId', 'toId', 'options', 'error', 'journey'));
    }
}
