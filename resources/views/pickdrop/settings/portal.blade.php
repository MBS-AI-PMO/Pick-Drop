@extends('layout.master')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap grid-margin">
  <div>
    <h4 class="mb-1">Settings</h4>
    <p class="text-secondary mb-0">Portal name, logo, favicon and contact details</p>
  </div>
</div>

@include('pickdrop.settings.partials-tabs')

<form method="POST" action="{{ route('portal-settings.update') }}" enctype="multipart/form-data">
  @csrf
  @method('PUT')
  <div class="row g-3 mb-3">
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header"><h6 class="mb-0">Portal identity</h6></div>
        <div class="card-body">
          <label class="form-label">Portal name</label>
          <input class="form-control mb-3" name="portal_name" value="{{ old('portal_name', $settings->portalName()) }}" required maxlength="100">
          <label class="form-label">Tagline</label>
          <input class="form-control mb-3" name="portal_tagline" value="{{ old('portal_tagline', $settings->portal_tagline) }}" maxlength="160" placeholder="Safe &amp; secure student transport">
          <label class="form-label">Footer text</label>
          <input class="form-control" name="footer_text" value="{{ old('footer_text', $settings->footer_text) }}" maxlength="255" placeholder="Copyright © 2026 Your Company">
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header"><h6 class="mb-0">Logo</h6></div>
        <div class="card-body">
          @if($settings->logoUrl())
            <div class="p-3 mb-3 border rounded text-center">
              <img src="{{ $settings->logoUrl() }}" alt="Current logo" style="max-height:64px; max-width:100%;">
            </div>
            <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="remove_logo">
              <label class="form-check-label" for="remove_logo">Remove logo (show the portal name instead)</label>
            </div>
          @endif
          <input type="file" class="form-control" name="logo" accept=".png,.jpg,.jpeg,.webp,.svg,image/*">
          <div class="form-text">PNG, JPG, WebP or SVG, up to 2 MB. Shown in the sidebar and on the login page.</div>
        </div>
      </div>
    </div>
  </div>
  <div class="row g-3 mb-3">
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header"><h6 class="mb-0">Contact details</h6></div>
        <div class="card-body">
          <label class="form-label">Registered business name</label>
          <input class="form-control mb-3" name="business_name" value="{{ old('business_name', $settings->business_name) }}" maxlength="150" placeholder="Shown on legal pages and emails">
          <label class="form-label">Registration / NTN number</label>
          <input class="form-control mb-3" name="registration_number" value="{{ old('registration_number', $settings->registration_number) }}" maxlength="80">
          <label class="form-label">Support email</label>
          <input type="email" class="form-control mb-3" name="support_email" value="{{ old('support_email', $settings->support_email) }}">
          <label class="form-label">Support phone</label>
          <input class="form-control mb-3" name="support_phone" value="{{ old('support_phone', $settings->support_phone) }}" maxlength="40">
          <label class="form-label">Address</label>
          <input class="form-control" name="address" value="{{ old('address', $settings->address) }}" maxlength="255">
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header"><h6 class="mb-0">Favicon</h6></div>
        <div class="card-body">
          @if($settings->favicon_path)
            <div class="d-flex align-items-center gap-3 mb-3">
              <img src="{{ $settings->faviconUrl() }}" alt="Current favicon" style="width:32px; height:32px;">
              <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" name="remove_favicon" value="1" id="remove_favicon">
                <label class="form-check-label" for="remove_favicon">Remove favicon</label>
              </div>
            </div>
          @endif
          <input type="file" class="form-control" name="favicon" accept=".png,.ico,.jpg,.jpeg,.svg,image/*">
          <div class="form-text">Square PNG or ICO, up to 512 KB. Shown in the browser tab.</div>
        </div>
      </div>
    </div>
  </div>

  <button type="submit" class="btn btn-primary">Save portal settings</button>
</form>
@endsection
