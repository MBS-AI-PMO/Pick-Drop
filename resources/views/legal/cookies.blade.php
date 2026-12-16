@extends('legal.layout')
@section('title', 'Cookie Policy')

@section('content')
<h1>Cookie Policy</h1>
<p class="meta">Last updated: {{ $updated }}</p>

<p>Cookies and similar browser storage are small pieces of data a website saves on your device. This is what {{ $portal->portalName() }} uses.</p>

<h2>Essential (always on)</h2>
<table>
  <thead><tr><th>Name</th><th>Purpose</th><th>Lasts</th></tr></thead>
  <tbody>
    <tr><td>Session cookie</td><td>Keeps you signed in to the admin panel</td><td>Until you sign out or the session expires</td></tr>
    <tr><td>XSRF-TOKEN</td><td>Protects forms from forged requests</td><td>Session</td></tr>
    <tr><td>Theme and layout choice (browser storage)</td><td>Remembers light/dark mode and sidebar state</td><td>Until you clear your browser data</td></tr>
    <tr><td>Cookie choice (browser storage)</td><td>Remembers your answer to the cookie banner</td><td>Until you clear your browser data</td></tr>
  </tbody>
</table>

<h2>Optional third-party content</h2>
<p>Some pages load content from other providers, for example Google Fonts and Google Maps. These providers may receive your IP address and set their own cookies when you load that content. We do not use advertising or analytics cookies.</p>

<h2>Your choice</h2>
<p>The banner lets you accept all or only essential cookies. You can also clear or block cookies in your browser settings; the panel will still work but you may have to sign in more often. To change your banner choice, clear this site's data in your browser and reload.</p>

<h2>Contact</h2>
@include('legal.partials.business')
@endsection
