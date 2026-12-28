@extends('layout.master')

@section('content')
@php
  $periodQuery = array_filter([
    'period' => $period,
    'from' => $period === 'custom' ? $from->toDateString() : null,
    'to' => $period === 'custom' ? $to->toDateString() : null,
    'city_id' => $filters['city_id'] ?? null,
    'driver_id' => $filters['driver_id'] ?? null,
    'status' => $filters['status'] ?? null,
    'type' => $filters['type'] ?? null,
    'payment_status' => $filters['payment_status'] ?? null,
  ]);
  $maxTrend = max(1, collect($trend)->max('value') ?: 0);
  $statusColors = [
    'pending' => '#94a3b8',
    'accepted' => '#3b82f6',
    'picked_up' => '#0ea5e9',
    'dropped' => '#14b8a6',
    'completed' => '#1f4e79',
    'cancelled' => '#e63946',
  ];
@endphp

@php
  $activeTab = request('tab', request()->has('page') ? 'trips' : 'overview');
  if (! in_array($activeTab, ['overview', 'trips', 'money', 'team'], true)) { $activeTab = 'overview'; }
  $filtersActive = collect($filters)->filter()->isNotEmpty();
  $activeFilterCount = collect($filters)->filter()->count();
  $total = (int) $kpis['total_trips'];
  $attention = (int) ($kpis['sos'] ?? 0) + (int) ($snapshot['issues_open'] ?? 0);
  $headline = [
    ['label' => 'Trips', 'value' => number_format($total), 'note' => $periodLabel, 'icon' => 'route', 'tone' => 'blue'],
    ['label' => 'Completed', 'value' => number_format($kpis['completed']), 'note' => $total > 0 ? $kpis['completion_rate'] . '% of trips' : 'No trips yet', 'icon' => 'circle-check', 'tone' => 'green'],
    ['label' => 'Money received', 'value' => 'PKR ' . number_format($kpis['revenue'] ?? 0, 0), 'note' => 'From customers', 'icon' => 'wallet', 'tone' => 'teal'],
    ['label' => 'Needs attention', 'value' => number_format($attention), 'note' => number_format($kpis['sos'] ?? 0) . ' SOS · ' . number_format($snapshot['issues_open'] ?? 0) . ' open issues', 'icon' => 'triangle-alert', 'tone' => $attention > 0 ? 'red' : 'amber'],
  ];
  $moneyTiles = [
    ['label' => 'Customer payments', 'value' => 'PKR ' . number_format($kpis['revenue'] ?? 0, 0), 'note' => 'Received from customers', 'icon' => 'wallet', 'tone' => 'green'],
    ['label' => 'Pending invoices', 'value' => number_format($kpis['pending_invoices'] ?? 0), 'note' => 'Waiting to be paid', 'icon' => 'file-clock', 'tone' => 'amber'],
    ['label' => 'Driver payments', 'value' => 'PKR ' . number_format($kpis['driver_payouts'] ?? 0, 0), 'note' => 'Paid out to drivers', 'icon' => 'banknote', 'tone' => 'blue'],
    ['label' => 'Refunds', 'value' => 'PKR ' . number_format($kpis['refunds'] ?? 0, 0), 'note' => 'Returned to customers', 'icon' => 'undo-2', 'tone' => 'orange'],
  ];
  $tabs = ['overview' => ['Overview', 'layout-dashboard'], 'trips' => ['Trips', 'route'], 'money' => ['Money', 'wallet'], 'team' => ['Drivers & fleet', 'truck']];
@endphp

<div class="d-flex justify-content-between align-items-center flex-wrap grid-margin gap-3">
  <div>
    <h4 class="mb-1">Operations Reports</h4>
    <p class="text-secondary mb-0">Pickup &amp; drop performance · {{ $periodLabel }}</p>
  </div>
  <a href="{{ route('reports.export', $periodQuery) }}" class="btn btn-primary d-flex align-items-center gap-2">
    <i data-lucide="download" style="width:15px;height:15px;"></i> Export CSV
  </a>
</div>

