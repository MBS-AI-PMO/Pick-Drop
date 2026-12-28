@extends('layout.master')
@section('page-content-class', 'container-fluid')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap grid-margin gap-2">
  <div>
    <h4 class="mb-1">Driver Payments</h4>
    <p class="text-secondary mb-0">Pick a driver and month. Payment is the kilometres from their completed trips times the rate you enter.</p>
  </div>
</div>

<div class="card mb-4">
  <div class="card-body">
    <form method="GET" action="{{ route('driver-payroll.index') }}" class="row g-3 align-items-end">
      @if(request('status'))
        <input type="hidden" name="status" value="{{ request('status') }}">
      @endif
      @if(request('invoice_month'))
        <input type="hidden" name="invoice_month" value="{{ request('invoice_month') }}">
      @endif
      <div class="col-md-5">
        <label class="form-label fw-semibold" for="driverId">Driver</label>
        <select id="driverId" name="driver_id" class="form-select" required>
          <option value="">Select driver</option>
          @foreach($drivers as $driver)
            <option value="{{ $driver->id }}" {{ (int) ($selected?->id) === (int) $driver->id ? 'selected' : '' }}>
              {{ $driver->name }}@if($driver->phone) · {{ $driver->phone }}@endif
            </option>
          @endforeach
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold" for="payMonth">Month</label>
        <input id="payMonth" type="month" name="month" class="form-control" value="{{ $month }}" required>
      </div>
      <div class="col-md-auto">
        <button type="submit" class="btn btn-outline-primary">Calculate</button>
      </div>
    </form>
  </div>
</div>

