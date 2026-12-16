@extends('layout.master')

@push('style')
<style>
  .cg-card { border-radius: 12px; }
  .cg-card > .card-body { display: flex; flex-direction: column; }
  .cg-card form { display: flex; flex-direction: column; flex: 1 1 auto; }
  .cg-foot { margin-top: auto; padding-top: 22px; }
  .cg-card .charge-fare-chart { flex: 0 0 auto; }
  .cg-section + .cg-section { margin-top: 22px; padding-top: 22px; border-top: 1px solid #eef0f3; }
  .cg-title { font-size: 13.5px; font-weight: 600; margin: 0; }
  .cg-hint { font-size: 12.5px; color: #8b94a3; margin: 2px 0 12px; }
  .cg-card .form-label { font-size: 12.5px; color: #6b7280; margin-bottom: 4px; }
  .cg-toggle { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 12px 14px; border: 1px solid #e5e7eb; border-radius: 10px; }
  .cg-toggle .form-check-input { width: 2.4em; height: 1.3em; margin: 0; cursor: pointer; }
  .cg-foot { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 22px; }
  .cg-pill { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #f3f4f6; color: #6b7280; }
  .cg-pill::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: #9ca3af; }
  .cg-pill.is-active { background: rgba(34,197,94,.12); color: #15803d; }
  .cg-pill.is-active::before { background: #22c55e; }
  .cg-calc { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; padding: 16px 18px; border-radius: 10px; background: #f6f8fb; margin: 14px 0 8px; }
  .cg-calc .form-control { width: 110px; }
  .cg-calc-result { text-align: right; }
  .cg-calc-result span { display: block; font-size: 12px; color: #8b94a3; }
  .cg-calc-result strong { font-size: 24px; font-weight: 700; letter-spacing: -.02em; color: #1f4e79; }
  .charge-fare-chart { min-height: 230px; }
  .cg-tiles { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-top: auto; padding-top: 12px; }
  .cg-tile { padding: 10px 12px; border: 1px solid #e5e7eb; border-radius: 10px; }
  .cg-tile span { display: block; font-size: 11.5px; color: #8b94a3; }
  .cg-tile strong { display: block; font-size: 14px; font-weight: 600; margin-top: 2px; }
  @media (max-width: 575px) { .cg-tiles { grid-template-columns: repeat(2, 1fr); } }
  html[data-bs-theme="dark"] .cg-section + .cg-section, html[data-bs-theme="dark"] .cg-toggle, html[data-bs-theme="dark"] .cg-tile { border-color: rgba(255,255,255,.09); }
  html[data-bs-theme="dark"] .cg-calc { background: rgba(255,255,255,.05); }
  html[data-bs-theme="dark"] .cg-calc-result strong { color: #9db8d6; }
  html[data-bs-theme="dark"] .cg-pill { background: rgba(255,255,255,.08); }
</style>
@endpush

@section('content')
@php
  $rateVal = (float) old('per_km_rate', $charge->per_km_rate);
  $cur = old('currency', $charge->currency);
  $isOn = old('is_active', $charge->is_active);
@endphp
<div class="grid-margin">
  <h4 class="mb-1">Pick-Drop Charges</h4>
  <p class="text-secondary mb-0">Parents and self riders pay in advance. Drivers are paid by PickDrop at month end at a fixed rate.</p>
</div>

<div class="row g-3 align-items-stretch">
  <div class="col-xl-5">
    <div class="card cg-card h-100">
      <div class="card-body">
        <form action="{{ route('charges.update') }}" method="POST">
          @csrf
          @method('PUT')

          <div class="cg-section">
            <h6 class="cg-title">Customer fare</h6>
            <p class="cg-hint">Charged when a driver accepts. Service starts after this payment.</p>
            <div class="row g-3">
              <div class="col-7">
                <label class="form-label" for="perKmRateInput">Rate per KM <span class="text-danger">*</span></label>
                <input type="number" step="0.01" min="0" id="perKmRateInput" name="per_km_rate"
                       class="form-control @error('per_km_rate') is-invalid @enderror"
                       value="{{ $rateVal }}" placeholder="e.g. 55.00" required>
                @error('per_km_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-5">
                <label class="form-label" for="currencyInput">Currency <span class="text-danger">*</span></label>
                <input type="text" id="currencyInput" name="currency" maxlength="10"
                       class="form-control @error('currency') is-invalid @enderror"
                       value="{{ $cur }}" placeholder="PKR" required>
                @error('currency')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
            </div>
          </div>

          <div class="cg-section">
            <h6 class="cg-title">Driver payout</h6>
            <p class="cg-hint">Fixed amount paid to each driver at month end, per month of service.</p>
            <label class="form-label" for="driverMonthly">Monthly rate <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0" id="driverMonthly" name="driver_monthly_rate"
                   class="form-control @error('driver_monthly_rate') is-invalid @enderror"
                   value="{{ old('driver_monthly_rate', $charge->driver_monthly_rate ?? 0) }}" placeholder="e.g. 25000.00" required>
            @error('driver_monthly_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>

          <div class="cg-section">
            <div class="cg-toggle">
              <div>
                <div class="cg-title">Distance-based pricing</div>
                <div class="cg-hint mb-0">Turn off to stop charging by distance.</div>
              </div>
              <div class="form-check form-switch p-0 m-0">
                <input class="form-check-input" type="checkbox" role="switch" id="isActiveSwitch" name="is_active" value="1" {{ $isOn ? 'checked' : '' }}>
              </div>
            </div>
          </div>

          <div class="cg-foot">
            <span class="text-secondary small">
              @if($charge->updated_at) Last saved {{ $charge->updated_at->diffForHumans() }} @endif
            </span>
            <button type="submit" class="btn btn-primary">Save changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-xl-7">
    <div class="card cg-card h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start gap-3">
          <div>
            <h6 class="cg-title">Fare preview</h6>
            <p class="cg-hint mb-0">Updates live as you change the rate. Fare = distance × rate per KM.</p>
          </div>
          <span class="cg-pill {{ $isOn ? 'is-active' : '' }}" id="chargeStatusText">{{ $isOn ? 'Active' : 'Inactive' }}</span>
        </div>

        <div class="cg-calc">
          <div>
            <label class="form-label" for="estimateDistanceInput">Try a distance (KM)</label>
            <input type="number" min="1" step="0.1" value="8" id="estimateDistanceInput" class="form-control" placeholder="8">
          </div>
          <div class="cg-calc-result">
            <span>Estimated fare</span>
            <strong id="estimateFareText">{{ $cur }} {{ number_format(8 * $rateVal, 2) }}</strong>
          </div>
        </div>

        <div id="chargeFareChart" class="charge-fare-chart"></div>

        <div class="cg-tiles">
          @foreach([1, 5, 10, 20] as $km)
            <div class="cg-tile"><span>{{ $km }} KM</span><strong data-distance-preview="{{ $km }}">0</strong></div>
          @endforeach
        </div>
        {{-- kept for the live-update script --}}
        <span id="typicalFareText" class="d-none"></span><span id="insightRateText" class="d-none"></span>
      </div>
    </div>
  </div>
</div>
@endsection

@push('plugin-scripts')
  <script src="{{ asset('build/plugins/apexcharts/apexcharts.min.js') }}"></script>
@endpush

@push('custom-scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const chartEl = document.querySelector('#chargeFareChart');
  const rateInput = document.querySelector('#perKmRateInput');
  const currencyInput = document.querySelector('#currencyInput');
  const activeInput = document.querySelector('#isActiveSwitch');
  const statusText = document.querySelector('#chargeStatusText');
  const previewItems = document.querySelectorAll('[data-distance-preview]');
  const estimateDistanceInput = document.querySelector('#estimateDistanceInput');
  const estimateFareText = document.querySelector('#estimateFareText');
  const typicalFareText = document.querySelector('#typicalFareText');
  const insightRateText = document.querySelector('#insightRateText');
  const distances = [1, 2, 3, 5, 7, 10, 15, 20];

  if (!chartEl || typeof ApexCharts === 'undefined') return;

  const getThemeColors = function () {
    const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';

    return {
      text: isDark ? '#c7d0de' : '#64748b',
      heading: isDark ? '#f4f7fb' : '#172033',
      grid: isDark ? 'rgba(255,255,255,0.08)' : '#edf1f7',
      fill: isDark ? 'rgba(69, 123, 157, 0.22)' : 'rgba(69, 123, 157, 0.16)'
    };
  };

  const getRate = function () {
    return Math.max(parseFloat(rateInput.value || 0), 0);
  };

  const getCurrency = function () {
    return (currencyInput.value || 'PKR').trim().toUpperCase();
  };

  const formatFare = function (amount) {
    return `${getCurrency()} ${Number(amount).toLocaleString(undefined, {
      minimumFractionDigits: amount % 1 === 0 ? 0 : 2,
      maximumFractionDigits: 2
    })}`;
  };

  const getFareData = function () {
    const rate = getRate();
    return distances.map(function (distance) {
      return Number((distance * rate).toFixed(2));
    });
  };

  const buildOptions = function () {
    const colors = getThemeColors();

    return {
      chart: {
        type: 'area',
        height: 248,
        toolbar: { show: false },
        zoom: { enabled: false },
        foreColor: colors.text,
        fontFamily: 'Inter, sans-serif'
      },
      series: [{
        name: 'Fare',
        data: getFareData()
      }],
      colors: ['#457b9d'],
      dataLabels: { enabled: false },
      stroke: {
        curve: 'smooth',
        width: 3
      },
      fill: {
        type: 'gradient',
        gradient: {
          shadeIntensity: 1,
          opacityFrom: 0.35,
          opacityTo: 0.04,
          stops: [0, 90, 100]
        }
      },
      markers: {
        size: 4,
        strokeWidth: 2,
        strokeColors: '#ffffff',
        hover: { size: 6 }
      },
      grid: {
        borderColor: colors.grid,
        strokeDashArray: 4,
        padding: { left: 8, right: 16 }
      },
      xaxis: {
        categories: distances.map(function (distance) {
          return `${distance} KM`;
        }),
        axisBorder: { show: false },
        axisTicks: { show: false }
      },
      yaxis: {
        labels: {
          formatter: function (value) {
            return formatFare(value);
          }
        }
      },
      tooltip: {
        y: {
          formatter: function (value) {
            return formatFare(value);
          }
        }
      }
    };
  };

  const chart = new ApexCharts(chartEl, buildOptions());
  chart.render();

  const updatePreview = function () {
    const rate = getRate();
    const isActive = activeInput.checked;

    previewItems.forEach(function (item) {
      const distance = parseFloat(item.dataset.distancePreview || 0);
      item.textContent = formatFare(distance * rate);
    });

    statusText.textContent = isActive ? 'Active' : 'Inactive';
    statusText.classList.toggle('is-active', isActive);
    

    const exampleDistance = Math.max(parseFloat((estimateDistanceInput && estimateDistanceInput.value) || 8), 0);
    if (estimateFareText) {
      estimateFareText.textContent = formatFare(exampleDistance * rate);
    }
    if (typicalFareText) {
      typicalFareText.textContent = formatFare(8 * rate);
    }
    if (insightRateText) {
      insightRateText.textContent = formatFare(rate);
    }

    chart.updateOptions(buildOptions(), false, true);
  };

  rateInput.addEventListener('input', updatePreview);
  currencyInput.addEventListener('input', updatePreview);
  activeInput.addEventListener('change', updatePreview);
  if (estimateDistanceInput) {
    estimateDistanceInput.addEventListener('input', updatePreview);
  }

  new MutationObserver(updatePreview).observe(document.documentElement, {
    attributes: true,
    attributeFilter: ['data-bs-theme']
  });

  updatePreview();
});
</script>
@endpush
