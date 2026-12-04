<?php

namespace App\Http\Controllers\Api\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Services\RoutePathService;
use Illuminate\Http\Request;

/**
 * @group MerchantApi 
 * @subgroup Bus
 */
class BusController extends Controller
{
    /**
     * List Merchant Buses
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Get buses owned by this merchant OR where this user is assigned staff 
        // OR buses belonging to merchants where this user is staff
        $query = Bus::query()
            ->with(['route', 'currentPosition']);

        $query->where(function($q) use ($user) {
            $q->where('merchant_id', $user->id)
              ->orWhereHas('assignedStaff', function($sq) use ($user) {
                  $sq->where('user_id', $user->id);
              })
              ->orWhereIn('merchant_id', $user->merchants->pluck('id'));
        });

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('bus_number', 'like', "%{$request->search}%");
            });
        }

        if ($request->filled('route_id')) {
            $query->where('route_id', $request->route_id);
        }

        $buses = $query->get()->map(function($bus) {
            $isMoving = false;
            if ($bus->currentPosition) {
                $isMoving = $bus->currentPosition->speed > 0 && 
                            $bus->currentPosition->recorded_at && 
                            $bus->currentPosition->recorded_at->diffInMinutes(now()) < 5;
            }

            return [
                'id' => $bus->id,
                'name' => $bus->name,
                'bus_number' => $bus->bus_number,
                'status' => $bus->status,
                'is_moving' => $isMoving,
                'route' => $bus->route ? [
                    'id' => $bus->route->id,
                    'name' => $bus->route->name
                ] : null,
                'current_position' => $bus->currentPosition ? [
                    'latitude' => $bus->currentPosition->latitude,
                    'longitude' => $bus->currentPosition->longitude,
                    'heading' => $bus->currentPosition->heading,
                    'speed' => $bus->currentPosition->speed,
                    'recorded_at' => $bus->currentPosition->recorded_at->toDateTimeString()
                ] : null,
                'image_url' => $bus->featured_image_url
            ];
        });

        if ($request->has('is_moving')) {
            $isMovingFilter = filter_var($request->is_moving, FILTER_VALIDATE_BOOLEAN);
            $buses = $buses->filter(fn($b) => $b['is_moving'] === $isMovingFilter)->values();
        }

        return apiResponse(true, 'Buses fetched successfully', $buses);
    }

    /**
     * Show Bus Details
     *
     * route.path is the road-following path through the ordered stops when OSRM
     * is available; path.source is 'straight_line' when it is not. Pass
     * include_path=0 when polling only the live position.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $bus = Bus::with([
            'route.stops', 
            'currentPosition', 
            'activeFare.matrices.fromStop',
            'activeFare.matrices.toStop'
        ])->withCount('ongoingRides')->findOrFail($id);

        $isOwner = $bus->merchant_id === $user->id;
        $isMerchantStaff = $user->merchants()->where('merchant_id', $bus->merchant_id)->exists();
        $isAssignedStaff = $bus->assignedStaff()->where('user_id', $user->id)->exists();

        if (!$isOwner && !$isMerchantStaff && !$isAssignedStaff) {
            return apiResponse(false, 'You do not have permission to view this bus', null, 403);
        }

        $includePath = $request->boolean('include_path', true);
        $routePathService = app(RoutePathService::class);
        $routePath = $includePath && $bus->route ? $routePathService->forStops($bus->route->stops) : null;

        $data = [
            'id'          => $bus->id,
            'name'        => $bus->name,
            'bus_number'  => $bus->bus_number,
            'total_capacity' => (int) $bus->total_capacity,
            'current_occupancy' => (int) $bus->ongoing_rides_count,
            'status'      => $bus->status,
            'latitude'    => $bus->latitude,
            'longitude'   => $bus->longitude,
            'image_url'   => $bus->featured_image_url,
            'route'       => $bus->route ? [
                'id'        => $bus->route->id,
                'name'      => $bus->route->name,
                'direction' => $bus->route->direction,
                'stops'     => $bus->route->stops->map(fn($s) => [
                    'id'        => $s->id,
                    'name'      => $s->stop_name,
                    'latitude'  => $s->latitude,
                    'longitude' => $s->longitude,
                    'order'     => $s->order,
                ]),
                'path'      => $routePath ? $routePathService->apiPayload($routePath) : null,
            ] : null,
            'current_position' => $bus->currentPosition ? [
                'latitude' => $bus->currentPosition->latitude,
                'longitude' => $bus->currentPosition->longitude,
                'heading' => $bus->currentPosition->heading,
                'speed' => $bus->currentPosition->speed,
                'approximate' => (bool) $bus->currentPosition->is_approximate,
                'recorded_at' => $bus->currentPosition->recorded_at->toDateTimeString()
            ] : null,
            'active_fare' => $bus->activeFare ? [
                'id'             => $bus->activeFare->id,
                'name'           => $bus->activeFare->name,
                'effective_from' => $bus->activeFare->effective_from,
                'matrix'         => $bus->activeFare->matrices->map(fn($m) => [
                    'from'   => $m->fromStop?->stop_name,
                    'to'     => $m->toStop?->stop_name,
                    'amount' => (float) $m->amount,
                ]),
            ] : null,
        ];

        return apiResponse(true, 'Bus details fetched successfully', $data);
    }
}
