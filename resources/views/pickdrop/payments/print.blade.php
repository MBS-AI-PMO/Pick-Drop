<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $invoice->isPaid() ? 'Receipt' : 'Invoice' }} {{ $invoice->invoice_number }}</title>
  <style>
    :root { --ink: #101828; --muted: #667085; --line: #e4e7ec; --soft: #f7f8fa; --accent: #1f4e79; --ok: #067647; --ok-bg: #ecfdf3; --due: #b54708; --due-bg: #fffaeb; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    html, body { margin: 0; padding: 0; }
    body { font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif; color: var(--ink); background: #eef0f4; font-size: 14px; line-height: 1.5; }

    .toolbar { max-width: 820px; margin: 0 auto; padding: 20px 16px 0; display: flex; gap: 10px; justify-content: flex-end; }
    .toolbar a, .toolbar button {
      display: inline-flex; align-items: center; height: 38px; padding: 0 16px; border: 1px solid #d0d5dd; border-radius: 8px;
      background: #fff; color: var(--ink); font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none;
    }
    .toolbar .primary { background: var(--accent); border-color: var(--accent); color: #fff; }
    .toolbar a:hover, .toolbar button:hover { filter: brightness(.96); }

    .sheet { max-width: 820px; margin: 16px auto 48px; background: #fff; border-radius: 14px; box-shadow: 0 6px 24px rgba(16, 24, 40, .08); overflow: hidden; }
    .sheet::before { content: ''; display: block; height: 8px; background: var(--accent); }
    .inner { padding: 36px 44px 40px; }

    .top { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; }
    .brand { display: flex; align-items: center; gap: 12px; }
    .brand img { max-height: 44px; max-width: 160px; }
    .brand-name { font-size: 20px; font-weight: 700; letter-spacing: -.01em; }
    .doc { text-align: right; }
    .doc h1 { margin: 0; font-size: 30px; line-height: 1.1; letter-spacing: -.02em; text-transform: uppercase; color: var(--accent); }
    .badge { display: inline-block; margin-top: 8px; padding: 3px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
    .badge.paid { color: var(--ok); background: var(--ok-bg); }
    .badge.due { color: var(--due); background: var(--due-bg); }

    .facts { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0; margin: 28px 0; border: 1px solid var(--line); border-radius: 10px; background: var(--soft); }
    .fact { padding: 14px 18px; }
    .fact + .fact { border-left: 1px solid var(--line); }
    .fact span { display: block; font-size: 11.5px; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; color: var(--muted); }
    .fact strong { display: block; margin-top: 2px; font-size: 15px; }
    .fact.total strong { font-size: 18px; color: var(--accent); }

    .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 32px; margin-bottom: 28px; }
    .parties h3 { margin: 0 0 6px; font-size: 11.5px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--muted); }
    .parties .name { font-weight: 600; font-size: 15px; }
    .muted { color: var(--muted); }

    table { width: 100%; border-collapse: collapse; }
    .items th { padding: 10px 12px; font-size: 11.5px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--muted); text-align: left; background: var(--soft); border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
    .items td { padding: 14px 12px; vertical-align: top; border-bottom: 1px solid var(--line); }
    .items .right, .totals .right { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .items .qty { width: 64px; }
    .items .price { width: 140px; }
    .items .amount { width: 150px; }

    .bottom { display: grid; grid-template-columns: 1fr 300px; gap: 32px; margin-top: 20px; align-items: start; }
    .notes { font-size: 13px; color: var(--muted); }
    .notes p { margin: 0 0 10px; }
    .totals td { padding: 8px 0; }
    .totals tr + tr td { border-top: 1px solid var(--line); }
    .totals .grand td { padding-top: 14px; border-top: 2px solid var(--ink); font-size: 17px; font-weight: 700; }
    .totals .grand.paid td { color: var(--ok); }

    h2 { margin: 32px 0 10px; font-size: 13px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--muted); }
    .foot { margin-top: 36px; padding-top: 18px; border-top: 1px solid var(--line); text-align: center; font-size: 12.5px; color: var(--muted); }
    .foot strong { color: var(--ink); }

    @media (max-width: 640px) {
      .inner { padding: 24px 18px 28px; }
      .top, .bottom, .parties { grid-template-columns: 1fr; flex-direction: column; }
      .doc { text-align: left; }
      .facts { grid-template-columns: 1fr; }
      .fact + .fact { border-left: 0; border-top: 1px solid var(--line); }
      .items .price, .items .qty { display: none; }
    }
    @media print {
      @page { margin: 14mm; }
      body { background: #fff; }
      .toolbar { display: none !important; }
      .sheet { margin: 0; max-width: none; box-shadow: none; border-radius: 0; }
      .inner { padding: 24px 0 0; }
      tr, .facts, .parties, .totals { break-inside: avoid; }
    }
  </style>
</head>
<body>
  @php
    $isReceipt = $invoice->isPaid();
    $company = $settings->company_name ?: 'PickDrop';
    $logo = \App\Models\PlatformSetting::current()->logoUrl();
    $dateOf = fn ($d) => optional($d)->format('d M Y');
    $paidOn = $dateOf($invoice->paid_at ?? $invoice->issue_date);
    $amountNow = $isReceipt
      ? $invoice->formatMoney((float) $invoice->amount_paid)
      : $invoice->formatMoney($invoice->balance() > 0 ? $invoice->balance() : (float) $invoice->total);
  @endphp

  <div class="toolbar">
    <a href="{{ route('payments.show', $invoice) }}">Back</a>
    <button type="button" class="primary" onclick="window.print()">Print / Save PDF</button>
  </div>

  <div class="sheet">
    <div class="inner">
      <div class="top">
        <div class="brand">
          @if($logo)<img src="{{ $logo }}" alt="">@endif
          <span class="brand-name">{{ $company }}</span>
        </div>
        <div class="doc">
          <h1>{{ $isReceipt ? 'Receipt' : 'Invoice' }}</h1>
          <span class="badge {{ $isReceipt ? 'paid' : 'due' }}">{{ $isReceipt ? 'Paid' : 'Payment due' }}</span>
        </div>
      </div>

      <div class="facts">
        <div class="fact">
          <span>{{ $isReceipt ? 'Receipt no.' : 'Invoice no.' }}</span>
          <strong>{{ $invoice->invoice_number }}</strong>
        </div>
        <div class="fact">
          <span>{{ $isReceipt ? 'Date paid' : 'Due date' }}</span>
          <strong>{{ $isReceipt ? $paidOn : $dateOf($invoice->due_date) }}</strong>
        </div>
        <div class="fact total">
          <span>{{ $isReceipt ? 'Amount paid' : 'Amount due' }}</span>
          <strong>{{ $amountNow }}</strong>
        </div>
      </div>

      <div class="parties">
        <div>
          <h3>From</h3>
          <div class="name">{{ $company }}</div>
          @if($settings->company_address)<div class="muted">{{ $settings->company_address }}</div>@endif
          @if($settings->company_email)<div class="muted">{{ $settings->company_email }}</div>@endif
          @if($settings->company_phone)<div class="muted">{{ $settings->company_phone }}</div>@endif
        </div>
        <div>
          <h3>Billed to</h3>
          <div class="name">{{ $invoice->customer?->name ?: 'Customer' }}</div>
          @if($invoice->customer?->email)<div class="muted">{{ $invoice->customer->email }}</div>@endif
          @if($invoice->student)<div class="muted">Student: {{ $invoice->student->name }}</div>@endif
          @if(! $isReceipt)<div class="muted">Issued {{ $dateOf($invoice->issue_date) }}</div>@endif
        </div>
      </div>

      <table class="items">
        <thead>
          <tr>
            <th>Description</th>
            <th class="right qty">Qty</th>
            <th class="right price">Unit price</th>
            <th class="right amount">Amount</th>
          </tr>
        </thead>
        <tbody>
          @forelse($invoice->items as $item)
            <tr>
              <td>{{ $item->description }}</td>
              <td class="right qty">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td>
              <td class="right price">{{ $invoice->formatMoney((float) $item->unit_price) }}</td>
              <td class="right amount">{{ $invoice->formatMoney((float) $item->total) }}</td>
            </tr>
          @empty
            <tr><td colspan="4" class="muted">No line items</td></tr>
          @endforelse
        </tbody>
      </table>

      <div class="bottom">
        <div class="notes">
          @if($settings->hasBankDetails() && $invoice->isPayable())
            <p><strong style="color:var(--ink);">How to pay</strong><br>
              Bank transfer to {{ $settings->bank_name }}, {{ $settings->bank_account_title }},
              A/C {{ $settings->bank_account_number }}@if($settings->bank_iban), IBAN {{ $settings->bank_iban }}@endif.
              Use {{ $invoice->invoice_number }} as the payment reference.</p>
          @endif
          @if($invoice->notes)<p>{{ $invoice->notes }}</p>@endif
        </div>
        <table class="totals">
          <tr><td>Subtotal</td><td class="right">{{ $invoice->formatMoney((float) $invoice->subtotal) }}</td></tr>
          <tr><td>Tax{{ $invoice->tax_percent ? ' ('.rtrim(rtrim(number_format($invoice->tax_percent, 2), '0'), '.').'%)' : '' }}</td><td class="right">{{ $invoice->formatMoney((float) $invoice->tax_amount) }}</td></tr>
          <tr><td>Total</td><td class="right">{{ $invoice->formattedTotal() }}</td></tr>
          <tr class="grand {{ $isReceipt ? 'paid' : '' }}"><td>{{ $isReceipt ? 'Amount paid' : 'Amount due' }}</td><td class="right">{{ $isReceipt ? $invoice->formatMoney((float) $invoice->amount_paid) : $invoice->formatMoney($invoice->balance()) }}</td></tr>
        </table>
      </div>

      @if($invoice->payments->isNotEmpty())
        <h2>Payment history</h2>
        <table class="items">
          <thead>
            <tr>
              <th>Method</th>
              <th>Date</th>
              <th>Reference</th>
              <th class="right amount">Amount</th>
            </tr>
          </thead>
          <tbody>
            @foreach($invoice->payments as $payment)
              <tr>
                <td>{{ str_replace('_', ' ', ucfirst((string) $payment->method)) }}</td>
                <td>{{ $dateOf($payment->paid_at ?? $payment->created_at) }}</td>
                <td>{{ $payment->reference ?: $invoice->invoice_number }}</td>
                <td class="right amount">{{ $invoice->formatMoney((float) $payment->amount) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      @endif

      <div class="foot">
        <strong>Thank you for choosing {{ $company }}.</strong>
        @if($settings->company_email || $settings->company_phone)
          <br>Questions about this {{ $isReceipt ? 'receipt' : 'invoice' }}? {{ collect([$settings->company_email, $settings->company_phone])->filter()->implode(' · ') }}
        @endif
      </div>
    </div>
  </div>
</body>
</html>
