@extends('legal.layout')
@section('title', 'Refund Policy')

@section('content')
@php
  $hours = (int) $settings->cancel_hours;
  $fee = (float) $settings->cancel_fee_percent;
  $feeText = rtrim(rtrim(number_format($fee, 2), '0'), '.');
@endphp
<h1>Refund &amp; Cancellation Policy</h1>
<p class="meta">Last updated: {{ $updated }}</p>

<h2>Cancelling a trip</h2>
<p>
  You can cancel a booking in the app.
  @if($fee > 0 && $hours > 0)
    If you cancel at least <strong>{{ $hours }} hours</strong> before the scheduled pickup, there is no cancellation fee. If you cancel later than that, a fee of <strong>{{ $feeText }}%</strong> of the booking amount applies. The fee is shown to you before you confirm the cancellation.
  @else
    We do not charge a cancellation fee.
  @endif
</p>

<h2>When you are entitled to a refund</h2>
<ul>
  <li>The trip was cancelled by us or the driver and no replacement was provided.</li>
  <li>You were charged twice, or charged an amount that differs from the invoice.</li>
  <li>The trip was paid for but not delivered.</li>
</ul>

<h2>How to ask for a refund</h2>
<p>Contact us using the details below with your invoice number. We review every request and tell you the outcome. Approved refunds are returned to the original payment method; bank or gateway processing time may apply, and we will tell you what to expect when we approve the refund.</p>

<h2>Partial payments</h2>
<p>If an invoice was only partly paid, a refund covers the amount actually received.</p>

<h2>Contact</h2>
@include('legal.partials.business')
@endsection
