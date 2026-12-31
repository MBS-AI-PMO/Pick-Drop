<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Models\User;
use App\Support\AppPagination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = Vehicle::with(['category', 'driver']);
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('license_plate', 'like', "%{$search}%")
                      ->orWhere('route_id', 'like', "%{$search}%");
                });
            }

            if ($request->filled('status') && $request->status !== 'all') {
                $query->where('status', $request->status);
            }

            $vehicles = $query->paginate(AppPagination::PER_PAGE)->withQueryString();

            // Vehicle types with capacity
            $types = VehicleCategory::query()
                ->orderBy('vehicle_type')
                ->orderBy('passenger_capacity')
                ->orderBy('vehicle_name')
                ->get(['id', 'vehicle_name', 'vehicle_type', 'passenger_capacity']);

            // Drivers
$assignedDriverIds = Vehicle::whereNotNull('driver_id')
    ->pluck('driver_id');

$drivers = User::where('role', 'driver')
    ->where(function ($query) use ($assignedDriverIds) {
        $query->whereNotIn('id', $assignedDriverIds)
              ->orWhereHas('vehicle');
    })
    ->get();
            // Drivers who are not yet attached to any vehicle (for the Assign Driver form)
            $availableDrivers = User::where('role', 'driver')
                ->whereNotIn('id', $assignedDriverIds)
                ->orderBy('name')
                ->get(['id', 'name']);

            return view('pickdrop.vehicles.index', compact('vehicles', 'types', 'drivers', 'availableDrivers'));
        } catch (\Throwable $e) {
            Log::error('Failed to load vehicles index', [
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', 'Failed to load vehicles: ' . friendly_error($e));
        }
    }
    public function assignDriver(Request $request, Vehicle $vehicle)
    {
        $request->validate([
            'driver_id' => 'required|exists:users,id',
        ]);

        try {
            if ($vehicle->driver_id) {
                return back()->with('error', 'This vehicle already has a driver. Unassign the current driver first.');
            }

            if (strcasecmp((string) $vehicle->status, 'Maintenance') === 0) {
                return back()->with('error', 'Cannot assign a driver to a vehicle under maintenance.');
            }

            $driver = User::where('id', $request->driver_id)->where('role', 'driver')->first();
            if (! $driver) {
                return back()->with('error', 'Selected user is not a driver.');
            }

            if (Vehicle::where('driver_id', $driver->id)->exists()) {
                return back()->with('error', 'This driver is already assigned to another vehicle.');
            }

            $vehicle->update(['driver_id' => $driver->id]);

            return redirect()->route('vehicles.index')
                ->with('success', "{$driver->name} assigned to {$vehicle->name}.");
        } catch (\Throwable $e) {
            Log::error('Failed to assign driver', [
                'vehicle_id' => $vehicle->id,
                'error'      => $e->getMessage(),
            ]);

            return back()->with('error', 'Unable to assign driver.');
        }
    }

    public function unassign(Vehicle $vehicle)
{
    try {

        $vehicle->update([
            'driver_id' => null,
        ]);

        return redirect()->route('vehicles.index')
            ->with('success', 'Driver unassigned successfully.');

    } catch (\Throwable $e) {

        return redirect()->back()
            ->with('error', 'Unable to unassign driver.');

    }
}

    public function store(Request $request)
    {
        $request->validate([
            'name'              => 'required|string|max:255',
            'license_plate'     => 'required|string|max:255',
            'vehicle_type_id'    => 'nullable|exists:vehicle_categories,id',
            'driver_id'         => 'nullable|exists:users,id',
            'route_id'          => 'nullable|string',
            'status'            => 'nullable|string',
        ]);
        
        try {
            if ($request->filled('driver_id')) {

    $alreadyAssigned = Vehicle::where('driver_id', $request->driver_id)->exists();

    if ($alreadyAssigned) {
        return redirect()->back()
            ->withInput()
            ->with('error', 'This driver is already assigned to another vehicle.');
    }
}
if ($request->status == 'Maintenance' && $request->filled('driver_id')) {
    return back()->withInput()->with('error', 'Cannot assign a driver to a vehicle under maintenance.');
}
            Vehicle::create([
                'name' => $request->string('name'),
                'license_plate' => $request->string('license_plate'),
                // Frontend sends vehicle_type_id, DB column is vehicle_category_id
                'vehicle_category_id' => $request->input('vehicle_type_id'),
                'driver_id' => $request->input('driver_id'),
                'route_id' => $request->input('route_id'),
                'status' => $request->input('status', 'Active'),
            ]);

            return redirect()->route('vehicles.index')->with('success', 'Vehicle added successfully!');
        } catch (\Throwable $e) {
            Log::error('Failed to create vehicle', [
                'name'  => $request->name,
                'plate' => $request->license_plate,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to create vehicle: ' . friendly_error($e));
        }
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $request->validate([
            'name'              => 'required|string|max:255',
            'license_plate'     => 'required|string|max:255',
            'vehicle_type_id'    => 'nullable|exists:vehicle_categories,id',
            'driver_id'         => 'nullable|exists:users,id',
            'route_id'          => 'nullable|string',
            'status'            => 'nullable|string',
        ]);

        try {
            if ($request->filled('driver_id')) {

    $alreadyAssigned = Vehicle::where('driver_id', $request->driver_id)
        ->where('id', '!=', $vehicle->id)
        ->exists();

    if ($alreadyAssigned) {
        return redirect()->back()
            ->withInput()
            ->with('error', 'This driver is already assigned to another vehicle.');
    }
}
if ($request->status == 'Maintenance' && $request->filled('driver_id')) {
    return back()->withInput()->with('error', 'Cannot assign a driver to a vehicle under maintenance.');
}
            $vehicle->update([
                'name' => $request->string('name'),
                'license_plate' => $request->string('license_plate'),
                // Frontend sends vehicle_type_id, DB column is vehicle_category_id
                'vehicle_category_id' => $request->input('vehicle_type_id'),
                'driver_id' => $request->input('driver_id'),
                'route_id' => $request->input('route_id'),
                'status' => $request->input('status', 'Active'),
            ]);

            return redirect()->route('vehicles.index')->with('success', 'Vehicle updated successfully!');
        } catch (\Throwable $e) {
            Log::error('Failed to update vehicle', [
                'vehicle_id' => $vehicle->id,
                'error'      => $e->getMessage(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to update vehicle: ' . friendly_error($e));
        }
    }

    public function destroy(Vehicle $vehicle)
    {
        try {
            $vehicle->delete();
            return redirect()->route('vehicles.index')->with('success', 'Vehicle deleted successfully!');
        } catch (\Throwable $e) {
            Log::error('Failed to delete vehicle', [
                'vehicle_id' => $vehicle->id,
                'error'      => $e->getMessage(),
            ]);

            return redirect()->route('vehicles.index')->with('error', 'Failed to delete vehicle: ' . friendly_error($e));
        }
    }
}
