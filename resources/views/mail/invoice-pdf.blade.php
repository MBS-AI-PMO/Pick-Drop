@php
    $platform = \App\Models\PlatformSetting::current();
    $logoData = null;
    if (filled($platform->logo_path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($platform->logo_path)) {
        $logoFile = \Illuminate\Support\Facades\Storage::disk('public')->path($platform->logo_path);
        $logoMime = function_exists('mime_content_type') ? mime_content_type($logoFile) : 'image/png';
        // Dompdf cannot render SVG logos reliably; fall back to the text mark for those.
        if ($logoMime && str_starts_with($logoMime, 'image/') && $logoMime !== 'image/svg+xml') {
            $logoData = 'data:' . $logoMime . ';base64,' . base64_encode((string) file_get_contents($logoFile));
        }
    }
    $docTitle = $isReceipt ? 'RECEIPT' : 'INVOICE';
    $paid = (float) $invoice->amount_paid;
    $balance = $invoice->balance();
    if ($invoice->isPaid()) {
        $statusLabel = 'PAID'; $statusColor = '#15803d';
    } elseif ($paid > 0 && $balance > 0) {
        $statusLabel = 'PARTIALLY PAID'; $statusColor = '#b45309';
    } else {
        $statusLabel = 'UNPAID'; $statusColor = '#b91c1c';
    }
    $termDays = ($invoice->issue_date && $invoice->due_date) ? max(0, $invoice->issue_date->diffInDays($invoice->due_date)) : null;
    $words = null;
    if (class_exists(\NumberFormatter::class)) {
        $fmt = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);
        $total = (float) $invoice->total;
        $whole = (int) floor($total);
        $cents = (int) round(($total - $whole) * 100);
        $words = ucfirst($fmt->format($whole)) . ' ' . strtoupper($invoice->currency);
        if ($cents > 0) {
            $words .= ' and ' . $fmt->format($cents) . ' paisa';
        }
        $words .= ' only.';
    }
    $company = $settings->company_name ?: $platform->portalName();
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $company }} {{ $isReceipt ? 'Receipt' : 'Invoice' }} {{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 34px 40px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 10.5px; color: #1f2937; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .brand { font-size: 22px; font-weight: bold; color: #1f4e79; letter-spacing: 1px; }
        .meta td { text-align: right; padding: 1px 0; font-size: 10px; }
        .meta b { color: #111827; }
        .title { font-size: 22px; font-weight: bold; color: #1f4e79; margin: 6px 0 0; }
        .status { font-size: 9px; font-weight: bold; letter-spacing: 1px; margin: 4px 0 0; }
        .heading { font-size: 8.5px; font-weight: bold; color: #6b7280; letter-spacing: 1px; margin-bottom: 4px; }
        .party { line-height: 1.55; font-size: 10px; }
        .items { margin-top: 18px; border: 1px solid #1f2d4d; }
        .items th { background: #1f2d4d; color: #ffffff; font-size: 8.5px; text-align: left; padding: 6px 8px; }
        .items td { padding: 6px 8px; border-bottom: 1px solid #d7dce4; font-size: 10px; }
        .items td.num { border-right: 1px solid #d7dce4; }
        .right { text-align: right; }
        .sum td { padding: 5px 8px; border-bottom: 1px solid #d7dce4; font-size: 10px; }
        .sum td.k { text-align: right; font-weight: bold; }
        .sum tr.balance td { background: #dbe4f0; font-weight: bold; border-bottom: 0; }
        .section { font-size: 10px; font-weight: bold; margin: 16px 0 6px; }
        .pay { border: 1px solid #1f2d4d; }
        .pay th { background: #1f2d4d; color: #ffffff; font-size: 8.5px; text-align: left; padding: 6px 8px; }
        .pay td { padding: 6px 8px; font-size: 10px; border-bottom: 1px solid #d7dce4; }
        .sign { border-top: 1px solid #1f2937; width: 170px; padding-top: 5px; font-weight: bold; font-size: 10px; }
        .thanks { text-align: center; font-style: italic; color: #4b5563; font-size: 10px; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td valign="top" width="55%">
                @if($logoData)
                    <img src="{{ $logoData }}" alt="{{ $company }}" style="max-height:56px;max-width:190px;">
                @else
                    <div class="brand">{{ $platform->portalName() }}</div>
                @endif
                <div class="title">{{ $docTitle }}</div>
                <div class="status" style="color:{{ $statusColor }};">{{ $statusLabel }}</div>
            </td>
            <td valign="top" width="45%">
                <table class="meta">
                    <tr><td><b>{{ $isReceipt ? 'Receipt' : 'Invoice' }} No:</b> {{ $invoice->invoice_number }}</td></tr>
                    <tr><td><b>Date:</b> {{ optional($isReceipt ? ($invoice->paid_at ?? $invoice->issue_date) : $invoice->issue_date)->format('j F Y') }}</td></tr>
                    @if($invoice->due_date)<tr><td><b>Due date:</b> {{ $invoice->due_date->format('j F Y') }}</td></tr>@endif
                    @if($termDays !== null)<tr><td><b>Terms:</b> {{ $termDays }} {{ $termDays === 1 ? 'day' : 'days' }}</td></tr>@endif
                </table>
            </td>
        </tr>
    </table>

    <table style="margin-top:22px;">
        <tr>
            <td width="50%" valign="top" class="party">
                <div class="heading">FROM</div>
                <b>{{ $company }}</b><br>
                @if($settings->company_address){{ $settings->company_address }}<br>@endif
                @if($settings->company_phone){{ $settings->company_phone }}<br>@endif
                {{ $settings->company_email }}
            </td>
            <td width="50%" valign="top" class="party">
                <div class="heading">BILL TO</div>
                <b>{{ $invoice->customer?->name ?: 'Customer' }}</b><br>
                @if($invoice->customer?->phone){{ $invoice->customer->phone }}<br>@endif
                {{ $invoice->customer?->email }}
                @if($invoice->student)<br>Student: {{ $invoice->student->name }}@endif
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th width="5%">#</th>
                <th width="45%">Description</th>
                <th class="right" width="10%">Qty</th>
                <th class="right" width="20%">Unit price</th>
                <th class="right" width="20%">Amount ({{ strtoupper($invoice->currency) }})</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invoice->items as $item)
                <tr>
                    <td class="num">{{ $loop->iteration }}</td>
                    <td class="num"><b>{{ $item->description }}</b></td>
                    <td class="num right">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td>
                    <td class="num right">{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="right">{{ number_format((float) $item->total, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No line items</td></tr>
            @endforelse
        </tbody>
        <tfoot class="sum">
            <tr class="sum"><td colspan="4" class="k">Subtotal</td><td class="right">{{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
            @if((float) $invoice->tax_amount > 0)
                <tr class="sum"><td colspan="4" class="k">Tax</td><td class="right">{{ number_format((float) $invoice->tax_amount, 2) }}</td></tr>
            @endif
            <tr class="sum"><td colspan="4" class="k">Total</td><td class="right"><b>{{ number_format((float) $invoice->total, 2) }}</b></td></tr>
            <tr class="sum"><td colspan="4" class="k">Paid</td><td class="right">{{ $paid > 0 ? '-' : '' }}{{ number_format($paid, 2) }}</td></tr>
            <tr class="sum balance"><td colspan="4" class="k">Balance due</td><td class="right">{{ number_format($balance, 2) }}</td></tr>
        </tfoot>
    </table>

    @if($words)
        <p style="margin:12px 0 0;font-size:10px;"><b>Amount in words:</b> {{ $words }}</p>
    @endif

    @if($invoice->payments->isNotEmpty())
        <div class="section">Payments received</div>
        <table class="pay">
            <thead>
                <tr>
                    <th width="25%">Date</th>
                    <th width="25%">Method</th>
                    <th width="25%">Reference</th>
                    <th class="right" width="25%">Amount ({{ strtoupper($invoice->currency) }})</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->payments as $payment)
                    <tr>
                        <td>{{ optional($payment->paid_at ?? $payment->created_at)->format('j F Y') }}</td>
                        <td>{{ str_replace('_', ' ', ucfirst((string) $payment->method)) }}</td>
                        <td>{{ $payment->reference ?: '—' }}</td>
                        <td class="right">{{ number_format((float) $payment->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="section">Notes</div>
    <ul style="margin:0;padding-left:16px;font-size:10px;line-height:1.6;">
        <li>Please quote invoice <b>{{ $invoice->invoice_number }}</b> with your payment.</li>
        @if(!$isReceipt && $settings->hasBankDetails() && $invoice->isPayable())
            <li>Bank transfer: {{ $settings->bank_name }}, {{ $settings->bank_account_title }}, A/C {{ $settings->bank_account_number }}@if($settings->bank_iban), IBAN {{ $settings->bank_iban }}@endif.</li>
        @endif
        @if(filled($invoice->terms))<li>{{ $invoice->terms }}</li>@endif
        @if(filled($invoice->notes))<li>{{ $invoice->notes }}</li>@endif
    </ul>

    <table style="margin-top:34px;">
        <tr><td><div class="sign">{{ $company }}</div></td></tr>
    </table>
    <p class="thanks" style="margin-top:18px;">Thank you for your business!</p>
</body>
</html>
