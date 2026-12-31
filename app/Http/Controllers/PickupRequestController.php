<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\PickupRequest;
use App\Support\AppPagination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PickupRequestController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = PickupRequest::with(['parent', 'student', 'city', 'area', 'dropArea', 'driver', 'vehicle', 'latestInvoice'])
                ->latest();

            if ($request->input('status') === 'in_progress') {
                $query->whereIn('status', ['accepted', 'picked_up', 'dropped']);
            } elseif ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('type')) {
                $query->where('type', $request->type);
            }

            if ($request->filled('city_id')) {
                $query->where('city_id', $request->integer('city_id'));
            }

            if ($request->filled('trip_mode')) {
                $mode = strtolower((string) $request->trip_mode);
                if ($mode === PickupRequest::TRIP_ONE_WAY) {
                    $query->where('round_trip', false);
                } elseif ($mode === PickupRequest::TRIP_ROUND) {
                    $query->where(function ($inner) {
                        $inner->whereNull('round_trip')->orWhere('round_trip', true);
                    });
                }
            }

            if ($request->filled('search')) {
                $search = trim((string) $request->search);
                $query->where(function ($q) use ($search) {
                    $q->where('pickup_point', 'like', "%{$search}%")
                        ->orWhere('drop_point', 'like', "%{$search}%")
                        ->orWhereHas('parent', function ($uq) use ($search) {
                            $uq->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        })
                        ->orWhereHas('student', function ($sq) use ($search) {
                            $sq->where('name', 'like', "%{$search}%");
                        });
                });
            }

            $requests = $query->paginate(AppPagination::PER_PAGE)->withQueryString();
            $cities = City::query()->orderBy('name')->get(['id', 'name']);
            $counts = [
                'all' => PickupRequest::count(),
                'pending' => PickupRequest::where('status', 'pending')->count(),
                'accepted' => PickupRequest::whereIn('status', ['accepted', 'picked_up', 'dropped'])->count(),
                'completed' => PickupRequest::where('status', 'completed')->count(),
                'cleared' => PickupRequest::onlyTrashed()->count(),
            ];

            return view('pickdrop.pickup-requests.index', compact('requests', 'cities', 'counts'));
        } catch (\Throwable $e) {
            Log::error('Failed to load pickup requests', [
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', 'Failed to load pickup requests: ' . friendly_error($e));
        }
    }

    public function show(PickupRequest $pickupRequest)
    {
        $pickupRequest->load([
            'parent',
            'student.city',
            'student.pickupArea',
            'city',
            'area',
            'dropArea',
            'driver',
            'vehicle.category',
            'latestInvoice.items',
            'latestInvoice.payments',
            'attendances',
            'payrollBills',
            'ratings.fromUser',
            'issues.user',
            'stops.area',
            'replacements.originalDriver',
            'replacements.replacementDriver',
        ]);

        $eligibleDrivers = $pickupRequest->status === 'pending' && !$pickupRequest->driver_id
            ? app(\App\Services\PickupRequestMatchingService::class)->eligibleDrivers($pickupRequest)
            : collect();

        $canAssignCover = $pickupRequest->driver_id
            && !in_array($pickupRequest->status, ['cancelled', 'completed'], true);

        $coverDrivers = $canAssignCover
            ? app(\App\Services\PickupRequestMatchingService::class)
                ->eligibleDrivers($pickupRequest)
                ->where('id', '!=', (int) $pickupRequest->driver_id)
                ->values()
            : collect();

        $liveDriver = app(\App\Services\CoverService::class)->driverForDate($pickupRequest)
            ?: $pickupRequest->driver;

        return view('pickdrop.pickup-requests.show', [
            'requestItem' => $pickupRequest,
            'eligibleDrivers' => $eligibleDrivers,
            'coverDrivers' => $coverDrivers,
            'canAssignCover' => $canAssignCover,
            'liveDriver' => $liveDriver,
        ]);
    }

    public function markDriverPaid(PickupRequest $pickupRequest)
    {
        if (!$pickupRequest->driver_id) {
            return redirect()
                ->route('pickup-requests.show', $pickupRequest)
                ->with('error', 'Assign a driver before recording a payout.');
        }

        if (!$pickupRequest->isShiftPaid()) {
            return redirect()
                ->route('pickup-requests.show', $pickupRequest)
                ->with('error', 'Pay the driver only after the customer advance payment is confirmed.');
        }

        $pickupRequest->update([
            'driver_payout_status' => PickupRequest::DRIVER_PAYOUT_PAID,
            'driver_payout_paid_at' => now(),
        ]);

        if ($pickupRequest->driver_id) {
            app(\App\Services\AppNotificationService::class)->notify(
                (int) $pickupRequest->driver_id,
                'driver_payout_paid',
                'Monthly payout sent',
                sprintf(
                    'PickDrop paid your month-end rate for request #%d.',
                    $pickupRequest->id
                ),
                ['pickup_request_id' => $pickupRequest->id]
            );
        }

        return redirect()
            ->route('pickup-requests.show', $pickupRequest)
            ->with('success', 'Driver month-end payout marked as paid.');
    }

    public function assignDriver(Request $request, PickupRequest $pickupRequest)
    {
        $validated = $request->validate([
            'driver_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $driver = \App\Models\User::query()->findOrFail($validated['driver_id']);

        try {
            app(\App\Services\PickupRequestAssignmentService::class)
                ->assign($pickupRequest, $driver, 'admin');
        } catch (\RuntimeException $e) {
            return redirect()
                ->route('pickup-requests.show', $pickupRequest)
                ->with('error', friendly_error($e));
        }

        return redirect()
            ->route('pickup-requests.show', $pickupRequest)
            ->with('success', 'Driver assigned. Advance invoice created.');
    }

    public function assignCover(Request $request, PickupRequest $pickupRequest)
    {
        $validated = $request->validate([
            'driver_id' => ['required', 'integer', 'exists:users,id'],
            'date' => ['nullable', 'date'],
            'reason' => ['nullable', 'in:breakdown,unavailable,absent'],
        ]);

        $driver = \App\Models\User::query()->findOrFail($validated['driver_id']);
        $cover = app(\App\Services\CoverService::class);
        $date = $validated['date'] ?? now()->toDateString();

        try {
            $row = \App\Models\ShiftReplacement::query()
                ->where('pickup_request_id', $pickupRequest->id)
                ->whereDate('date', $date)
                ->where('status', \App\Models\ShiftReplacement::OPEN)
                ->first();

            if (!$row) {
                $row = $cover->open(
                    $pickupRequest,
                    $validated['reason'] ?? \App\Models\ShiftReplacement::REASON_UNAVAILABLE,
                    $date,
                    'Assigned by admin'
                );
            }

            $cover->assignAdmin($row, $driver);
        } catch (\RuntimeException $e) {
            return redirect()
                ->route('pickup-requests.show', $pickupRequest)
                ->with('error', friendly_error($e));
        }

        return redirect()
            ->route('pickup-requests.show', $pickupRequest)
            ->with('success', 'Alternative driver assigned for ' . $date . '.');
    }

    public function destroy(PickupRequest $pickupRequest)
    {
        try {
            $pickupRequest->forceDelete();

            return redirect()
                ->route('pickup-requests.index')
                ->with('success', 'Pickup request deleted.');
        } catch (\Throwable $e) {
            Log::error('Failed to delete pickup request', [
                'id' => $pickupRequest->id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('pickup-requests.index')
                ->with('error', 'Failed to delete pickup request: ' . friendly_error($e));
        }
    }

    public function clear()
    {
        try {
            $count = PickupRequest::query()->count();
            PickupRequest::query()->delete();

            return redirect()
                ->route('pickup-requests.index')
                ->with('success', $count . ' pickup request' . ($count === 1 ? '' : 's') . ' cleared. You can recover them from this page.');
        } catch (\Throwable $e) {
            Log::error('Failed to clear pickup requests', [
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('pickup-requests.index')
                ->with('error', 'Failed to clear pickup requests: ' . friendly_error($e));
        }
    }

    public function recover()
    {
        try {
            $count = PickupRequest::onlyTrashed()->count();
            if ($count === 0) {
                return redirect()
                    ->route('pickup-requests.index')
                    ->with('error', 'There are no cleared pickup requests to recover.');
            }

            PickupRequest::onlyTrashed()->restore();

            return redirect()
                ->route('pickup-requests.index')
                ->with('success', $count . ' pickup request' . ($count === 1 ? '' : 's') . ' recovered.');
        } catch (\Throwable $e) {
            Log::error('Failed to recover pickup requests', [
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->route('pickup-requests.index')
                ->with('error', 'Failed to recover pickup requests: ' . friendly_error($e));
        }
    }
}
