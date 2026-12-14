<?php

namespace App\Http\Controllers\Api\Driver;

use App\Http\Controllers\Api\Driver\BaseApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProfileController extends BaseApiController
{
    public function show(Request $request): JsonResponse
    {
        return $this->successResponse($request->user()->toDriverApiArray(), 'Driver profile');
    }

    public function update(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            $validated = $request->validate([
                'name'              => ['sometimes', 'string', 'max:255'],
                'email'             => ['sometimes', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
                'phone'             => ['sometimes', 'string', 'max:50', 'unique:users,phone,' . $user->id],
                'home_address'      => ['sometimes', 'string', 'max:500'],
                'city_id'           => ['sometimes', 'integer', 'exists:cities,id'],
                'service_areas'     => ['sometimes', 'array', 'min:1'],
                'service_areas.*'   => ['integer', 'exists:areas,id'],
                'available_seats'   => ['sometimes', 'nullable', 'integer', 'min:1', 'max:20'],
                'availability_hours' => ['sometimes', 'nullable', 'array', 'max:28'],
                'availability_hours.*.day' => ['required_with:availability_hours', 'string'],
                'availability_hours.*.start' => ['required_with:availability_hours', 'date_format:H:i'],
                'availability_hours.*.end' => ['required_with:availability_hours', 'date_format:H:i', 'after:availability_hours.*.start'],
                'emergency_contact_name' => ['sometimes', 'nullable', 'string', 'max:255'],
                'emergency_contact_phone' => ['sometimes', 'nullable', 'string', 'max:50'],
                'duty_status' => ['sometimes', 'in:on_duty,off_duty'],
            ]);

            if (array_key_exists('home_address', $validated)) {
                $details = $user->details ?? [];
                $details['home_address'] = $validated['home_address'];
                $user->details = $details;
                unset($validated['home_address']);
            }

            if (array_key_exists('available_seats', $validated)) {
                $vehicleCap = $user->vehicleSeatCapacity();
                if ($vehicleCap && (int) $validated['available_seats'] > $vehicleCap) {
                    throw ValidationException::withMessages([
                        'available_seats' => ['Available seats cannot exceed your vehicle capacity (' . $vehicleCap . ').'],
                    ]);
                }
                $user->available_seats = $validated['available_seats'];
                unset($validated['available_seats']);
            }

            if (array_key_exists('availability_hours', $validated)) {
                $dayMap = [
                    'mon' => 'monday', 'monday' => 'monday',
                    'tue' => 'tuesday', 'tuesday' => 'tuesday',
                    'wed' => 'wednesday', 'wednesday' => 'wednesday',
                    'thu' => 'thursday', 'thursday' => 'thursday',
                    'fri' => 'friday', 'friday' => 'friday',
                    'sat' => 'saturday', 'saturday' => 'saturday',
                    'sun' => 'sunday', 'sunday' => 'sunday',
                ];
                $hours = [];
                foreach ($validated['availability_hours'] ?? [] as $row) {
                    $day = $dayMap[strtolower(trim((string) ($row['day'] ?? '')))] ?? null;
                    $start = substr((string) ($row['start'] ?? ''), 0, 5);
                    $end = substr((string) ($row['end'] ?? ''), 0, 5);
                    if ($day && $start < $end) {
                        $hours[] = compact('day', 'start', 'end');
                    }
                }
                $user->availability_hours = $hours;
                unset($validated['availability_hours']);
            }

            if (array_key_exists('city_id', $validated)) {
                $newCityId = (int) $validated['city_id'];
                $currentCityId = (int) ($user->driverCityId() ?? 0);
                if ($currentCityId !== 0 && $newCityId !== $currentCityId) {
                    throw ValidationException::withMessages([
                        'city_id' => ['City cannot be changed. You can update service areas within your assigned city.'],
                    ]);
                }
                if (! $user->city_id && $currentCityId === 0) {
                    $this->assertCityIsActive($newCityId);
                    $user->city_id = $newCityId;
                }
                unset($validated['city_id']);
            }

            $cityForAreas = (int) ($user->driverCityId() ?? 0);

            if (array_key_exists('service_areas', $validated)) {
                if ($cityForAreas === 0) {
                    throw ValidationException::withMessages([
                        'city_id' => ['A city must be assigned before service areas can be updated.'],
                    ]);
                }
                $norm = array_values(array_unique(array_map('intval', $validated['service_areas'])));
                $this->assertAreaIdsBelongToCity($cityForAreas, $norm);
                $user->service_areas = $norm;
                if (! $user->city_id) {
                    $user->city_id = $cityForAreas;
                }
                unset($validated['service_areas']);
            }

            $user->fill($validated);
            $user->save();

            return $this->successResponse($user->fresh()->toDriverApiArray(), 'Profile updated');
        } catch (ValidationException $e) {
            return $this->errorResponse('Validation failed', 422, $e->errors());
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to update profile');
        }
    }

    public function updateDuty(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            if (strcasecmp(trim((string) $user->role), 'driver') !== 0) {
                return $this->errorResponse('Only drivers can update duty status.', 403);
            }

            $validated = $request->validate([
                'duty_status' => ['required', 'in:on_duty,off_duty'],
            ]);

            $user->update(['duty_status' => $validated['duty_status']]);

            return $this->successResponse($user->fresh()->toDriverApiArray(), 'Duty status updated');
        } catch (ValidationException $e) {
            return $this->errorResponse('Validation failed', 422, $e->errors());
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to update duty status');
        }
    }
}
