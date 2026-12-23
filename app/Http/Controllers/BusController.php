<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusRequest;
use App\Http\Requests\UpdateBusRequest;
use App\Models\Bus;
use App\Models\Ride;
use App\Models\Route;
use App\Models\Tap;
use App\Models\User;
use App\Models\VehicleType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Yajra\DataTables\Facades\DataTables;

class BusController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * Handles DataTable AJAX requests and initial page load.
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Bus::fleetBacked()->with(['merchant', 'route'])->latest();
            $typeLabels = VehicleType::pluck('label', 'key');

            // Limit buses to merchant's own if they are a merchant
            if (auth()->user()->hasRole('merchant')) {
                $query->where('merchant_id', auth()->id());
            } elseif (auth()->user()->hasRole('staff')) {
                $user = auth()->user();
                $query->where(function ($q) use ($user) {
                    $q->whereIn('merchant_id', $user->merchants->pluck('id'))
                        ->orWhereHas('assignedStaff', function ($sq) use ($user) {
                            $sq->where('user_id', $user->id);
                        });
                });
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('name', function ($row) {
                    return '<div class="d-flex align-items-center">
                                <img src="'.$row->featured_image_url.'" alt="Bus" class="rounded-circle me-2" style="width: 40px; height: 40px; object-fit: cover;">
                                <span>'.$row->name.'</span>
                            </div>';
                })
                ->addColumn('route_name', fn ($row) => $row->route->name ?? 'N/A')
                ->addColumn('vehicle_type_label', function ($row) use ($typeLabels) {
                    $label = $typeLabels[$row->vehicle_type] ?? ucfirst(str_replace('_', ' ', $row->vehicle_type ?? 'bus'));

                    return '<span class="badge bg-label-info">'.$label.'</span>';
                })
                ->editColumn('status', function ($row) {
                    $class = $row->status === 'active' ? 'bg-label-success' : 'bg-label-secondary';

                    return '<span class="badge '.$class.'">'.__('messages.'.$row->status).'</span>';
                })
                ->editColumn('created_at', function ($row) {
                    return formatDate($row->created_at);
                })
                ->addColumn('action', function ($row) {
                    $canEdit = auth()->user()->hasRole('super-admin', 'merchant', 'staff');
                    $canDelete = auth()->user()->hasRole('super-admin');

                    $actions = '<div class="d-flex justify-content-center">';
                    // View Button
                    $actions .= '<a href="'.route('buses.show', $row->id).'" class="btn btn-icon btn-sm btn-dark me-1" title="View"><i class="bx bx-show"></i></a>';

                    // Toggle Status
                    if ($canEdit) {
                        $icon = $row->status === 'active' ? 'bx-block' : 'bx-check-circle';
                        $btnClass = $row->status === 'active' ? 'btn-warning' : 'btn-success';
                        $title = $row->status === 'active' ? 'Deactivate' : 'Activate';

                        $actions .= '<form action="'.route('buses.toggle-status', $row->id).'" method="POST" style="display:inline-block">
                                        '.csrf_field().'
                                        <button type="submit" class="btn btn-icon btn-sm '.$btnClass.' me-1" title="'.$title.'"><i class="bx '.$icon.'"></i></button>
                                    </form>';
                    }

                    // Edit Button or Request Change
                    if (auth()->user()->hasRole('super-admin')) {
                        $actions .= '<a href="'.route('buses.edit', $row->id).'" class="btn btn-icon btn-sm btn-primary me-1" title="Edit"><i class="bx bx-edit-alt"></i></a>';
                    } elseif (auth()->user()->hasRole('merchant', 'staff')) {
                        $actions .= '<button type="button" class="btn btn-sm btn-outline-primary btn-request-change" data-id="'.$row->id.'" data-type="bus" title="Request Change">Request Change</button>';
                    }
                    // Delete Button
                    if ($canDelete) {
                        $actions .= '<form action="'.route('buses.destroy', $row->id).'" method="POST" style="display:inline-block">
                                        '.csrf_field().'
                                        '.method_field('DELETE').'
                                        <button type="submit" class="btn btn-icon btn-sm btn-danger delete-btn" title="Delete"><i class="bx bx-trash"></i></button>
                                    </form>';
                    }
                    $actions .= '</div>';

                    return $actions;
                })
                ->rawColumns(['name', 'vehicle_type_label', 'status', 'action'])
                ->make(true);
        }

        return view('modules.buses.index');
    }

    /**
     * Toggle the status of the bus.
     */
    public function toggleStatus(Bus $bus)
    {
        abort_unless($bus->fleet_vehicle_id, 404);
        $user = auth()->user();
        $isOwner = $user->hasRole('merchant') && $bus->merchant_id == $user->id;
        $isMerchantStaff = $user->hasRole('staff') && $user->merchants()->where('merchant_id', $bus->merchant_id)->exists();
        $isAssignedStaff = $user->hasRole('staff') && $bus->assignedStaff()->where('user_id', $user->id)->exists();
        $isSuperAdmin = $user->hasRole('super-admin');

        if (! $isOwner && ! $isMerchantStaff && ! $isAssignedStaff && ! $isSuperAdmin) {
            abort(403);
        }

        $bus->status = $bus->status === 'active' ? 'inactive' : 'active';
        $bus->save();

        return redirect()->back()->with('success', 'Bus status updated successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Bus $bus)
    {
        abort_unless($bus->fleet_vehicle_id, 404);
        $user = auth()->user();
        $isOwner = $user->hasRole('merchant') && $bus->merchant_id == $user->id;
        $isMerchantStaff = $user->hasRole('staff') && $user->merchants()->where('merchant_id', $bus->merchant_id)->exists();
        $isAssignedStaff = $user->hasRole('staff') && $bus->assignedStaff()->where('user_id', $user->id)->exists();
        $isSuperAdmin = $user->hasRole('super-admin');

        if (! $isOwner && ! $isMerchantStaff && ! $isAssignedStaff && ! $isSuperAdmin) {
            abort(403);
        }

        $bus->loadCount('ongoingRides');
        $bus->load(['currentPosition', 'route.stops']);

        return view('modules.buses.show', compact('bus'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Only super-admins can create buses usually
        if (! auth()->user()->hasRole('super-admin')) {
            abort(403);
        }

        $bus = new Bus;
        $merchants = User::whereHas('roles', function ($q) {
            $q->where('slug', 'merchant');
        })->get();
        $routes = Route::all();

        $vehicleTypes = VehicleType::orderBy('id')->get();

        return view('modules.buses.create', compact('bus', 'merchants', 'routes', 'vehicleTypes'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * Uses StoreBusRequest for validation.
     */
    public function store(StoreBusRequest $request)
    {
        // Only super-admins can store buses
        if (! auth()->user()->hasRole('super-admin')) {
            abort(403);
        }

        $bus = Bus::create($request->validated());

        // Handle Featured Image
        if ($request->hasFile('featured_image')) {
            $bus->addMedia($request->file('featured_image'), 'featured');
        }

        // Handle Gallery Images
        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $file) {
                $bus->addMedia($file, 'gallery');
            }
        }

        return redirect()->route('buses.index')->with('success', 'Bus created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Bus $bus)
    {
        abort_unless($bus->fleet_vehicle_id, 404);
        $user = auth()->user();
        $isOwner = $user->hasRole('merchant') && $bus->merchant_id == $user->id;
        $isMerchantStaff = $user->hasRole('staff') && $user->merchants()->where('merchant_id', $bus->merchant_id)->exists();
        $isAssignedStaff = $user->hasRole('staff') && $bus->assignedStaff()->where('user_id', $user->id)->exists();
        $isSuperAdmin = $user->hasRole('super-admin');

        if (! $isOwner && ! $isMerchantStaff && ! $isAssignedStaff && ! $isSuperAdmin) {
            abort(403);
        }

        $merchants = User::whereHas('roles', function ($q) {
            $q->where('slug', 'merchant');
        })->get();
        $routes = Route::all();

        $vehicleTypes = VehicleType::orderBy('id')->get();

        return view('modules.buses.edit', compact('bus', 'merchants', 'routes', 'vehicleTypes'));
    }

    /**
     * Update the specified resource in storage.
     *
     * Uses UpdateBusRequest for validation.
     */
    public function update(UpdateBusRequest $request, Bus $bus)
    {
        abort_unless($bus->fleet_vehicle_id, 404);
        $user = auth()->user();
        $isOwner = $user->hasRole('merchant') && $bus->merchant_id == $user->id;
        $isMerchantStaff = $user->hasRole('staff') && $user->merchants()->where('merchant_id', $bus->merchant_id)->exists();
        $isAssignedStaff = $user->hasRole('staff') && $bus->assignedStaff()->where('user_id', $user->id)->exists();
        $isSuperAdmin = $user->hasRole('super-admin');

        if (! $isOwner && ! $isMerchantStaff && ! $isAssignedStaff && ! $isSuperAdmin) {
            abort(403);
        }

        $data = [
            'name' => $request->name,
            'total_capacity' => $request->total_capacity,
            'status' => $request->status,
            'route_id' => $request->route_id,
        ];

        // Super-admin can update sensitive fields
        if (auth()->user()->hasRole('super-admin')) {
            $data['bus_number'] = $request->bus_number;
            $data['hwid'] = $request->hwid;
            $data['merchant_id'] = $request->merchant_id;
            $data['vehicle_type'] = $request->vehicle_type;
        }

        $typeChanged = array_key_exists('vehicle_type', $data)
            && $data['vehicle_type'] !== $bus->vehicle_type;

        $bus->update($data);

        // Reclassification changes what route-finder legs report and which
        // discounts apply, and the transit cache is a snapshot — rebuild it
        // so the change reaches riders without waiting for the next deploy.
        if ($typeChanged) {
            try {
                Artisan::call('transit:refresh-route-cache');
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        // Handle Featured Image
        if ($request->hasFile('featured_image')) {
            $bus->clearMediaCollection('featured');
            $bus->addMedia($request->file('featured_image'), 'featured');
        }

        // Handle Gallery Images
        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $file) {
                $bus->addMedia($file, 'gallery');
            }
        }

        return redirect()->route('buses.index')->with('success', 'Bus updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Bus $bus)
    {
        abort_unless($bus->fleet_vehicle_id, 404);
        if (! auth()->user()->hasRole('super-admin')) {
            abort(403);
        }

        $hasRides = Ride::where('reference_type', Bus::class)->where('reference_id', $bus->id)->exists();
        $hasTaps = Tap::where('reference_type', Bus::class)->where('reference_id', $bus->id)->exists();

        if ($hasRides || $hasTaps || $bus->merchantIncomes()->exists()) {
            return redirect()->back()->with('error', 'Cannot delete bus because it has associated transaction history or active rides.');
        }

        $bus->delete();

        return redirect()->route('buses.index')->with('success', 'Bus deleted successfully.');
    }

    /**
     * Trigger location update for all active buses (Admin Testing Only)
     */
    public function updateAllLocations(Request $request)
    {
        if (! auth()->user()->hasRole('super-admin')) {
            abort(403);
        }

        $params = [];
        if ($request->has('bus_id')) {
            $params['--bus_id'] = $request->bus_id;
        }

        Artisan::call('bus:update-locations', $params);

        return redirect()->back()->with('success', 'Bus locations updated successfully.');
    }
}