@if($selected && $preview)
  <div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
      <h6 class="mb-0">{{ $selected->name }} · {{ $preview['month_label'] }}</h6>
      @if($existing)
        <span class="badge rounded-pill px-3 py-2" style="{{ $existing->isPaid() ? 'background:#d1fae5;color:#065f46;' : 'background:#fef9c3;color:#92400e;' }}">
          {{ $existing->invoice_number }} · {{ $existing->statusLabel() }}
        </span>
      @endif
    </div>
    <div class="card-body">
      @if($existing)
        <p class="text-secondary mb-3">This month already has an invoice. The kilometres and rate below are the ones saved when it was created.</p>
        <div class="row g-3 mb-3">
          <div class="col-md-3">
            <p class="text-secondary fs-12px mb-1">Completed trips</p>
            <h4 class="mb-0">{{ $existing->total_trips }}</h4>
          </div>
          <div class="col-md-3">
            <p class="text-secondary fs-12px mb-1">Total KM</p>
            <h4 class="mb-0">{{ number_format((float) $existing->total_km, 2) }}</h4>
          </div>
          <div class="col-md-3">
            <p class="text-secondary fs-12px mb-1">Per KM rate</p>
            <h4 class="mb-0">PKR {{ number_format((float) $existing->per_km_rate, 2) }}</h4>
          </div>
          <div class="col-md-3">
            <p class="text-secondary fs-12px mb-1">Total payment</p>
            <h4 class="mb-0">{{ $existing->formattedPayment() }}</h4>
          </div>
        </div>
        <a href="{{ route('driver-payments.invoices.pdf', $existing) }}" class="btn btn-primary">Download PDF</a>
      @else
        <p class="text-secondary fs-13px mb-3">
          Each completed day is one trip. A round trip counts the route both ways.
          @if($preview['missing_distance'] > 0)
            {{ $preview['missing_distance'] }} trip{{ $preview['missing_distance'] === 1 ? '' : 's' }} have no saved route distance, so they add 0 km.
          @endif
        </p>
        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <p class="text-secondary fs-12px mb-1">Completed trips</p>
            <h4 class="mb-0">{{ $preview['total_trips'] }}</h4>
          </div>
          <div class="col-md-4">
            <p class="text-secondary fs-12px mb-1">Total KM</p>
            <h4 class="mb-0" id="totalKmValue">{{ number_format((float) $preview['total_km'], 2) }}</h4>
          </div>
          <div class="col-md-4">
            <p class="text-secondary fs-12px mb-1">Total payment</p>
            <h4 class="mb-0" id="paymentTotal">PKR 0.00</h4>
          </div>
        </div>

        @if($preview['total_trips'] < 1)
          <div class="alert alert-warning mb-0">No completed trips in {{ $preview['month_label'] }}. An invoice can be generated after the driver finishes trips.</div>
        @else
          <form method="POST" action="{{ route('driver-payments.invoices.store') }}" class="row g-3 align-items-end">
            @csrf
            <input type="hidden" name="driver_id" value="{{ $selected->id }}">
            <input type="hidden" name="month" value="{{ $month }}">
            <div class="col-md-4">
              <label class="form-label fw-semibold" for="perKmRate">Per KM rate (PKR)</label>
              <input
                id="perKmRate"
                type="number"
                name="per_km_rate"
                class="form-control @error('per_km_rate') is-invalid @enderror"
                min="0.01"
                step="0.01"
                value="{{ old('per_km_rate', $defaultRate > 0 ? number_format($defaultRate, 2, '.', '') : '') }}"
                placeholder="e.g. 55.00"
                required>
              @error('per_km_rate')
                <div class="invalid-feedback">{{ $message }}</div>
              @enderror
            </div>
            <div class="col-md-auto">
              <button type="submit" class="btn btn-primary">Generate Invoice</button>
            </div>
          </form>
        @endif

        @if(count($preview['trips']) > 0)
          <div class="table-responsive mt-4">
            <table class="table align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Date</th>
                  <th>Trip</th>
                  <th class="text-end">Route km</th>
                  <th class="text-end">Counted km</th>
                </tr>
              </thead>
              <tbody>
                @foreach($preview['trips'] as $trip)
                  <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($trip['date'])->format('d M Y') }}</td>
                    <td>
                      {{ $trip['student'] }}
                      @if($trip['round_trip'])
                        <span class="text-secondary fs-12px">· round trip</span>
                      @endif
                    </td>
                    <td class="text-end">{{ number_format($trip['route_km'], 2) }}</td>
                    <td class="text-end fw-semibold">{{ number_format($trip['counted_km'], 2) }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      @endif
    </div>
  </div>
@endif

<div class="card mb-3">
  <div class="card-body py-3">
    <form method="GET" action="{{ route('driver-payroll.index') }}">
      @if($selected)
        <input type="hidden" name="driver_id" value="{{ $selected->id }}">
        <input type="hidden" name="month" value="{{ $month }}">
      @endif
      <div class="row g-2 align-items-center">
        <div class="col-md-3">
          <select class="form-select" name="status" onchange="this.form.submit()">
            <option value="">All statuses</option>
            <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
            <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
          </select>
        </div>
        <div class="col-md-3">
          <input type="month" name="invoice_month" class="form-control" value="{{ request('invoice_month') }}" onchange="this.form.submit()">
        </div>
        @if(request()->hasAny(['status', 'invoice_month']))
          <div class="col-auto">
            <a href="{{ route('driver-payroll.index', array_filter(['driver_id' => $selected?->id, 'month' => $selected ? $month : null])) }}" class="btn btn-outline-danger">Clear</a>
          </div>
        @endif
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h6 class="mb-0">Payment invoices</h6>
  </div>
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th class="py-3 ps-3">Invoice</th>
          <th class="py-3">Driver</th>
          <th class="py-3">Month</th>
          <th class="py-3">Trips</th>
          <th class="py-3">KM</th>
          <th class="py-3">Rate</th>
          <th class="py-3">Payment</th>
          <th class="py-3">Status</th>
          <th class="py-3 text-end pe-3">Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($invoices as $invoice)
          <tr>
            <td class="fw-semibold ps-3">{{ $invoice->invoice_number }}</td>
            <td>
              <div>{{ $invoice->driver_name }}</div>
              <small class="text-muted">{{ $invoice->driver_phone ?: $invoice->driver_email }}</small>
            </td>
            <td>{{ $invoice->monthLabel() }}</td>
            <td>{{ $invoice->total_trips }}</td>
            <td>{{ number_format((float) $invoice->total_km, 2) }}</td>
            <td>PKR {{ number_format((float) $invoice->per_km_rate, 2) }}</td>
            <td class="fw-bold">{{ $invoice->formattedPayment() }}</td>
            <td>
              <span class="badge rounded-pill px-3 py-1" style="{{ $invoice->isPaid() ? 'background:#d1fae5;color:#065f46;' : 'background:#fef9c3;color:#92400e;' }}">
                {{ $invoice->statusLabel() }}
              </span>
            </td>
            <td class="text-end pe-3">
              <div class="d-inline-flex gap-2">
                <a href="{{ route('driver-payments.invoices.pdf', $invoice) }}" class="btn btn-sm btn-outline-secondary">PDF</a>
                @unless($invoice->isPaid())
                  <form method="POST" action="{{ route('driver-payments.invoices.pay', $invoice) }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-primary">Mark paid</button>
                  </form>
                @endunless
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="9" class="text-center py-5 text-secondary">
              <p class="mb-1 fw-semibold">No payment invoices yet</p>
              <span class="fs-13px">Generate one from a driver and month above.</span>
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <x-app-pagination :paginator="$invoices" label="invoices" />
</div>

@endsection

@push('custom-scripts')
@if($preview && ! $existing && $preview['total_trips'] > 0)
<script>
  (function () {
    var km = {{ json_encode((float) $preview['total_km']) }};
    var rate = document.getElementById('perKmRate');
    var total = document.getElementById('paymentTotal');
    if (!rate || !total) return;
    function paint() {
      var value = Math.max(0, parseFloat(rate.value) || 0);
      var amount = Math.round(km * value * 100) / 100;
      total.textContent = 'PKR ' + amount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    rate.addEventListener('input', paint);
    paint();
  })();
</script>
@endif
@endpush
