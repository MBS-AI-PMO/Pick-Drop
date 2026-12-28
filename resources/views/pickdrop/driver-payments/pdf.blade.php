<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>{{ $invoice->invoice_number }}</title>
  <style>
    body { font-family: Helvetica, Arial, sans-serif; color: #172033; font-size: 13px; margin: 0; padding: 28px 32px; }
    h1 { font-size: 26px; margin: 0 0 4px; }
    h2 { font-size: 16px; margin: 0 0 8px; }
    .muted { color: #64748b; }
    .top { width: 100%; margin-bottom: 28px; }
    .top td { vertical-align: top; }
    .right { text-align: right; }
    .badge { display: inline-block; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: bold; }
    .paid { background: #d1fae5; color: #065f46; }
    .unpaid { background: #fef9c3; color: #92400e; }
    .box { width: 100%; border-collapse: collapse; margin-top: 8px; }
    .box th { text-align: left; font-size: 11px; color: #64748b; text-transform: uppercase; padding: 8px 0; border-bottom: 1px solid #172033; }
    .box td { padding: 12px 0; border-bottom: 1px solid #e5e7eb; }
    .totals { width: 280px; margin-left: auto; margin-top: 16px; border-collapse: collapse; }
    .totals td { padding: 8px 0; border-bottom: 1px solid #e5e7eb; }
    .totals .grand td { border-bottom: 0; font-weight: bold; font-size: 16px; padding-top: 12px; }
    .note { margin-top: 28px; color: #64748b; font-size: 12px; line-height: 1.5; }
  </style>
</head>
<body>
  <table class="top">
    <tr>
      <td>
        <h1>Driver payment</h1>
        <div class="muted">PickDrop</div>
      </td>
      <td class="right">
        <div style="font-size: 18px; font-weight: bold;">{{ $invoice->invoice_number }}</div>
        <div class="muted">{{ $invoice->created_at?->format('d M Y') }}</div>
        <div style="margin-top: 8px;">
          <span class="badge {{ $invoice->isPaid() ? 'paid' : 'unpaid' }}">{{ $invoice->statusLabel() }}</span>
        </div>
      </td>
    </tr>
  </table>

  <table class="top">
    <tr>
      <td>
        <div class="muted">Driver</div>
        <h2>{{ $invoice->driver_name }}</h2>
        <div>{{ $invoice->driver_phone ?: '—' }}</div>
        <div class="muted">{{ $invoice->driver_email ?: '' }}</div>
      </td>
      <td class="right">
        <div class="muted">Month</div>
        <h2>{{ $invoice->monthLabel() }}</h2>
        @if($invoice->isPaid())
          <div class="muted">Paid {{ $invoice->paid_at?->format('d M Y') }}</div>
        @endif
      </td>
    </tr>
  </table>

  <table class="box">
    <thead>
      <tr>
        <th>Description</th>
        <th class="right">Trips</th>
        <th class="right">Kilometres</th>
        <th class="right">Per KM</th>
        <th class="right">Amount</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>Completed trips in {{ $invoice->monthLabel() }}</td>
        <td class="right">{{ $invoice->total_trips }}</td>
        <td class="right">{{ number_format((float) $invoice->total_km, 2) }}</td>
        <td class="right">PKR {{ number_format((float) $invoice->per_km_rate, 2) }}</td>
        <td class="right">{{ $invoice->formattedPayment() }}</td>
      </tr>
    </tbody>
  </table>

  <table class="totals">
    <tr>
      <td>Total KM</td>
      <td class="right">{{ number_format((float) $invoice->total_km, 2) }}</td>
    </tr>
    <tr>
      <td>Per KM rate</td>
      <td class="right">PKR {{ number_format((float) $invoice->per_km_rate, 2) }}</td>
    </tr>
    <tr class="grand">
      <td>Total payment</td>
      <td class="right">{{ $invoice->formattedPayment() }}</td>
    </tr>
  </table>

  <p class="note">
    Total payment = total kilometres × per KM rate.
    These figures were saved when the invoice was generated and do not change if later trips or rates change.
  </p>
</body>
</html>
