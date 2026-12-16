@extends('layout.master')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap grid-margin">
  <div>
    <h4 class="mb-1">Settings</h4>
    <p class="text-secondary mb-0">SMTP server and sender used for all outgoing emails</p>
  </div>
</div>

@include('pickdrop.settings.partials-tabs')

<div class="row g-3">
  <div class="col-lg-7">
    <form method="POST" action="{{ route('mail-settings.update') }}" class="h-100 d-flex flex-column">
      @csrf
      @method('PUT')
      <div class="card mb-3 flex-grow-1">
        <div class="card-header"><h6 class="mb-0">SMTP configuration</h6></div>
        <div class="card-body">
          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="mail_enabled" value="1" id="mail_enabled" {{ old('mail_enabled', $settings->mail_enabled) ? 'checked' : '' }}>
            <label class="form-check-label" for="mail_enabled">Use these settings (otherwise the server's .env mail settings are used)</label>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-md-8">
              <label class="form-label">SMTP host</label>
              <input class="form-control" name="mail_host" value="{{ old('mail_host', $settings->mail_host) }}" placeholder="smtp.gmail.com">
            </div>
            <div class="col-md-4">
              <label class="form-label">Port</label>
              <input type="number" class="form-control" name="mail_port" value="{{ old('mail_port', $settings->mail_port ?: 587) }}">
            </div>
          </div>
          <label class="form-label">Encryption</label>
          <select class="form-select mb-3" name="mail_encryption">
            <option value="tls" {{ old('mail_encryption', $settings->mail_encryption) !== 'ssl' ? 'selected' : '' }}>TLS / STARTTLS (port 587)</option>
            <option value="ssl" {{ old('mail_encryption', $settings->mail_encryption) === 'ssl' ? 'selected' : '' }}>SSL (port 465)</option>
          </select>
          <label class="form-label">Username</label>
          <input class="form-control mb-3" name="mail_username" value="{{ old('mail_username', $settings->mail_username) }}" autocomplete="off">
          <label class="form-label">Password</label>
          <input type="password" class="form-control mb-1" name="mail_password" placeholder="{{ filled($settings->mail_password) ? 'Leave blank to keep current' : '' }}" autocomplete="new-password">
          <div class="form-text mb-3">For Gmail use an app password, not your account password.</div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">From address</label>
              <input type="email" class="form-control" name="mail_from_address" value="{{ old('mail_from_address', $settings->mail_from_address) }}">
            </div>
            <div class="col-md-6">
              <label class="form-label">From name</label>
              <input class="form-control" name="mail_from_name" value="{{ old('mail_from_name', $settings->mail_from_name ?: $settings->portalName()) }}">
            </div>
          </div>
        </div>
      </div>
      <button type="submit" class="btn btn-primary">Save email settings</button>
    </form>
  </div>

  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header"><h6 class="mb-0">Send a test email</h6></div>
      <div class="card-body">
        <p class="text-secondary small">Uses the settings saved on the left. Save first, then send.</p>
        <form method="POST" action="{{ route('mail-settings.test') }}">
          @csrf
          <input type="email" class="form-control mb-3 @error('test_email') is-invalid @enderror" name="test_email" value="{{ old('test_email', auth()->user()->email ?? '') }}" required>
          @error('test_email')<div class="invalid-feedback d-block mb-3">{{ $message }}</div>@enderror
          <button type="submit" class="btn btn-outline-primary">Send test email</button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
