@extends('layout.master2')

@push('plugin-styles')
  <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@700;800&display=swap" rel="stylesheet" />
  <link href="{{ asset('build/plugins/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" />
@endpush

@push('style')
<style>
/* This page always uses the light design, whatever theme the admin panel is set to. */
body,
[data-bs-theme="dark"] body {
    background: linear-gradient(180deg, #f7faff 0%, #f1f7ff 55%, #e3eefe 100%) fixed !important;
    font-family: 'Roboto', sans-serif;
}

.main-wrapper,
.main-wrapper .page-wrapper,
.main-wrapper .page-content {
    background: transparent !important;
}

.auth-wave {
    position: fixed;
    z-index: 0;
    pointer-events: none;
}
.auth-wave-top {
    top: 0;
    right: 0;
    width: clamp(220px, 34vw, 640px);
}
.auth-wave-left {
    left: 0;
    top: 47%;
    width: clamp(110px, 19vw, 360px);
}

.auth-page {
    position: relative;
    z-index: 1;
    width: 100%;
    max-width: 1000px;
    color-scheme: light;
}

.auth-card {
    display: flex;
    overflow: hidden;
    border-radius: 26px;
    background: #fdfdfe;
    box-shadow: 0 22px 55px rgba(38, 84, 160, 0.22);
}
.auth-side-col {
    flex: 0 0 41.8%;
}
.auth-form-col {
    flex: 1 1 0;
    min-width: 0;
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 3rem 2.4rem 2.6rem 2.8rem;
}

.brand-logo {
    display: inline-block;
    align-self: flex-start;
    color: #06285a;
    font-family: 'Figtree', sans-serif;
    font-size: 2.95rem;
    font-weight: 800;
    line-height: 1;
    letter-spacing: -0.02em;
    text-decoration: none;
}
.brand-logo:hover {
    color: #06285a;
}
.brand-logo span {
    position: relative;
    display: inline-block;
    color: #e8112d;
}
.brand-logo span::after {
    content: "";
    position: absolute;
    left: 0;
    right: -2px;
    bottom: -4px;
    height: 4px;
    border-radius: 99px;
    background: #e8112d;
    transform: rotate(-3deg);
}
.brand-logo img {
    max-width: 100%;
    max-height: 52px;
}

.auth-subtitle {
    margin: 1.15rem 0 1.7rem;
    color: #46587c;
    font-size: 1.18rem;
}

.auth-label {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    margin-bottom: 0.55rem;
    color: #1c2f55;
    font-size: 1rem;
    font-weight: 500;
}
.auth-label svg {
    width: 19px;
    height: 19px;
    color: #2b406b;
}

/* custom.css forces light label text in dark mode, hence !important. */
.auth-page .auth-label,
.auth-page .form-check-label {
    color: #1c2f55 !important;
}

.auth-field {
    margin-bottom: 1.2rem;
}
.auth-input {
    position: relative;
}
.auth-input .form-control,
.auth-input .form-control:focus {
    height: 54px;
    padding: 0.7rem 1rem 0.7rem 3.4rem;
    border: 1px solid #c6d4ec;
    border-radius: 13px;
    background: #e9effa;
    color: #0c1426;
    font-size: 1.02rem;
    box-shadow: none;
}
.auth-input .form-control::placeholder {
    color: #66758f;
    opacity: 1;
}
.auth-input .form-control:focus {
    border-color: #5b8def;
    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.14);
}
.auth-input .form-control.is-invalid {
    border-color: #dc3545;
    background-image: none;
}
.auth-input .form-control:-webkit-autofill,
.auth-input .form-control:-webkit-autofill:focus {
    -webkit-text-fill-color: #0c1426;
    box-shadow: 0 0 0 60px #e9effa inset;
}
.auth-input-icon {
    position: absolute;
    left: 16px;
    top: 50%;
    z-index: 2;
    width: 21px;
    height: 21px;
    color: #465a82;
    transform: translateY(-50%);
    pointer-events: none;
}
.auth-input .pd-pw-wrap > input.pd-pw-input {
    padding-left: 3.4rem !important;
    padding-right: 3.4rem !important;
}
.auth-input .pd-pw-toggle,
.auth-input .pd-pw-toggle:hover {
    width: 54px;
    color: #3f5278;
}
.auth-input .pd-pw-toggle svg {
    width: 22px;
    height: 22px;
}

.auth-options-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem 1rem;
    margin-bottom: 1.5rem;
}
.auth-options-row .form-check {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    min-height: 0;
    margin: 0;
    padding: 0;
}
.auth-options-row .form-check-input {
    float: none;
    flex: none;
    width: 20px;
    height: 20px;
    margin: 0;
    border: 1px solid #b4c3de;
    border-radius: 5px;
    background-color: #fff;
}
.auth-options-row .form-check-input:checked {
    border-color: #02265a;
    background-color: #02265a;
}
.auth-options-row .form-check-label {
    color: #1c2f55;
    font-size: 1rem;
}
.auth-forgot {
    color: #dc0a1e;
    font-size: 1rem;
    font-weight: 500;
    text-decoration: none;
}
.auth-forgot:hover {
    color: #b00818;
    text-decoration: underline;
}

.btn-login,
.btn-login:hover,
.btn-login:focus,
.btn-login:active {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.7rem;
    width: 100%;
    height: 54px;
    border: 0;
    border-radius: 999px;
    background: #02265a !important;
    color: #fff !important;
    font-size: 1.08rem;
    font-weight: 700;
    box-shadow: 0 10px 22px rgba(3, 38, 90, 0.24);
}
.btn-login:hover {
    background: #06357a !important;
}
.btn-login:focus-visible {
    outline: 3px solid #8fb4f5;
    outline-offset: 2px;
}
.btn-login svg {
    width: 21px;
    height: 21px;
}

