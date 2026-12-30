{{-- Full profile shown in the "View" popup. Everything here comes from the database. --}}
@php
  $role = strtolower(trim((string) $user->role));
  $check = $role === 'driver' ? $user->driverVerification : $user->parentSelfVerification;
  $date = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('d M Y') : null;
  $time = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('g:i A') : null;
  $verified = fn ($value) => $value ? 'Verified' : 'Not verified';
  $emergency = collect([$user->emergency_contact_name, $user->emergency_contact_phone])->filter()->implode(' · ');

  $sections = [
      'Contact' => [
          'Email' => $user->email,
          'Phone' => $user->contactPhone(),
          'City' => $user->city?->name ?? $check?->city_name,
          'Emergency contact' => $emergency,
          'Address' => $user->homeAddress(),
      ],
      'Identity' => [
          'Legal name' => $check?->full_name,
          "Father's name" => $check?->father_name,
          'Date of birth' => $date($check?->date_of_birth),
          'CNIC number' => $check?->cnic_number,
      ],
  ];

  if ($role === 'driver') {
      $vehicle = $user->assignedVehicle;
      $vehicleCheck = $user->vehicleVerification;
      $areas = collect($user->service_areas ?? [])->map(fn ($id) => $areaNames[$id] ?? null)->filter()->implode(', ');

      $sections['Identity']['Licence number'] = $check?->license_number;
      $sections['Identity']['Licence expiry'] = $date($check?->license_expiry);
      $sections['Vehicle'] = [
          'Vehicle' => $vehicle?->name ?: $vehicleCheck?->vehicle_name,
          'Number plate' => $vehicle?->license_plate ?: $vehicleCheck?->license_plate,
          'Category' => $vehicle?->category?->name ?? $vehicleCheck?->category?->name,
          'Model and colour' => collect([$vehicleCheck?->vehicle_model, $vehicleCheck?->vehicle_color])->filter()->implode(' · '),
          'Service areas' => $areas,
      ];
  } else {
      $sections['Identity']['Gender'] = $check?->gender ? ucfirst($check->gender) : null;
      $sections['Identity']['Nationality'] = $check?->nationality;
  }

  if ($role === 'self') {
      $commute = $user->commuteProfile;
      $sections['Commute'] = [
          'Workplace' => $commute?->office_name,
          'Days' => collect($commute?->days ?? [])->map(fn ($day) => ucfirst(substr($day, 0, 3)))->implode(', '),
          'Pickup time' => $time($commute?->pickup_time),
          'Drop-off time' => $time($commute?->drop_time),
          'Pickup location (from)' => $commute?->pickup_point ?: $commute?->pickupArea?->name,
          'Drop-off location (to)' => $commute?->drop_point ?: $commute?->dropArea?->name,
      ];
  }

  $requests = $role === 'driver' ? $user->driver_pickup_requests_count : $user->pickup_requests_count;
  $sections['Account'] = [
      'Joined' => $date($user->created_at),
      'Email status' => $verified($user->email_verified_at),
      $role === 'driver' ? 'Assigned requests' : 'Pickup requests' => (string) $requests,
  ];
  if ($role === 'driver') {
      $sections['Account']['Duty status'] = $user->isOnDuty() ? 'On duty' : 'Off duty';
  }
  if (is_string($user->details) && filled($user->details)) {
      $sections['Account']['Note'] = $user->details;
  }

  $wide = ['Address', 'Service areas', 'Pickup point', 'Drop-off point', 'Note'];
@endphp

<div class="d-flex align-items-center gap-3 mb-4">
  @include('pickdrop.users.partials.photo', ['size' => 56])
  <div class="min-w-0">
    <h5 class="mb-1 text-break">{{ $user->name }}</h5>
    <div class="text-secondary">{{ ucfirst($role) }} · {{ $user->status ?: 'Pending' }} · {{ $user->verificationBadgeLabel() }}</div>
  </div>
</div>

@foreach($sections as $title => $fields)
  <section class="ud-section">
    <h6>{{ $title }}</h6>
    @if(collect($fields)->filter(fn ($value) => filled($value))->isEmpty())
      <p class="text-secondary mb-0">Not submitted yet.</p>
    @else
      <dl class="ud-grid">
        @foreach($fields as $label => $value)
          <div @class(['ud-wide' => in_array($label, $wide, true)])>
            <dt>{{ $label }}</dt>
            <dd @class(['text-secondary fw-normal' => blank($value)])>{{ filled($value) ? $value : 'Not provided' }}</dd>
          </div>
        @endforeach
      </dl>
    @endif
  </section>

  @if($title === 'Identity' && $role === 'parent')
    <section class="ud-section">
      <h6>Children</h6>
      @forelse($user->students as $child)
        <div class="ud-child">
          <div class="fw-semibold">{{ $child->name }}</div>
          <div class="text-secondary">{{ collect([$child->grade ? 'Grade ' . preg_replace('/^grade\s*/i', '', $child->grade) : null, $child->school?->name ?: $child->school_name])->filter()->implode(' · ') }}</div>
          @if($child->pickup_location)<div class="text-secondary">Pickup: {{ $child->pickup_location }}</div>@endif
        </div>
      @empty
        <p class="text-secondary mb-0">No children added yet.</p>
      @endforelse
    </section>
  @endif
@endforeach
