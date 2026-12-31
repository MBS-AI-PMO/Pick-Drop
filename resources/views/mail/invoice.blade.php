<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $isReceipt ? 'Receipt' : 'Invoice' }} {{ $invoice->invoice_number }}</title>
</head>
<body style="margin:0;padding:0;width:100%;background:#ffffff;font-family:Arial,Helvetica,sans-serif;color:#111111;line-height:1.5;-webkit-text-size-adjust:100%;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;background:#ffffff;">
        <tr>
            <td align="center" style="padding:16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;">
                    <tr>
                        <td style="padding:0;word-break:break-word;overflow-wrap:anywhere;">
                            <p style="margin:0 0 16px;font-size:16px;">Hi {{ $invoice->customer?->name ?? 'there' }},</p>
                            @if($isReceipt)
                                <p style="margin:0 0 20px;font-size:15px;">We received your payment to our bank account. Your invoice PDF and receipt PDF are attached.</p>
                            @elseif(!empty($pendingBank))
                                <p style="margin:0 0 20px;font-size:15px;">We received your bank transfer to {{ $settings->bank_name ?: 'our PickDrop account' }}. Your invoice PDF is attached. We will confirm the payment once the amount is verified.</p>
                            @else
                                <p style="margin:0 0 20px;font-size:15px;">Your invoice PDF is attached. Pay by bank transfer using the account below. Payment is due by {{ $invoice->due_date?->format('F j, Y') }}.</p>
                            @endif

                            @php
                                $paidAmt = (float) $invoice->amount_paid;
                                $bal = $invoice->balance();
                                if ($invoice->isPaid()) { $stLabel = 'PAID'; $stColor = '#15803d'; }
                                elseif ($paidAmt > 0 && $bal > 0) { $stLabel = 'PARTIALLY PAID'; $stColor = '#b45309'; }
                                else { $stLabel = 'UNPAID'; $stColor = '#b91c1c'; }
                                $termDays = ($invoice->issue_date && $invoice->due_date) ? max(0, $invoice->issue_date->diffInDays($invoice->due_date)) : null;
                            @endphp

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;border-top:3px solid #2f5496;border-bottom:1px solid #ececec;">
                                <tr>
                                    <td valign="top" style="padding:16px 0;">
                                        @include('mail.partials.brand-header')
                                        <p style="margin:10px 0 0;font-size:22px;font-weight:bold;color:#2f5496;line-height:1.2;">{{ $isReceipt ? 'RECEIPT' : 'INVOICE' }}</p>
                                        <p style="margin:2px 0 0;font-size:11px;font-weight:bold;letter-spacing:1px;color:{{ $stColor }};">{{ $stLabel }}</p>
                                    </td>
                                    <td valign="top" align="right" style="padding:16px 0;font-size:12px;line-height:1.6;color:#374151;">
                                        <strong>{{ $isReceipt ? 'Receipt' : 'Invoice' }} No:</strong> {{ $invoice->invoice_number }}<br>
                                        <strong>Date:</strong> {{ optional($isReceipt ? ($invoice->paid_at ?? $invoice->issue_date) : $invoice->issue_date)->format('j F Y') }}<br>
                                        @if($invoice->due_date)<strong>Due date:</strong> {{ $invoice->due_date->format('j F Y') }}<br>@endif
                                        @if($termDays !== null)<strong>Terms:</strong> {{ $termDays }} {{ $termDays === 1 ? 'day' : 'days' }}@endif
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;margin-top:16px;font-size:13px;line-height:1.6;">
                                <tr>
                                    <td width="50%" valign="top" style="padding-right:10px;word-break:break-word;">
                                        <span style="font-size:10px;font-weight:bold;letter-spacing:1px;color:#6b7280;">FROM</span><br>
                                        <strong>{{ $settings->company_name ?: 'PickDrop' }}</strong><br>
                                        @if($settings->company_address){{ $settings->company_address }}<br>@endif
                                        @if($settings->company_phone){{ $settings->company_phone }}<br>@endif
                                        {{ $settings->company_email }}
                                    </td>
                                    <td width="50%" valign="top" style="word-break:break-word;">
                                        <span style="font-size:10px;font-weight:bold;letter-spacing:1px;color:#6b7280;">BILL TO</span><br>
                                        <strong>{{ $invoice->customer?->name ?: 'Customer' }}</strong><br>
                                        @if($invoice->customer?->phone){{ $invoice->customer->phone }}<br>@endif
                                        {{ $invoice->customer?->email }}
                                        @if($invoice->student)<br><span style="color:#6b7280;">Student: {{ $invoice->student->name }}</span>@endif
                                    </td>
                                </tr>
                            </table>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;margin-top:18px;border:1px solid #2f5496;font-size:13px;">
                                <tr style="background:#2f5496;">
                                    <td style="padding:8px 10px;color:#ffffff;font-size:11px;font-weight:bold;">Description</td>
                                    <td align="center" style="padding:8px 6px;color:#ffffff;font-size:11px;font-weight:bold;">Qty</td>
                                    <td align="right" style="padding:8px 10px;color:#ffffff;font-size:11px;font-weight:bold;white-space:nowrap;">Amount ({{ strtoupper($invoice->currency) }})</td>
                                </tr>
                                @foreach($invoice->items as $item)
                                    <tr>
                                        <td style="padding:9px 10px;border-bottom:1px solid #d7dce4;font-weight:bold;word-break:break-word;">{{ $item->description }}</td>
                                        <td align="center" style="padding:9px 6px;border-bottom:1px solid #d7dce4;">{{ rtrim(rtrim(number_format((float) $item->quantity, 2), '0'), '.') }}</td>
                                        <td align="right" style="padding:9px 10px;border-bottom:1px solid #d7dce4;white-space:nowrap;">{{ number_format((float) $item->total, 2) }}</td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <td colspan="2" align="right" style="padding:7px 10px;border-bottom:1px solid #d7dce4;font-weight:bold;">Subtotal</td>
                                    <td align="right" style="padding:7px 10px;border-bottom:1px solid #d7dce4;white-space:nowrap;">{{ number_format((float) $invoice->subtotal, 2) }}</td>
                                </tr>
                                @if((float) $invoice->tax_amount > 0)
                                <tr>
                                    <td colspan="2" align="right" style="padding:7px 10px;border-bottom:1px solid #d7dce4;font-weight:bold;">Tax</td>
                                    <td align="right" style="padding:7px 10px;border-bottom:1px solid #d7dce4;white-space:nowrap;">{{ number_format((float) $invoice->tax_amount, 2) }}</td>
                                </tr>
                                @endif
                                <tr>
                                    <td colspan="2" align="right" style="padding:7px 10px;border-bottom:1px solid #d7dce4;font-weight:bold;">Total</td>
                                    <td align="right" style="padding:7px 10px;border-bottom:1px solid #d7dce4;white-space:nowrap;"><strong>{{ number_format((float) $invoice->total, 2) }}</strong></td>
                                </tr>
                                <tr>
                                    <td colspan="2" align="right" style="padding:7px 10px;border-bottom:1px solid #d7dce4;font-weight:bold;">Paid</td>
                                    <td align="right" style="padding:7px 10px;border-bottom:1px solid #d7dce4;white-space:nowrap;">{{ $paidAmt > 0 ? '-' : '' }}{{ number_format($paidAmt, 2) }}</td>
                                </tr>
                                <tr style="background:#d9e2f3;">
                                    <td colspan="2" align="right" style="padding:8px 10px;font-weight:bold;">Balance due</td>
                                    <td align="right" style="padding:8px 10px;font-weight:bold;white-space:nowrap;">{{ number_format($bal, 2) }}</td>
                                </tr>
                            </table>

                            @if(!$isReceipt && $settings->hasBankDetails())
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;margin:20px 0 0;font-size:14px;background:#f9fafb;border:1px solid #ececec;">
                                    <tr>
                                        <td style="padding:14px;word-break:break-word;overflow-wrap:anywhere;line-height:1.7;">
                                            <strong>Pay to this bank account</strong><br>
                                            {{ $settings->bank_name }}<br>
                                            {{ $settings->bank_account_title }}<br>
                                            A/C {{ $settings->bank_account_number }}
                                            @if($settings->bank_iban)<br>IBAN {{ $settings->bank_iban }}@endif
                                            <br>Use <strong>{{ $invoice->invoice_number }}</strong> as the payment reference.
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <p style="margin:20px 0 0;font-size:13px;color:#6b7280;word-break:break-word;overflow-wrap:anywhere;">
                                {{ $settings->company_name ?: 'PickDrop' }}
                                @if($settings->company_email) · {{ $settings->company_email }}@endif
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