.auth-legal {
    display: flex;
    align-items: center;
    gap: 0.9rem;
    margin: 1.9rem 0 0;
    color: #46587c;
    font-size: 0.82rem;
    text-align: center;
}
.auth-legal::before,
.auth-legal::after {
    content: "";
    flex: 1 1 12px;
    height: 1px;
    background: #d5dff0;
}
.auth-legal a {
    color: #0f46e0;
    text-decoration: none;
}
.auth-legal a:hover {
    text-decoration: underline;
}

@media (max-width: 1099.98px) {
    .auth-form-col { padding: 2.4rem 1.9rem 2.2rem; }
    .auth-legal { justify-content: center; }
    .auth-legal::before,
    .auth-legal::after { display: none; }
}
@media (max-width: 767.98px) {
    .auth-side-col { display: none; }
    .auth-form-col { padding: 2rem 1.3rem 1.8rem; }
    .brand-logo { font-size: 2.3rem; }
    .auth-subtitle { font-size: 1.02rem; }
}
</style>
@endpush

@section('content')
<svg class="auth-wave auth-wave-top" viewBox="0 0 280 200" aria-hidden="true">
    <defs><linearGradient id="authWaveTop" x1="0" y1="0.9" x2="0.9" y2="0"><stop offset="0" stop-color="#e3eefe"/><stop offset="1" stop-color="#a6cafd"/></linearGradient></defs>
    <path fill="#e6f0fe" d="M280 0H110C90 40 50 66 0 82c90 14 200-6 280-82Z"/>
    <path fill="url(#authWaveTop)" d="M232 0C206 44 160 72 90 88c70 10 150-14 190-60V0Z"/>
    <path fill="#d3e5fe" d="M280 28C246 80 180 112 84 128c80 12 160-8 196-46Z"/>
</svg>
<svg class="auth-wave auth-wave-left" viewBox="0 0 160 280" aria-hidden="true">
    <defs><linearGradient id="authWaveLeft" x1="0" y1="0" x2="0.6" y2="1"><stop offset="0" stop-color="#cde1fe"/><stop offset="1" stop-color="#eaf3ff"/></linearGradient></defs>
    <circle cx="-10" cy="140" r="140" fill="url(#authWaveLeft)"/>
    <circle cx="10" cy="186" r="94" fill="#f1f7ff"/>
</svg>

<div class="auth-page" data-bs-theme="light">
    <div class="auth-card">
        <div class="auth-side-col">
          @include('pages.auth.partials.side-panel')
        </div>
        <div class="auth-form-col">
            <a href="{{ url('/') }}" class="brand-logo">@if($portal->logoUrl())<img src="{{ $portal->logoUrl() }}" alt="{{ $portal->portalName() }}">@elseif($portal->portalName() === 'PickDrop')Pick<span>Drop</span>@else{{ $portal->portalName() }}@endif</a>
            <p class="auth-subtitle">Welcome back! Log in to your account.</p>

            <form class="forms-sample" method="POST" action="{{ route('auth.login.submit') }}">
                @csrf
              <div class="auth-field">
                <label for="userEmail" class="auth-label">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                    Email address
                </label>
                <div class="auth-input">
                    <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                    <input
                        type="email"
                        class="form-control @error('email') is-invalid @enderror"
                        id="userEmail"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="admin@gmail.com"
                        required
                        autocomplete="email"
                        autofocus
                    >
                </div>
                @error('email')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
              </div>

              <div class="auth-field">
                  <label for="userPassword" class="auth-label">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                    Password
                  </label>
                  <div class="auth-input">
                      <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                      <input
                          type="password"
                          class="form-control"
                          id="userPassword"
                          name="password"
                          autocomplete="current-password"
                          placeholder="••••••••"
                          required
                      >
                  </div>
              </div>

              <div class="auth-options-row">
                <div class="form-check">
                  <input
                      type="checkbox"
                      class="form-check-input"
                      id="authCheck"
                      name="remember"
                      {{ old('remember') ? 'checked' : '' }}
                  >
                  <label class="form-check-label" for="authCheck">
                    Remember me
                  </label>
                </div>
                <a href="{{ route('auth.forgot-password') }}" class="auth-forgot">Forgot password?</a>
              </div>

              <button type="submit" class="btn btn-login">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                    Log In
              </button>
              <p class="auth-legal"><span>By logging in you agree to our
                <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">Terms &amp; Conditions</a> and
                <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">Privacy Policy</a>.</span></p>
            </form>
        </div>
    </div>
</div>
@endsection

@push('plugin-scripts')
  <script src="{{ asset('build/plugins/sweetalert2/sweetalert2.min.js') }}"></script>
@endpush

@push('custom-scripts')
<script>
document.addEventListener("DOMContentLoaded", function () {
    @if(session('success'))
        Swal.fire({
            icon: 'success',
            title: 'Welcome Back!',
            toast: true,
            position: 'top',
            timer: 2000,
            showConfirmButton: false,
            customClass: { popup: 'pd-toast pd-toast-login' }
        });
    @endif

    @if(session('error'))
        Swal.fire({
            icon: 'error',
            title: @json((string) session('error')),
            toast: true,
            position: 'top',
            timer: 3000,
            showConfirmButton: false,
            customClass: { popup: 'pd-toast pd-toast-login' }
        });
    @endif
});
</script>
@endpush