{{-- 1. Pick the time range (and optionally filter) --}}
<div class="pd-report-toolbar mb-3">
  <div class="pd-period-tabs" role="tablist">
    @foreach(['daily' => 'Today', 'weekly' => 'Last 7 days', 'monthly' => 'This month', 'custom' => 'Custom'] as $key => $label)
      <a class="pd-period-tab {{ $period === $key ? 'is-active' : '' }}"
         href="{{ route('reports.index', array_merge($periodQuery, $key === 'custom' ? ['period' => 'custom', 'from' => $from->toDateString(), 'to' => $to->toDateString()] : ['period' => $key])) }}">
        {{ $label }}
      </a>
    @endforeach
  </div>

  @if($period === 'custom')
    <form method="GET" action="{{ route('reports.index') }}" class="pd-report-dates">
      <input type="hidden" name="period" value="custom">
      @foreach(['city_id', 'driver_id', 'status', 'type', 'payment_status'] as $keep)
        @if(!empty($filters[$keep]))
          <input type="hidden" name="{{ $keep }}" value="{{ $filters[$keep] }}">
        @endif
      @endforeach
      <input type="date" name="from" class="pd-date-input" value="{{ $from->toDateString() }}" max="{{ now()->toDateString() }}" aria-label="From date">
      <span class="pd-date-sep">to</span>
      <input type="date" name="to" class="pd-date-input" value="{{ $to->toDateString() }}" max="{{ now()->toDateString() }}" aria-label="To date">
      <button type="submit" class="btn btn-primary pd-date-apply">Apply</button>
    </form>
  @endif

  <button class="rp-filter-btn {{ $period === 'custom' ? '' : 'ms-auto' }}" type="button" data-bs-toggle="collapse" data-bs-target="#rpFilters" aria-expanded="{{ $filtersActive ? 'true' : 'false' }}" aria-controls="rpFilters">
    <i data-lucide="sliders-horizontal"></i> Filters
    @if($activeFilterCount)<span class="rp-filter-btn__count">{{ $activeFilterCount }}</span>@endif
  </button>
</div>

