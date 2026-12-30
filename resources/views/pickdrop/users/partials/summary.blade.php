{{-- Role-specific line for the users table: vehicle, children or commute. --}}
@php
  $role = strtolower(trim((string) $user->role));
  $main = null;
  $sub = null;

  if ($role === 'driver') {
      $vehicle = $user->assignedVehicle;
      $vehicleCheck = $user->vehicleVerification;
      $main = collect([$vehicle?->name ?: $vehicleCheck?->vehicle_name, $vehicle?->license_plate ?: $vehicleCheck?->license_plate])->filter()->implode(' · ');
      $areaCount = count($user->service_areas ?? []);
      $sub = $areaCount ? $areaCount . ' ' . Str::plural('service area', $areaCount) : null;
      $empty = 'No vehicle added';
  } elseif ($role === 'parent') {
      $childCount = $user->students->count();
      $main = $user->students->take(2)->pluck('name')->implode(', ') . ($childCount > 2 ? ' +' . ($childCount - 2) : '');
      $sub = $childCount ? $childCount . ' ' . Str::plural('child', $childCount) : null;
      $empty = 'No children added';
  } else {
      $commute = $user->commuteProfile;
      $main = $commute?->office_name ?: $commute?->drop_point;
      $sub = $commute ? collect([$commute->pickup_time, $commute->drop_time])->filter()->map(fn ($t) => \Carbon\Carbon::parse($t)->format('g:i A'))->implode(' – ') : null;
      $empty = 'No commute added';
  }
@endphp
@if(filled($main))
  <div class="ud-clip" title="{{ $main }}">{{ $main }}</div>
  @if(filled($sub))<div class="small text-secondary">{{ $sub }}</div>@endif
@else
  <span class="text-secondary">{{ $empty }}</span>
@endif
