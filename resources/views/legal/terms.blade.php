@extends('legal.layout')
@section('title', 'Terms & Conditions')

@section('content')
@php $who = filled($portal->business_name) ? $portal->business_name : $portal->portalName(); @endphp
<h1>Terms &amp; Conditions</h1>
<p class="meta">Last updated: {{ $updated }}</p>

<p>These terms govern your use of {{ $portal->portalName() }}, operated by {{ $who }}. By creating an account or using the service you agree to them.</p>

<h2>The service</h2>
<p>We connect parents and commuters with verified drivers for scheduled pick-and-drop trips. Drivers and vehicles must pass our verification before taking trips. Pickup and drop times are scheduled estimates and can be affected by traffic, weather and holidays.</p>

<h2>Your account</h2>
<ul>
  <li>You must be at least 18 years old to create an account. Children never create accounts; a parent or guardian adds a child's profile.</li>
  <li>Give accurate information and keep your password private. You are responsible for activity on your account.</li>
  <li>We may suspend an account that gives false information, misuses the service, or puts others at risk.</li>
</ul>

<h2>Prices and payments</h2>
<p>The price of a trip or plan is shown before you confirm it. We do not add fees that were not shown to you. Invoices list every line item. Cancellation fees, if any, are set out in our <a href="{{ route('legal.refund') }}">Refund Policy</a>.</p>

<h2>Safety</h2>
<ul>
  <li>Parents must provide a correct emergency contact for each child.</li>
  <li>Drivers must follow traffic laws, drive only verified vehicles, and never leave a child unattended.</li>
  <li>Use the SOS feature in the app for emergencies, and contact local emergency services first where appropriate.</li>
</ul>

<h2>Acceptable use</h2>
<p>Do not misuse the service, try to access other people's data, post false information, harass drivers or staff, or interfere with the platform.</p>

<h2>Our responsibility</h2>
<p>We take reasonable care to provide the service but do not promise it will always be uninterrupted or error-free. Nothing in these terms limits any right you have under applicable law, including for death, personal injury or fraud.</p>

<h2>Changes</h2>
<p>If we change these terms in a way that matters, we will tell you in the app or by email before the change applies.</p>

<h2>Contact</h2>
@include('legal.partials.business')
@endsection