<div class="collapse {{ $filtersActive ? 'show' : '' }} mb-3" id="rpFilters">
  <form method="GET" action="{{ route('reports.index') }}" class="rp-filters">
  <input type="hidden" name="period" value="{{ $period }}">
  <input type="hidden" name="tab" value="{{ $activeTab }}">
  @if($period === 'custom')
    <input type="hidden" name="from" value="{{ $from->toDateString() }}">
    <input type="hidden" name="to" value="{{ $to->toDateString() }}">
  @endif
  <div class="rp-filters__head">
    <span class="rp-filters__title"><i data-lucide="sliders-horizontal"></i> Filter these numbers</span>
    @if($filtersActive)
      <a href="{{ route('reports.index', ['period' => $period]) }}" class="rp-filters__reset">Clear filters</a>
    @endif
  </div>
  <div class="rp-filters__grid">
    <label>
      <span>City</span>
      <select name="city_id" class="form-select" onchange="this.form.submit()">
        <option value="">All cities</option>
        @foreach($filterCities as $city)
          <option value="{{ $city->id }}" @selected((int) ($filters['city_id'] ?? 0) === (int) $city->id)>{{ $city->name }}</option>
        @endforeach
      </select>
    </label>
    <label>
      <span>Driver</span>
      <select name="driver_id" class="form-select" onchange="this.form.submit()">
        <option value="">All drivers</option>
        @foreach($filterDrivers as $driver)
          <option value="{{ $driver->id }}" @selected((int) ($filters['driver_id'] ?? 0) === (int) $driver->id)>{{ $driver->name }}</option>
        @endforeach
      </select>
    </label>
    <label>
      <span>Trip status</span>
      <select name="status" class="form-select" onchange="this.form.submit()">
        <option value="">Any status</option>
        @foreach(['pending' => 'Pending', 'accepted' => 'Accepted', 'picked_up' => 'Picked up', 'dropped' => 'Dropped', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $value => $label)
          <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
        @endforeach
      </select>
    </label>
    <label>
      <span>Customer type</span>
      <select name="type" class="form-select" onchange="this.form.submit()">
        <option value="">Parents and self-commuters</option>
        <option value="parent" @selected(($filters['type'] ?? '') === 'parent')>Parents only</option>
        <option value="self" @selected(($filters['type'] ?? '') === 'self')>Self-commuters only</option>
      </select>
    </label>
    <label>
      <span>Payment</span>
      <select name="payment_status" class="form-select" onchange="this.form.submit()">
        <option value="">Any payment</option>
        <option value="unpaid" @selected(($filters['payment_status'] ?? '') === 'unpaid')>Unpaid</option>
        <option value="pending_confirmation" @selected(($filters['payment_status'] ?? '') === 'pending_confirmation')>Awaiting confirmation</option>
        <option value="paid" @selected(($filters['payment_status'] ?? '') === 'paid')>Paid</option>
      </select>
    </label>
  </div>
  <noscript><button type="submit" class="btn btn-primary btn-sm mt-2">Apply filters</button></noscript>
</form>
</div>

{{-- 2. Four headline numbers --}}
<div class="rp-tiles mb-4">
  @foreach($headline as $tile)
    <div class="rp-tile rp-tone-{{ $tile['tone'] }}">
      <span class="rp-tile__icon"><i data-lucide="{{ $tile['icon'] }}"></i></span>
      <div class="rp-tile__body">
        <span class="rp-tile__label">{{ $tile['label'] }}</span>
        <strong class="rp-tile__value">{{ $tile['value'] }}</strong>
        <span class="rp-tile__note">{{ $tile['note'] }}</span>
      </div>
    </div>
  @endforeach
</div>

{{-- 3. One topic at a time --}}
<ul class="rp-tabs nav" role="tablist">
  @foreach($tabs as $id => [$label, $icon])
    <li role="presentation">
      <button type="button" class="rp-tabs__btn {{ $activeTab === $id ? 'active' : '' }}" id="rp-tab-{{ $id }}" data-bs-toggle="pill" data-bs-target="#rp-pane-{{ $id }}" role="tab" aria-controls="rp-pane-{{ $id }}" aria-selected="{{ $activeTab === $id ? 'true' : 'false' }}" data-tab="{{ $id }}">
        <i data-lucide="{{ $icon }}"></i> {{ $label }}
      </button>
    </li>
  @endforeach
</ul>

<div class="tab-content">
  {{-- Overview --}}
  <div class="tab-pane fade {{ $activeTab === 'overview' ? 'show active' : '' }}" id="rp-pane-overview" role="tabpanel" aria-labelledby="rp-tab-overview" tabindex="0">
    <div class="row g-3">
      <div class="col-lg-8">
            <div class="card dashboard-card h-100">
      <div class="card-body">
        <div class="dashboard-card-header d-flex justify-content-between align-items-center mb-3">
          <div>
            <h6 class="card-title mb-0">Trip volume</h6>
            <p class="text-secondary fs-12px mb-0">{{ $period === 'daily' ? 'Trips by time of day' : 'Trips by day' }}</p>
          </div>
          <i data-lucide="bar-chart-2" class="text-secondary" style="width:18px;height:18px;"></i>
        </div>
        @php
          $pts = collect($trend)->values();
          $n = $pts->count();
          $W = 600; $H = 210; $padL = 30; $padR = 14; $padT = 14; $padB = 28;
          $plotW = $W - $padL - $padR; $plotH = $H - $padT - $padB;
          $top = max(1, (int) ceil(max(1, (float) $maxTrend) / 4) * 4);
          $xAt = fn ($i) => $n > 1 ? $padL + ($plotW * $i / ($n - 1)) : $padL + $plotW / 2;
          $yAt = fn ($v) => $padT + $plotH - ($plotH * min($v, $top) / $top);
          $line = $pts->map(fn ($p, $i) => round($xAt($i), 1) . ',' . round($yAt($p['value']), 1))->implode(' ');
          $area = $n ? round($xAt(0), 1) . ',' . ($padT + $plotH) . ' ' . $line . ' ' . round($xAt($n - 1), 1) . ',' . ($padT + $plotH) : '';
        @endphp
        @if($n)
          <svg class="report-trend" viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="Trip volume">
            <defs>
              <linearGradient id="rtFill" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#1f4e79" stop-opacity=".22"/>
                <stop offset="1" stop-color="#1f4e79" stop-opacity="0"/>
              </linearGradient>
            </defs>
            @foreach([0, 1, 2, 3, 4] as $g)
              @php $gy = round($padT + $plotH - ($plotH * $g / 4), 1); @endphp
              <line class="rt-grid" x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ $gy }}" y2="{{ $gy }}"/>
              <text class="rt-axis" x="{{ $padL - 8 }}" y="{{ $gy + 3.5 }}" text-anchor="end">{{ round($top * $g / 4, 1) + 0 }}</text>
            @endforeach
            <polygon points="{{ $area }}" fill="url(#rtFill)"/>
            <polyline points="{{ $line }}" fill="none" stroke="#1f4e79" stroke-width="2.25" stroke-linejoin="round" stroke-linecap="round"/>
            @foreach($pts as $i => $p)
              <circle class="rt-dot" cx="{{ round($xAt($i), 1) }}" cy="{{ round($yAt($p['value']), 1) }}" r="3.5"><title>{{ $p['label'] }}: {{ $p['value'] }} {{ \Illuminate\Support\Str::plural('trip', $p['value']) }}</title></circle>
              @if($n <= 12 || $i % ceil($n / 10) == 0)
                <text class="rt-axis" x="{{ round($xAt($i), 1) }}" y="{{ $H - 8 }}" text-anchor="middle">{{ $p['label'] }}</text>
              @endif
            @endforeach
          </svg>
        @else
          <div class="w-100 text-center text-secondary py-5">No trip activity in this period</div>
        @endif
      </div>
    </div>
      </div>
      <div class="col-lg-4">
            <div class="card dashboard-card h-100">
      <div class="card-body">
        <div class="dashboard-card-header d-flex justify-content-between align-items-center mb-3">
          <h6 class="card-title mb-0">Request status</h6>
        </div>
        <div class="d-flex flex-column gap-3">
          @foreach($statusBreakdown as $row)
            <div>
              <div class="d-flex justify-content-between mb-1">
                <span class="fs-13px">{{ $row['label'] }}</span>
                <span class="fs-13px fw-semibold">{{ number_format($row['count']) }} · {{ $row['percent'] }}%</span>
              </div>
              <div class="progress" style="height:7px;">
                <div class="progress-bar" style="width:{{ $row['percent'] }}%;background:{{ $statusColors[$row['key']] ?? '#94a3b8' }};"></div>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </div>
      </div>
    </div>
  </div>

  {{-- Trips --}}
  <div class="tab-pane fade {{ $activeTab === 'trips' ? 'show active' : '' }}" id="rp-pane-trips" role="tabpanel" aria-labelledby="rp-tab-trips" tabindex="0">
        <div class="card dashboard-card h-100">
      <div class="card-body pb-0">
        <div class="dashboard-card-header d-flex justify-content-between align-items-center mb-3">
          <h6 class="card-title mb-0">Recent trips</h6>
          <span class="text-secondary fs-12px">{{ $periodLabel }}</span>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="py-3">Trip</th>
                <th class="py-3">Student / parent</th>
                <th class="py-3">Driver</th>
                <th class="py-3">City</th>
                <th class="py-3">Status</th>
              </tr>
            </thead>
            <tbody>
              @forelse($trips as $trip)
                @php
                  $status = strtolower((string) $trip->status);
                  $badge = match ($status) {
                    'completed' => 'background:#e8eef4;color:#1f4e79;',
                    'cancelled' => 'background:#fee2e2;color:#991b1b;',
                    'pending' => 'background:#f3f4f6;color:#374151;',
                    'picked_up', 'dropped' => 'background:#dbeafe;color:#1e40af;',
                    default => 'background:#e0f2fe;color:#075985;',
                  };
                @endphp
                <tr>
                  <td class="py-3">
                    <p class="mb-0 fw-semibold">#{{ $trip->id }} · {{ ucfirst($trip->type ?: 'pickup') }}</p>
                    <small class="text-secondary">{{ $trip->created_at?->format('d M, h:i A') }}</small>
                  </td>
                  <td class="py-3">
                    <p class="mb-0">{{ $trip->student?->name ?? '—' }}</p>
                    <small class="text-secondary">{{ $trip->parent?->name ?? '—' }}</small>
                  </td>
                  <td class="py-3 text-secondary">{{ $trip->driver?->name ?? 'Unassigned' }}</td>
                  <td class="py-3 text-secondary">{{ $trip->city?->name ?? '—' }}</td>
                  <td class="py-3">
                    <span class="badge rounded-pill px-3 py-1" style="{{ $badge }}">{{ str_replace('_', ' ', $trip->status) }}</span>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="text-center py-5 text-muted">No trips found for this period.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
      <x-app-pagination :paginator="$trips" label="trips" />
    </div>
  </div>

  {{-- Money --}}
  <div class="tab-pane fade {{ $activeTab === 'money' ? 'show active' : '' }}" id="rp-pane-money" role="tabpanel" aria-labelledby="rp-tab-money" tabindex="0">
    <div class="rp-tiles">
      @foreach($moneyTiles as $tile)
        <div class="rp-tile rp-tone-{{ $tile['tone'] }}">
          <span class="rp-tile__icon"><i data-lucide="{{ $tile['icon'] }}"></i></span>
          <div class="rp-tile__body">
            <span class="rp-tile__label">{{ $tile['label'] }}</span>
            <strong class="rp-tile__value">{{ $tile['value'] }}</strong>
            <span class="rp-tile__note">{{ $tile['note'] }}</span>
          </div>
        </div>
      @endforeach
    </div>
  </div>

  {{-- Drivers & fleet --}}
  <div class="tab-pane fade {{ $activeTab === 'team' ? 'show active' : '' }}" id="rp-pane-team" role="tabpanel" aria-labelledby="rp-tab-team" tabindex="0">
    <div class="row g-3">
      <div class="col-lg-6">    <div class="card dashboard-card h-100">
      <div class="card-body">
        <div class="dashboard-card-header mb-3">
          <h6 class="card-title mb-0">Top drivers</h6>
        </div>
        @forelse($topDrivers as $index => $driver)
          <div class="d-flex align-items-center justify-content-between {{ $loop->last ? '' : 'mb-3' }}">
            <div class="d-flex align-items-center gap-2">
              <span class="report-rank">{{ $index + 1 }}</span>
              <span class="fw-semibold">{{ $driver['name'] }}</span>
            </div>
            <span class="text-secondary fs-13px">{{ number_format($driver['trips']) }} trips</span>
          </div>
        @empty
          <p class="text-secondary mb-0 py-3 text-center">No assigned trips in this period</p>
        @endforelse
      </div>
    </div></div>
      <div class="col-lg-6">    <div class="card dashboard-card h-100">
      <div class="card-body">
        <div class="dashboard-card-header mb-3">
          <h6 class="card-title mb-0">Busiest cities</h6>
        </div>
        @forelse($topCities as $city)
          @php $cityMax = max(1, $topCities[0]['trips'] ?? 1); @endphp
          <div class="mb-3">
            <div class="d-flex justify-content-between mb-1">
              <span class="fs-13px fw-semibold">{{ $city['name'] }}</span>
              <span class="fs-13px text-secondary">{{ number_format($city['trips']) }} trips</span>
            </div>
            <div class="progress" style="height:6px;">
              <div class="progress-bar" style="width:{{ (int) round(($city['trips'] / $cityMax) * 100) }}%;background:var(--pd-primary);"></div>
            </div>
          </div>
        @empty
          <p class="text-secondary mb-0 py-3 text-center">No city demand in this period</p>
        @endforelse
      </div>
    </div></div>
      <div class="col-lg-6">    <div class="card dashboard-card h-100">
      <div class="card-body">
        <div class="dashboard-card-header mb-3">
          <h6 class="card-title mb-0">Fleet & compliance</h6>
        </div>
        <div class="d-flex flex-column gap-3">
          <div class="d-flex justify-content-between">
            <span class="text-secondary fs-13px">Active vehicles</span>
            <span class="fw-semibold">{{ number_format($snapshot['vehicles_active']) }} / {{ number_format($snapshot['vehicles_total']) }}</span>
          </div>
          <div>
            <div class="d-flex justify-content-between mb-1">
              <span class="text-secondary fs-13px">Fleet assigned</span>
              <span class="fw-semibold">{{ $snapshot['fleet_utilization'] }}%</span>
            </div>
            <div class="progress" style="height:6px;">
              <div class="progress-bar bg-primary" style="width:{{ $snapshot['fleet_utilization'] }}%;"></div>
            </div>
          </div>
          <div class="d-flex justify-content-between">
            <span class="text-secondary fs-13px">Approved drivers</span>
            <span class="fw-semibold">{{ number_format($snapshot['kyc_approved']) }} / {{ number_format($snapshot['drivers']) }}</span>
          </div>
          <div class="d-flex justify-content-between">
            <span class="text-secondary fs-13px">Pending driver KYC</span>
            <span class="fw-semibold text-warning">{{ number_format($snapshot['kyc_pending']) }}</span>
          </div>
          <div class="d-flex justify-content-between">
            <span class="text-secondary fs-13px">Pending vehicle KYC</span>
            <span class="fw-semibold text-warning">{{ number_format($snapshot['vehicle_kyc_pending']) }}</span>
          </div>
          <div class="d-flex justify-content-between">
            <span class="text-secondary fs-13px">Open issues</span>
            <span class="fw-semibold {{ $snapshot['issues_open'] > 0 ? 'text-danger' : '' }}">{{ number_format($snapshot['issues_open']) }}</span>
          </div>
        </div>
      </div>
    </div></div>
      <div class="col-lg-6">    <div class="card dashboard-card h-100">
      <div class="card-body">
        <div class="dashboard-card-header mb-3">
          <h6 class="card-title mb-0">Network coverage</h6>
        </div>
        <div class="row g-3">
          <div class="col-6">
            <p class="text-secondary fs-12px mb-1">Parents</p>
            <h5 class="fw-bold mb-0">{{ number_format($snapshot['parents']) }}</h5>
          </div>
          <div class="col-6">
            <p class="text-secondary fs-12px mb-1">Students</p>
            <h5 class="fw-bold mb-0">{{ number_format($snapshot['students']) }}</h5>
          </div>
          <div class="col-6">
            <p class="text-secondary fs-12px mb-1">Active routes</p>
            <h5 class="fw-bold mb-0">{{ number_format($snapshot['routes_active']) }}</h5>
          </div>
          <div class="col-6">
            <p class="text-secondary fs-12px mb-1">Cities / areas</p>
            <h5 class="fw-bold mb-0">{{ number_format($snapshot['cities']) }} / {{ number_format($snapshot['areas']) }}</h5>
          </div>
        </div>
        <hr class="my-3">
        <p class="text-secondary fs-12px mb-0">Resolved issues this system: {{ number_format($snapshot['issues_resolved']) }}</p>
      </div>
    </div></div>
    </div>
  </div>
