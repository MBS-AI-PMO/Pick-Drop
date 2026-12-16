@extends('legal.layout')
@section('title', 'Privacy Policy')

@section('content')
@php $who = filled($portal->business_name) ? $portal->business_name : $portal->portalName(); @endphp
<h1>Privacy Policy</h1>
<p class="meta">Last updated: {{ $updated }}</p>

<p>{{ $who }} ("we", "us") runs {{ $portal->portalName() }}, a school and office pick-and-drop service. This policy explains what personal data we collect, why, who sees it, and the choices you have.</p>

<h2>Data we collect</h2>
<table>
  <thead><tr><th>Who</th><th>What</th><th>Why</th></tr></thead>
  <tbody>
    <tr><td>All users</td><td>Name, email, phone number, password (stored hashed), sign-in history</td><td>Create and secure your account; contact you about trips</td></tr>
    <tr><td>Parents</td><td>Child's name, grade and school, emergency contact, pickup and drop locations, identity verification documents</td><td>Arrange and safely complete the child's trips; verify the parent</td></tr>
    <tr><td>Drivers</td><td>CNIC, driving licence, selfie, vehicle and ownership documents, bank details for payouts, live location during trips</td><td>Verify drivers and vehicles, run trips, pay drivers</td></tr>
    <tr><td>Payments</td><td>Invoices, payment amounts and proof of payment you upload</td><td>Bill and reconcile trips; handle refunds</td></tr>
  </tbody>
</table>
<p>We do not collect data we do not need to run the service, and we do not sell personal data. Photos you upload are resized and compressed before they are stored.</p>

<h2>Children's data</h2>
<p>Child profiles are created only by a parent or guardian, who confirms they have the authority to do so and consents to us processing the child's name, grade, school and emergency contact. We use this only to arrange and run the child's trips. We do not create accounts for children and we do not collect their photos or date of birth. A parent can delete a child profile in the app at any time.</p>

<h2>Who we share data with</h2>
<ul>
  <li>The assigned driver sees the child's name, pickup/drop points and the parent's contact number for the trip.</li>
  <li>Service providers that help us run the service, such as email delivery, SMS, push notifications, payment gateways and map services.</li>
  <li>Authorities, where the law requires it or to protect someone's safety.</li>
</ul>

<h2>How long we keep it</h2>
<p>We keep account data while your account is active. Invoices and payment records are kept as long as required for accounting and legal purposes. Verification documents are deleted when the account is deleted, unless we must keep them by law.</p>

<h2>Your choices and rights</h2>
<ul>
  <li><strong>Access and correction:</strong> update your details in the app, or contact us.</li>
  <li><strong>Deletion:</strong> delete your account in the app, or send a request on our <a href="{{ route('legal.data-deletion') }}">data deletion page</a>. We confirm your identity before deleting.</li>
  <li><strong>Emails:</strong> every non-essential email contains an unsubscribe link. Verification and security emails are sent because they are needed for your account.</li>
  <li><strong>Cookies:</strong> see our <a href="{{ route('legal.cookies') }}">Cookie Policy</a>.</li>
</ul>

<h2>Security</h2>
<p>Passwords are hashed, sensitive keys are encrypted, access to the admin panel is limited to authorised staff, and uploaded documents are not publicly listed. No system is perfectly secure; tell us promptly if you suspect misuse of your account.</p>

<h2>Contact us</h2>
<p>For any privacy question or request, contact us using the details below.</p>
@include('legal.partials.business')
@endsection
