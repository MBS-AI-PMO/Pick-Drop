{{-- The invoice / receipt itself. The on-screen page and the PDF both include this one file,
     so any change here shows up in both. --}}
@php
    $platform = \App\Models\PlatformSetting::current();
    $portal = $platform->portalName();
    $company = $settings->company_name ?: $portal;
    $kind = $isReceipt ? 'Receipt' : 'Invoice';

    $logoData = null;
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    if (filled($platform->logo_path) && $disk->exists($platform->logo_path)) {
        $mime = (string) $disk->mimeType($platform->logo_path);
        // The PDF engine cannot draw SVG logos reliably, so those fall back to the text logo in both versions.
        if (str_starts_with($mime, 'image/') && $mime !== 'image/svg+xml') {
            $logoData = 'data:' . $mime . ';base64,' . base64_encode((string) $disk->get($platform->logo_path));
        }
    }

    $paid = (float) $invoice->amount_paid;
    $balance = $invoice->status === \App\Models\Invoice::STATUS_REFUNDED ? 0.0 : $invoice->balance();
    [$statusLabel, $statusColor] = match (true) {
        $invoice->isPaid() => ['PAID', '#2e8b2e'],
        $invoice->status === \App\Models\Invoice::STATUS_REFUNDED => ['REFUNDED', '#7030a0'],
        $invoice->status === \App\Models\Invoice::STATUS_CANCELLED => ['CANCELLED', '#595959'],
        $paid > 0 && $balance > 0 => ['PARTIALLY PAID', '#b45309'],
        $invoice->status === \App\Models\Invoice::STATUS_OVERDUE => ['OVERDUE', '#c00000'],
        default => ['UNPAID', '#c00000'],
    };

    $date = $isReceipt ? ($invoice->paid_at ?? $invoice->issue_date) : $invoice->issue_date;
    $termDays = ($invoice->issue_date && $invoice->due_date)
        ? (int) max(0, $invoice->issue_date->diffInDays($invoice->due_date)) : null;
    $currency = strtoupper((string) $invoice->currency);
    $money = fn ($amount) => number_format((float) $amount, 2);
    $trim = fn ($number) => rtrim(rtrim(number_format((float) $number, 2), '0'), '.');

    $words = null;
    if (class_exists(\NumberFormatter::class)) {
        $speller = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);
        $minor = (int) round((float) $invoice->total * 100);
        $words = ucfirst($speller->format(intdiv($minor, 100))) . ' ' . ($currency === 'PKR' ? 'rupees' : $currency);
        if ($minor % 100) {
            $words .= ' and ' . $speller->format($minor % 100) . ($currency === 'PKR' ? ' paisa' : ' cents');
        }
        $words .= ' only.';
    }

    $received = $invoice->payments->where('status', \App\Models\Payment::STATUS_COMPLETED);
    $billAddress = $invoice->customer?->homeAddress();