</div>

<style>
  .rp-filter-btn {
    display: inline-flex; align-items: center; gap: 8px; height: 38px; padding: 0 14px; font-size: 13px; font-weight: 600;
    color: var(--bs-body-color); background: transparent; border: 1px solid var(--bs-border-color); border-radius: 8px; cursor: pointer;
  }
  .rp-filter-btn:hover { background: rgba(120, 130, 150, .1); }
  .rp-filter-btn [data-lucide], .rp-filter-btn svg { width: 15px; height: 15px; }
  .rp-filter-btn__count { min-width: 20px; height: 20px; padding: 0 6px; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; color: #fff; background: #3b82f6; border-radius: 999px; }

  .rp-filters { padding: 14px 18px 18px; border: 1px solid var(--bs-border-color); border-radius: 12px; background: var(--bs-body-bg); }
  .rp-filters__head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
  .rp-filters__title { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; }
  .rp-filters__title [data-lucide], .rp-filters__title svg { width: 15px; height: 15px; }
  .rp-filters__reset { font-size: 13px; font-weight: 600; text-decoration: none; }
  .rp-filters__grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px 16px; }
  .rp-filters__grid label { display: flex; flex-direction: column; gap: 6px; margin: 0; }
  .rp-filters__grid label > span { font-size: 12px; font-weight: 600; color: var(--bs-secondary-color); }
  .rp-filters__grid .form-select { font-size: 14px; }

  .rp-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; }
  .rp-tile { display: flex; align-items: center; gap: 14px; padding: 18px; border: 1px solid var(--bs-border-color); border-radius: 12px; background: var(--bs-body-bg); }
  .rp-tile__icon {
    flex: none; width: 44px; height: 44px; display: inline-flex; align-items: center; justify-content: center;
    border-radius: 12px; color: var(--tone); background: color-mix(in srgb, var(--tone) 16%, transparent);
  }
  .rp-tile__icon [data-lucide], .rp-tile__icon svg { width: 21px; height: 21px; stroke-width: 1.9; }
  .rp-tile__body { display: flex; flex-direction: column; min-width: 0; line-height: 1.25; }
  .rp-tile__label { font-size: 13px; font-weight: 600; color: var(--bs-secondary-color); }
  .rp-tile__value { font-size: 26px; font-weight: 700; letter-spacing: -.02em; margin: 2px 0; overflow-wrap: anywhere; }
  .rp-tile__note { font-size: 12.5px; color: var(--bs-secondary-color); }
  .rp-tone-blue { --tone: #3b82f6; }
  .rp-tone-green { --tone: #10b981; }
  .rp-tone-teal { --tone: #06b6d4; }
  .rp-tone-orange { --tone: #f97316; }
  .rp-tone-amber { --tone: #d99a06; }
  .rp-tone-red { --tone: #ef4444; }

  .rp-tabs { display: flex; gap: 4px; margin: 0 0 16px; padding: 0; list-style: none; border-bottom: 1px solid var(--bs-border-color); overflow-x: auto; scrollbar-width: none; }
  .rp-tabs__btn {
    display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; margin-bottom: -1px; white-space: nowrap;
    font-size: 14px; font-weight: 600; color: var(--bs-secondary-color); background: none; border: 0; border-bottom: 2px solid transparent; cursor: pointer;
  }
  .rp-tabs__btn [data-lucide], .rp-tabs__btn svg { width: 16px; height: 16px; }
  .rp-tabs__btn:hover { color: var(--bs-body-color); }
  .rp-tabs__btn.is-active, .rp-tabs__btn.active { color: var(--bs-primary, #3b82f6); border-bottom-color: var(--bs-primary, #3b82f6); }
</style>

<script>
  // Remember the chosen tab across filter / period changes by carrying it in the URL.
  (function () {
    var buttons = document.querySelectorAll('.rp-tabs__btn');
    function setTab(id) {
      document.querySelectorAll('#rpFilters input[name=tab], .pd-report-dates input[name=tab]').forEach(function (i) { i.value = id; });
      document.querySelectorAll('.pd-period-tab').forEach(function (a) {
        var url = new URL(a.href, location.href); url.searchParams.set('tab', id); a.href = url.toString();
      });
    }
    buttons.forEach(function (b) { b.addEventListener('shown.bs.tab', function () { setTab(b.dataset.tab); }); });
    setTab('{{ $activeTab }}');
  })();
</script>

<style>
  .report-trend { width: 100%; height: auto; display: block; }
  .report-trend .rt-grid { stroke: #eef0f3; stroke-width: 1; }
  .report-trend .rt-axis { fill: #8b94a3; font-size: 10.5px; }
  .report-trend .rt-dot { fill: #fff; stroke: #1f4e79; stroke-width: 2; }
  .report-trend .rt-dot:hover { fill: #1f4e79; }
  [data-bs-theme="dark"] .report-trend .rt-grid { stroke: rgba(255,255,255,.08); }
  .pd-report-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px 16px;
    padding: 8px;
    background: var(--pd-theme-card, #fff);
    border: 1px solid rgba(226, 232, 244, 0.95);
    border-radius: 8px;
  }
  .pd-period-tabs {
    display: inline-flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px;
    padding: 4px;
    background: #f3f5f9;
    border-radius: 8px;
  }
  .pd-period-tab {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 34px;
    padding: 0 14px;
    border-radius: 6px;
    color: #5b6b82;
    font-size: 13px;
    font-weight: 600;
    line-height: 1;
    text-decoration: none;
    white-space: nowrap;
    transition: background-color 0.16s ease, color 0.16s ease, box-shadow 0.16s ease;
  }
  .pd-period-tab:hover {
    color: #1f4e79;
    background: rgba(255, 255, 255, 0.7);
  }
  .pd-period-tab.is-active {
    color: #1f4e79;
    background: #fff;
    box-shadow: 0 1px 4px rgba(80, 100, 160, 0.14);
  }
  .pd-report-dates {
    display: flex;
    align-items: center;
    flex-wrap: nowrap;
    gap: 8px;
    margin-left: auto;
  }
  .pd-date-input {
    width: 148px !important;
    flex: 0 0 148px;
    height: 36px;
    padding: 0 10px;
    border: 1px solid #e4eaf4;
    border-radius: 8px;
    background: #fff;
    color: #1d3557;
    font-size: 13px;
    font-weight: 600;
  }
  .pd-date-input:focus {
    outline: 0;
    border-color: #1f4e79;
    box-shadow: 0 0 0 3px rgba(31, 78, 121, 0.14);
  }
  .pd-date-sep {
    color: #8a96a8;
    font-size: 12px;
    font-weight: 600;
    flex: 0 0 auto;
  }
  .pd-date-apply {
    height: 36px;
    padding: 0 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
  }
  .report-chart-bar {
    width: 100%;
    max-width: 28px;
    border-radius: 6px 6px 2px 2px;
    background: rgba(29, 53, 87, 0.18);
  }
  .report-chart-bar.is-filled {
    background: var(--pd-primary);
  }
  .report-chart-value {
    font-size: 10px;
    font-weight: 700;
    color: #64748b;
    min-height: 14px;
  }
  .report-chart-label {
    font-size: 10px;
    margin-top: 6px;
    white-space: nowrap;
  }
  .report-rank {
    width: 24px;
    height: 24px;
    border-radius: 8px;
    background: #eef2f7;
    color: #1d3557;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 700;
  }
  [data-bs-theme="dark"] .pd-report-toolbar {
    background: var(--pd-theme-card, #1e2129);
    border-color: var(--pd-theme-border, rgba(255, 255, 255, 0.08));
    box-shadow: none;
  }
  [data-bs-theme="dark"] .pd-period-tabs {
    background: rgba(255, 255, 255, 0.06);
  }
  [data-bs-theme="dark"] .pd-period-tab {
    color: #c8d0dc;
  }
  [data-bs-theme="dark"] .pd-period-tab:hover {
    color: #fff;
    background: rgba(255, 255, 255, 0.08);
  }
  [data-bs-theme="dark"] .pd-period-tab.is-active {
    color: #fff;
    background: rgba(31, 78, 121, 0.28);
    box-shadow: none;
  }
  [data-bs-theme="dark"] .pd-date-input {
    background: rgba(255, 255, 255, 0.04);
    border-color: rgba(255, 255, 255, 0.12);
    color: #f4f7fb;
  }
  [data-bs-theme="dark"] .pd-date-sep {
    color: #8b97ab;
  }
  [data-bs-theme="dark"] .report-chart-bar {
    background: rgba(230, 57, 70, 0.18);
  }
  [data-bs-theme="dark"] .report-chart-bar.is-filled {
    background: var(--pd-primary);
  }
  [data-bs-theme="dark"] .report-rank {
    background: #2a3140;
    color: #f1f5f9;
  }
  @media (max-width: 767px) {
    .pd-report-dates {
      width: 100%;
      margin-left: 0;
      flex-wrap: wrap;
    }
    .pd-date-input {
      width: calc(50% - 20px) !important;
      flex: 1 1 calc(50% - 20px);
    }
  }
</style>
@endsection
