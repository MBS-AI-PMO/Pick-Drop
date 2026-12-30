@props(['from' => null, 'to' => null, 'fromNote' => null, 'toNote' => null, 'compact' => false])
{{-- One journey, read top to bottom: where it starts, an arrow, where it ends.
     "compact" keeps each address to three lines (full text on hover) for tables and lists. --}}
@once
  @push('style')
  <style>
    .trip-route { --tr-from: #0b7a4b; --tr-to: #c2182f; --tr-line: #b6c2d2; margin: 0; padding: 0; list-style: none; }
    [data-bs-theme="dark"] .trip-route { --tr-from: #4ade9d; --tr-to: #ff8a98; --tr-line: #56657a; }
    .trip-route-stop { position: relative; padding-left: 26px; }
    .trip-route-from { padding-bottom: 14px; color: var(--tr-from); }
    .trip-route-to { color: var(--tr-to); }
    .trip-route-stop > svg { position: absolute; left: 0; top: 1px; width: 16px; height: 16px; }
    .trip-route-from::before { content: ""; position: absolute; left: 7px; top: 20px; bottom: 3px; width: 2px; background: var(--tr-line); }
    .trip-route-from::after { content: ""; position: absolute; left: 4px; bottom: 3px; width: 8px; height: 8px; border: solid var(--tr-line); border-width: 0 2px 2px 0; transform: rotate(45deg); }
    .trip-route-label { display: block; font-size: 11.5px; font-weight: 600; line-height: 18px; }
    .trip-route-place { display: block; color: var(--bs-body-color); font-weight: 500; line-height: 1.4; white-space: normal; overflow-wrap: anywhere; }
    .trip-route-note { display: block; color: var(--bs-secondary-color); font-size: 12px; }
    .trip-route-compact { width: 250px; max-width: 100%; }
    .trip-route-compact .trip-route-place { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 3; overflow: hidden; font-size: 13px; }
  </style>
  @endpush
@endonce

<ol {{ $attributes->class(['trip-route', 'trip-route-compact' => $compact]) }}>
  <li class="trip-route-stop trip-route-from">
    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><circle cx="8" cy="8" r="5"/></svg>
    <span class="trip-route-label">Pickup Location (From)</span>
    <span class="trip-route-place" title="{{ $from }}">{{ $from ?: 'Not provided' }}</span>
    @if($fromNote)<span class="trip-route-note">{{ $fromNote }}</span>@endif
  </li>
  <li class="trip-route-stop trip-route-to">
    <svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8 0a6 6 0 0 0-6 6c0 4.2 6 10 6 10s6-5.8 6-10a6 6 0 0 0-6-6Zm0 8.300a2.3 2.3 0 1 0 0-4.6 2.3 2.3 0 0 0 0 4.600Z"/></svg>
    <span class="trip-route-label">Drop-off Location (To)</span>
    <span class="trip-route-place" title="{{ $to }}">{{ $to ?: 'Not provided' }}</span>
    @if($toNote)<span class="trip-route-note">{{ $toNote }}</span>@endif
  </li>
</ol>