@endphp
<div class="doc">
    <table>
        <tr>
            <td width="55%">
                @if($logoData)
                    <img class="logo" src="{{ $logoData }}" alt="{{ $company }}">
                @elseif($portal === 'PickDrop')
                    <div class="wordmark">Pick<span>Drop</span></div>
                @else
                    <div class="wordmark">{{ $portal }}</div>
                @endif
                <div class="title">{{ strtoupper($kind) }}</div>
                <div class="status" style="color: {{ $statusColor }};">{{ $statusLabel }}</div>
            </td>
            <td width="45%">
                <table class="meta">
                    <tr><td class="label">{{ $kind }} No:</td><td class="value">{{ $invoice->invoice_number }}</td></tr>
                    <tr><td class="label">Date:</td><td class="value">{{ $date?->format('j F Y') ?? '—' }}</td></tr>
                    @if($invoice->due_date)
                        <tr><td class="label">Due date:</td><td class="value">{{ $invoice->due_date->format('j F Y') }}</td></tr>
                    @endif
                    @if($termDays !== null)
                        <tr><td class="label">Terms:</td><td class="value">{{ $termDays }} {{ $termDays === 1 ? 'day' : 'days' }}</td></tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <table class="parties">
        <tr>
            <td>
                <div class="heading">FROM</div>
                <div class="name">{{ $company }}</div>
                @foreach(array_filter([$settings->company_address, $settings->company_phone, $settings->company_email]) as $line)
                    <div>{{ $line }}</div>
                @endforeach
            </td>
            <td>
                <div class="heading">BILL TO</div>
                <div class="name">{{ $invoice->customer?->name ?: 'Customer' }}</div>
                @foreach(array_filter([$billAddress, $invoice->customer?->contactPhone(), $invoice->customer?->email]) as $line)
                    <div>{{ $line }}</div>
                @endforeach
                @if($invoice->student)
                    <div>Student: {{ $invoice->student->name }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="grid items">
        <thead>
            <tr>
                <th class="center" width="4%">#</th>
                <th width="52%">Description</th>
                <th class="center" width="8%">Qty</th>
                <th class="right" width="17%">Unit price</th>
                <th class="right" width="19%">Amount ({{ $currency }})</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invoice->items as $item)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td><b>{{ $item->description }}</b></td>
                    <td class="center">{{ $trim($item->quantity) }}</td>
                    <td class="right money">{{ $money($item->unit_price) }}</td>
                    <td class="right money">{{ $money($item->total) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No line items</td></tr>
            @endforelse
            <tr><td colspan="4" class="right">Subtotal</td><td class="right money">{{ $money($invoice->subtotal) }}</td></tr>
            @if((float) $invoice->tax_amount > 0)
                <tr><td colspan="4" class="right">Tax{{ $invoice->tax_percent ? ' (' . $trim($invoice->tax_percent) . '%)' : '' }}</td><td class="right money">{{ $money($invoice->tax_amount) }}</td></tr>
            @endif
            <tr><td colspan="4" class="right"><b>Total</b></td><td class="right money"><b>{{ $money($invoice->total) }}</b></td></tr>
            <tr><td colspan="4" class="right">Paid</td><td class="right money">{{ $paid > 0 ? '−' : '' }}{{ $money($paid) }}</td></tr>
            <tr class="balance"><td colspan="4" class="right">Balance due</td><td class="right money">{{ $money($balance) }}</td></tr>
        </tbody>
    </table>

    @if($words)
        <div class="words"><b>Amount in words:</b> {{ $words }}</div>
    @endif

    @if($received->isNotEmpty())
        <div class="section">Payments received</div>
        <table class="grid">
            <thead>
                <tr>
                    <th width="38%">Date</th>
                    <th width="20%">Method</th>
                    <th width="23%">Reference</th>
                    <th class="right" width="19%">Amount ({{ $currency }})</th>
                </tr>
            </thead>
            <tbody>
                @foreach($received as $payment)
                    <tr>
                        <td>{{ ($payment->paid_at ?? $payment->created_at)?->format('j F Y') }}</td>
                        <td>{{ str_replace('_', ' ', ucfirst((string) $payment->method)) }}</td>
                        <td>{{ $payment->reference ?: '—' }}</td>
                        <td class="right money">{{ $money($payment->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="section">Notes</div>
    <table class="notes">
        <tr><td class="dot">•</td><td>Please quote {{ strtolower($kind) }} <b>{{ $invoice->invoice_number }}</b> {{ $isReceipt ? 'in any query about this payment.' : 'with your payment.' }}</td></tr>
        @if(! $isReceipt && $settings->hasBankDetails() && $invoice->isPayable())
            <tr><td class="dot">•</td><td>Bank transfer: {{ $settings->bank_name }}, {{ $settings->bank_account_title }}, A/C {{ $settings->bank_account_number }}{{ $settings->bank_iban ? ', IBAN ' . $settings->bank_iban : '' }}.</td></tr>
        @endif
        @foreach(array_filter([$invoice->terms, $invoice->notes]) as $note)
            <tr><td class="dot">•</td><td>{{ $note }}</td></tr>
        @endforeach
    </table>

    <div class="sign">{{ $company }}</div>
    <div class="thanks">Thank you for your business!</div>
</div>
