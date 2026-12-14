<?php

namespace App\Http\Controllers\Api\Driver;

use App\Http\Controllers\Api\Driver\BaseApiController;
use App\Models\PickupRequest;
use App\Models\PickupRequestStop;
use App\Models\ShiftDayRun;
use App\Services\ShiftDayService;
use App\Services\TrackingService;
use App\Support\AppPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class RideController extends BaseApiController
{
    public function today(Request $request): JsonResponse
    {
        try {
            $driver = $request->user();
            $denied = $this->denyUnlessDriverReady($driver);
            if ($denied) {
                return $denied;
            }

            $day = app(ShiftDayService::class);
            $stops = $day->todayStopsForDriver($driver);
            $stops->loadMissing(['pickupRequest.stops.area', 'pickupRequest.student', 'pickupRequest.parent', 'pickupRequest.vehicle']);
            $payload = $stops->map(fn (PickupRequestStop $stop) => $stop->toApiArray())->values();
            $trips = $stops->groupBy('pickup_request_id')->map(function ($group) use ($day) {
                $pickupRequest = $group->first()?->pickupRequest;
                $student = $pickupRequest?->student;
                $progress = $day->passengerProgress($group);

                return [
                    'pickup_request_id' => $pickupRequest?->id,
                    'passenger' => $student?->name ?: $pickupRequest?->requesterName(),
                    'passenger_count' => (int) ($pickupRequest?->passenger_count ?: 1),
                    'passenger_status' => $progress['passenger_status'],
                    'not_going_reason' => $progress['not_going_reason'],
                    'can_mark_not_going' => $progress['can_mark_not_going'],
                    'manifest' => [
                        'name' => $student?->name ?: $pickupRequest?->requesterName(),
                        'type' => $pickupRequest?->type,
                        'phone' => $pickupRequest?->parent?->phone,
                        'school' => $student?->school_name,
                        'grade' => $student?->grade,
                        'emergency_name' => $student?->emergency_name,
                        'emergency_phone' => $student?->emergency_phone,
                        'emergency_relation' => $student?->emergency_relation,
                        'vehicle_plate' => $pickupRequest?->vehicle?->license_plate,
                    ],
                    'round_trip' => $pickupRequest?->round_trip !== false,
                    'journey' => $pickupRequest?->journeyApiArray(),
                    'today' => $pickupRequest?->todayRunApiArray(false),
                    'stop_ids' => $group->pluck('id')->values()->all(),
                ];
            })->values();

            return $this->successResponse([
                'date' => Carbon::now()->toDateString(),
                'weekday' => strtolower(Carbon::now()->englishDayOfWeek),
                'optimized' => true,
                'round_trip_rule' => 'Drop every passenger back at the same pickup point.',
                'trip' => $day->todayTripSummary($driver, $stops),
                'summary' => [
                    'total' => $payload->count(),
                    'pending' => $payload->where('status', PickupRequestStop::STATUS_PENDING)->count(),
                    'done' => $payload->where('status', PickupRequestStop::STATUS_DONE)->count(),
                    'pickups' => $payload->where('type', PickupRequestStop::TYPE_PICKUP)->count(),
                    'drops' => $payload->where('type', PickupRequestStop::TYPE_DROP)->count(),
                    'passengers' => $trips->sum('passenger_count'),
                ],
                'trips' => $trips,
                'stops' => $payload,
            ], "Today's rides");
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to fetch today rides');
        }
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $driver = $request->user();
            $denied = $this->denyUnlessDriverReady($driver);
            if ($denied) {
                return $denied;
            }

            $runs = ShiftDayRun::query()
                ->with(['pickupRequest.parent', 'pickupRequest.student', 'pickupRequest.city'])
                ->whereHas('pickupRequest', fn ($q) => $q->where('driver_id', $driver->id))
                ->whereIn('status', [ShiftDayRun::DROPPED, ShiftDayRun::COMPLETED])
                ->latest('date')
                ->paginate(AppPagination::PER_PAGE);

            $runs->getCollection()->transform(fn (ShiftDayRun $row) => array_merge(
                $row->toApiArray(),
                ['request' => $row->pickupRequest?->toApiArray('driver')]
            ));

            return $this->successResponse($runs, 'Rides history');
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to fetch rides');
        }
    }

    /**
     * One passenger's journey for today: pickup + drop locations, per-stop status and the next action.
     */
    public function journey(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        try {
            $driver = $request->user();
            $denied = $this->denyUnlessDriverReady($driver);
            if ($denied) {
                return $denied;
            }

            $day = app(ShiftDayService::class);
            $stops = $day->todayStopsForDriver($driver)
                ->where('pickup_request_id', $pickupRequest->id)
                ->sortBy('sequence')
                ->values();

            if ($stops->isEmpty()) {
                return $this->errorResponse('This passenger is not assigned to you today.', 404);
            }

            $progress = $day->passengerProgress($stops);
            $pickup = $stops->firstWhere('type', PickupRequestStop::TYPE_PICKUP);
            $drop = $stops->firstWhere('type', PickupRequestStop::TYPE_DROP);
            $todayRun = $stops->first()?->getAttribute('today_run');
            $isOpen = fn (?PickupRequestStop $stop) => $stop
                && ($stop->getAttribute('today_status') ?: PickupRequestStop::STATUS_PENDING) === PickupRequestStop::STATUS_PENDING;

            $nextAction = match (true) {
                $progress['passenger_status'] === 'not_going' => 'not_going',
                $progress['passenger_status'] === 'dropped' => 'done',
                ! $todayRun || ! $todayRun->started_at => 'start',
                $isOpen($pickup) => 'pickup',
                $isOpen($drop) => 'drop',
                default => 'done',
            };

            $returnLeg = $day->returnLegState($pickupRequest, $todayRun ?? $day->ensureToday($pickupRequest));
            if ($nextAction === 'done' && $returnLeg['available']) {
                $nextAction = match ($returnLeg['status']) {
                    'pending' => 'return_pickup',
                    'picked_up' => 'return_drop',
                    default => 'done',
                };
            }

            $student = $pickupRequest->student;
            $stopPayload = fn (?PickupRequestStop $stop) => $stop?->toApiArray();

            return $this->successResponse([
                'pickup_request_id' => $pickupRequest->id,
                'passenger' => [
                    'name' => $student?->name ?: $pickupRequest->requesterName(),
                    'phone' => $pickupRequest->parent?->phone,
                    'school' => $student?->school_name,
                ],
                'passenger_status' => $progress['passenger_status'],
                'not_going_reason' => $progress['not_going_reason'],
                'can_mark_not_going' => $progress['can_mark_not_going'],
                'next_action' => $nextAction,
                'pickup' => $stopPayload($pickup),
                'drop' => $stopPayload($drop),
                'return_leg' => $returnLeg,
                'stops' => $stops->map(fn (PickupRequestStop $stop) => $stop->toApiArray())->all(),
                'today' => $todayRun?->toApiArray(false),
                'actions' => [
                    'start' => ['method' => 'POST', 'url' => route('api.driver.rides.start', $pickupRequest)],
                    'arrive' => ['method' => 'POST', 'url' => route('api.driver.rides.arrive', $pickupRequest)],
                    'pickup' => $pickup ? ['method' => 'POST', 'url' => route('api.driver.rides.pickup', $pickup->id)] : null,
                    'drop' => $drop ? ['method' => 'POST', 'url' => route('api.driver.rides.drop', $drop->id)] : null,
                    'return_pickup' => ['method' => 'POST', 'url' => route('api.driver.rides.return-pickup', $pickupRequest)],
                    'return_drop' => ['method' => 'POST', 'url' => route('api.driver.rides.return-drop', $pickupRequest)],
                    'not_going' => ['method' => 'POST', 'url' => route('api.driver.rides.not-going', $pickupRequest)],
                ],
            ], 'Passenger journey');
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to fetch passenger journey');
        }
    }

    public function markPickup(Request $request, int $rideId): JsonResponse
    {
        return $this->markStop($request, $rideId, 'pickup');
    }

    public function markDrop(Request $request, int $rideId): JsonResponse
    {
        return $this->markStop($request, $rideId, 'drop');
    }

    public function start(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        try {
            $driver = $request->user();
            $denied = $this->denyUnlessDriverReady($driver);
            if ($denied) {
                return $denied;
            }

            $run = app(ShiftDayService::class)->startTrip($pickupRequest, $driver);

            return $this->successResponse([
                'today' => $run->toApiArray(false),
                'request' => $pickupRequest->fresh(['parent', 'student', 'city', 'area', 'dropArea', 'stops.area'])?->toApiArray('driver'),
            ], 'Trip started');
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to start trip');
        }
    }

    public function end(Request $request): JsonResponse
    {
        try {
            $driver = $request->user();
            $denied = $this->denyUnlessDriverReady($driver);
            if ($denied) {
                return $denied;
            }

            $trip = app(ShiftDayService::class)->endTripByDriver($driver);

            return $this->successResponse([
                'trip' => $trip,
            ], 'Trip ended');
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to end trip');
        }
    }

    public function notGoing(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        try {
            $driver = $request->user();
            $denied = $this->denyUnlessDriverReady($driver);
            if ($denied) {
                return $denied;
            }

            $validated = $request->validate([
                'reason' => ['required', 'string', 'max:500'],
            ]);

            $updated = app(ShiftDayService::class)->markPassengerNotGoing(
                $pickupRequest,
                $driver,
                $validated['reason']
            );
            $stops = app(ShiftDayService::class)->todayStopsForDriver($driver);
            $group = $stops->where('pickup_request_id', $updated->id)->values();

            return $this->successResponse([
                'passenger_status' => 'not_going',
                'not_going_reason' => $validated['reason'],
                'request' => $updated->toApiArray('driver'),
                'trip' => app(ShiftDayService::class)->todayTripSummary($driver, $stops),
                'today' => $group->first()?->getAttribute('today_run')?->toApiArray(false),
            ], 'Passenger marked as not going');
        } catch (ValidationException $e) {
            return $this->errorResponse('Validation failed', 422, $e->errors());
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to mark passenger');
        }
    }

    public function returnPickup(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        return $this->markReturnLeg($request, $pickupRequest, 'pickup');
    }

    public function returnDrop(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        return $this->markReturnLeg($request, $pickupRequest, 'drop');
    }

    private function markReturnLeg(Request $request, PickupRequest $pickupRequest, string $action): JsonResponse
    {
        try {
            $driver = $request->user();
            $denied = $this->denyUnlessDriverReady($driver);
            if ($denied) {
                return $denied;
            }

            $day = app(ShiftDayService::class);
            $run = $action === 'drop'
                ? $day->markReturnDrop($pickupRequest, $driver)
                : $day->markReturnPickup($pickupRequest, $driver);

            return $this->successResponse([
                'today' => $run->toApiArray(false),
                'return_leg' => $day->returnLegState($pickupRequest, $run),
                'request' => $pickupRequest->fresh(['parent', 'student', 'city', 'area', 'dropArea', 'stops.area'])?->toApiArray('driver'),
            ], $action === 'drop' ? 'Return drop marked as done' : 'Return pickup marked as done');
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to mark return ' . $action);
        }
    }

    public function arrive(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        try {
            $driver = $request->user();
            $denied = $this->denyUnlessDriverReady($driver);
            if ($denied) {
                return $denied;
            }

            $run = app(ShiftDayService::class)->markArrived($pickupRequest, $driver);

            return $this->successResponse([
                'today' => $run->toApiArray(false),
                'request' => $pickupRequest->fresh(['parent', 'student', 'city', 'area', 'dropArea', 'stops.area'])?->toApiArray('driver'),
            ], 'Arrived at pickup');
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to mark arrival');
        }
    }

    public function updateLocation(Request $request): JsonResponse
    {
        try {
            $driver = $request->user();
            $denied = $this->denyUnlessDriverReady($driver);
            if ($denied) {
                return $denied;
            }

            $validated = $request->validate([
                'lat' => ['required', 'numeric', 'between:-90,90'],
                'lng' => ['required', 'numeric', 'between:-180,180'],
            ]);

            $driver = app(TrackingService::class)->record($driver, (float) $validated['lat'], (float) $validated['lng']);

            return $this->successResponse([
                'lat' => (float) $driver->last_lat,
                'lng' => (float) $driver->last_lng,
                'updated_at' => $driver->last_location_at?->toIso8601String(),
            ], 'Location updated');
        } catch (ValidationException $e) {
            return $this->errorResponse('Validation failed', 422, $e->errors());
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to update location');
        }
    }

    public function updateStatus(Request $request): JsonResponse
    {
        try {
            $driver = $request->user();
            $denied = $this->denyUnlessDriverReady($driver);
            if ($denied) {
                return $denied;
            }

            $validated = $request->validate([
                'status' => ['required', 'string'],
            ]);

            $driver->update([
                'last_ride_status' => $validated['status'],
            ]);

            return $this->successResponse([
                'status' => $driver->last_ride_status,
            ], 'Status updated');
        } catch (ValidationException $e) {
            return $this->errorResponse('Validation failed', 422, $e->errors());
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to update status');
        }
    }

    private function markStop(Request $request, int $stopId, string $action): JsonResponse
    {
        try {
            $driver = $request->user();
            $denied = $this->denyUnlessDriverReady($driver);
            if ($denied) {
                return $denied;
            }

            $stop = PickupRequestStop::query()
                ->with(['pickupRequest', 'area'])
                ->find($stopId);

            if (!$stop || (int) $stop->pickupRequest?->driver_id !== (int) $driver->id) {
                return $this->errorResponse('Not found', 404);
            }

            $validated = $request->validate([
                'otp' => ['nullable', 'string', 'max:6'],
                'photo' => ['nullable', 'image', 'max:5120'],
            ]);

            $updated = app(ShiftDayService::class)->completeStop(
                $stop,
                $action,
                $driver,
                $validated['otp'] ?? null,
                $request->file('photo')
            );
            $shift = $updated->pickupRequest?->fresh(['parent', 'student', 'city', 'area', 'dropArea', 'stops.area']);

            return $this->successResponse([
                'stop' => $updated->toApiArray(),
                'request' => $shift?->toApiArray('driver'),
                'today' => $updated->getAttribute('today_run')?->toApiArray(false),
            ], $action === 'drop' ? 'Drop marked as done' : 'Pickup marked as done');
        } catch (ValidationException $e) {
            return $this->errorResponse('Validation failed', 422, $e->errors());
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to mark ' . $action);
        }
    }
}
