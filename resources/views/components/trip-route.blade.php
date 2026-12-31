@props(['from' => null, 'to' => null, 'fromNote' => null, 'toNote' => null, 'compact' => false])
{{-- One journey, read top to bottom: hollow dot = where it starts, solid dot = where it ends.
     "compact" is for tables and lists: one line per place, full address on hover. --}}
@once
  @push('style')
  <style>
    .trip-route { --tr-accent: #1f4e79; margin: 0; padding: 0; list-style: none; }
    [data-bs-theme="dark"] .trip-route { --tr-accent: #8ab8e0; }
    .trip-route-stop { position: relative; padding-left: 20px; }
    .trip-route-from { padding-bottom: 12px; }
    .trip-route-stop::before { content: ""; position: absolute; left: 0; top: 4px; width: 9px; height: 9px; border: 2px solid var(--tr-accent); border-radius: 50%; }
    .trip-route-to::before { background: var(--tr-accent); }
    .trip-route-from::after { content: ""; position: absolute; left: 4px; top: 16px; bottom: -1px; width: 1px; background: var(--bs-border-color); }
    .trip-route-label { display: block; color: var(--bs-secondary-color); font-size: 12px; line-height: 17px; }
    .trip-route-place { display: block; color: var(--bs-body-color); font-weight: 500; line-height: 1.4; white-space: normal; overflow-wrap: anywhere; }
    .trip-route-note { display: block; color: var(--bs-secondary-color); font-size: 12px; }
    .trip-route-compact { width: 250px; max-width: 100%; font-size: 13px; line-height: 18px; }
    .trip-route-compact .trip-route-stop { display: flex; padding-left: 18px; }
    .trip-route-compact .trip-route-from { padding-bottom: 5px; }
    .trip-route-compact .trip-route-label { flex: 0 0 36px; line-height: 18px; }
    .trip-route-compact .trip-route-place { flex: 1; min-width: 0; overflow: hidden; font-weight: 400; line-height: 18px; text-overflow: ellipsis; white-space: nowrap; }
  </style>
  @endpush
@endonce

<ol {{ $attributes->class(['trip-route', 'trip-route-compact' => $compact]) }}>
  <li class="trip-route-stop trip-route-from">
    <span class="trip-route-label">@if($compact)<span class="visually-hidden">Pickup Location </span>From @else Pickup Location (From) @endif</span>
    <span class="trip-route-place" title="{{ $from }}">{{ $from ?: 'Not provided' }}</span>
    @if($fromNote)<span class="trip-route-note">{{ $fromNote }}</span>@endif
  </li>
  <li class="trip-route-stop trip-route-to">
    <span class="trip-route-label">@if($compact)<span class="visually-hidden">Drop-off Location </span>To @else Drop-off Location (To) @endif</span>
    <span class="trip-route-place" title="{{ $to }}">{{ $to ?: 'Not provided' }}</span>
    @if($toNote)<span class="trip-route-note">{{ $toNote }}</span>@endif
  </li>
</ol>
