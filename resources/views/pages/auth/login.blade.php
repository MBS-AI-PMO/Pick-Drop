@extends('layout.master2')

@push('plugin-styles')
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />
  <link href="{{ asset('build/plugins/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" />
@endpush

@push('style')
<style>
body {
    background: #eef4fb;
    font-family: 'Outfit', 'Inter', sans-serif;
}
[data-bs-theme="dark"] body {
    background: #14171c;
}

.auth-page {
    position: relative;
    z-index: 1;
}

.auth-blobs {
    position: fixed;
    inset: 0;
    pointer-events: none;
    z-index: 0;
    overflow: hidden;
}
.auth-blobs span {
    position: absolute;
    border-radius: 50%;
    filter: blur(2px);
}
.auth-blobs .blob-tr {
    width: 280px;
    height: 280px;
    top: -90px;
    right: -70px;
    background: radial-gradient(circle, #d7e8ff 0%, rgba(215, 232, 255, 0) 70%);
}
.auth-blobs .blob-br {
    width: 340px;
    height: 340px;
    bottom: -140px;
    right: 8%;
    background: radial-gradient(circle, #dceeff 0%, rgba(220, 238, 255, 0) 70%);
}
.auth-blobs .blob-bl {
    width: 220px;
    height: 220px;
    bottom: 8%;
    left: -80px;
    background: radial-gradient(circle, #e4f0ff 0%, rgba(228, 240, 255, 0) 70%);
}

.auth-card {
    border: 0;
    border-radius: 28px;
    overflow: hidden;
    box-shadow: 0 24px 60px rgba(29, 53, 87, 0.16);
    background: #ffffff;
}
[data-bs-theme="dark"] .auth-card {
    background: #1e2129;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
}

.auth-side-wrapper {
    position: relative;
    width: 100%;
    height: 100%;
    min-height: 620px;
    background: linear-gradient(180deg, #1a3d78 0%, #143264 38%, #0d2450 100%);
    overflow: hidden;
}
.auth-side-van {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 44%;
    background:
        url('{{ asset('images/auth/login-van.jpg') }}') center 58% / 145% auto no-repeat;
    pointer-events: none;
}
.auth-side-van::after {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, #143264 0%, rgba(20, 50, 100, 0.55) 16%, rgba(8, 24, 56, 0.08) 42%, rgba(8, 24, 56, 0.38) 100%);
}
.auth-side-wrapper::before {
    content: "";
    position: absolute;
    inset: 0;
    background:
        radial-gradient(circle at 18% 14%, rgba(255,255,255,0.16) 0 2px, transparent 3px),
        radial-gradient(circle at 82% 18%, rgba(255,255,255,0.12) 0 2px, transparent 3px),
        radial-gradient(circle at 12% 48%, rgba(255,255,255,0.08) 0 1px, transparent 2px);
    pointer-events: none;
    z-index: 1;
}

.auth-pin {
    position: absolute;
    color: rgba(147, 197, 253, 0.55);
    z-index: 2;
}
.auth-pin svg {
    width: 22px;
    height: 22px;
}
.auth-pin-tl { top: 22px; left: 28px; }
.auth-pin-tr { top: 36px; right: 42px; opacity: 0.7; }
.auth-pin-ml { top: 46%; left: 18px; opacity: 0.45; }
.auth-pin-br { bottom: 38%; right: 22px; opacity: 0.5; }

.auth-side-copy {
    position: relative;
    z-index: 3;
    padding: 5.25rem 2rem 0;
    text-align: center;
}
.auth-hero-icon {
    width: 132px;
    height: 132px;
    margin: 0 auto 1.15rem;
    color: #fff;
    filter: drop-shadow(0 10px 18px rgba(0, 0, 0, 0.25));
}
.auth-side-copy h3 {
    color: #fff;
    font-weight: 700;
    font-size: 1.7rem;
    letter-spacing: 0.01em;
    margin-bottom: 0.55rem;
}
.auth-side-copy p {
    color: rgba(255, 255, 255, 0.78);
    font-size: 0.98rem;
    line-height: 1.45;
    max-width: 230px;
    margin: 0 auto;
}

.auth-form-col {
    position: relative;
    background: #fff;
}
[data-bs-theme="dark"] .auth-form-col {
    background: #1e2129;
}
.auth-form-col::before,
.auth-form-col::after {
    content: "";
    position: absolute;
    border-radius: 50%;
    background: #edf5ff;
    pointer-events: none;
}
.auth-form-col::before {
    width: 160px;
    height: 160px;
    top: -70px;
    right: -50px;
}
.auth-form-col::after {
    width: 90px;
    height: 90px;
    bottom: 80px;
    right: -30px;
    opacity: 0.85;
}
[data-bs-theme="dark"] .auth-form-col::before,
[data-bs-theme="dark"] .auth-form-col::after {
    background: #252833;
}

.auth-form-wrapper {
    position: relative;
    z-index: 1;
    padding: 3.15rem 3.1rem 2.6rem;
}

.brand-logo {
    font-size: 2rem;
    font-weight: 800;
    color: #15233b;
    text-decoration: none;
    display: inline-block;
    line-height: 1;
    letter-spacing: -0.03em;
}
.brand-logo span {
    position: relative;
    color: #e11d2e;
    display: inline-block;
}
.brand-logo span::after {
    content: "";
    position: absolute;
    left: 0;
    right: -2px;
    bottom: -4px;
    height: 4px;
    background: #e11d2e;
    border-radius: 99px;
    transform: rotate(-4deg);
}
[data-bs-theme="dark"] .brand-logo {
    color: #f1faee;
}

.auth-subtitle {
    color: #6b7280;
    font-size: 0.98rem;
    font-weight: 400;
    margin: 0.85rem 0 1.6rem;
}

.auth-label {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    color: #374151;
    font-size: 0.86rem;
    font-weight: 500;
    margin-bottom: 0.45rem;
}
.auth-label svg {
    width: 15px;
    height: 15px;
    color: #6b7280;
}
[data-bs-theme="dark"] .auth-label {
    color: #d1d5db;
}

.auth-input {
    position: relative;
}
.auth-input .form-control {
    height: 48px;
    border-radius: 10px;
    padding: 0.7rem 1rem 0.7rem 2.7rem;
    border: 1px solid #e5e7eb;
    background: #fff;
    font-size: 0.95rem;
    color: #111827;
    box-shadow: none;
}
.auth-input .form-control::placeholder {
    color: #9ca3af;
}
.auth-input .form-control:focus {
    border-color: #93c5fd;
    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.12);
    background: #fff;
}
.auth-input-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    width: 16px;
    height: 16px;
    color: #9ca3af;
    pointer-events: none;
    z-index: 2;
}
.auth-input .pd-pw-wrap > input.pd-pw-input {
    padding-left: 2.7rem !important;
    padding-right: 2.75rem !important;
}
[data-bs-theme="dark"] .auth-input .form-control {
    background: #252833;
    border-color: #323644;
    color: #fff;
}

.auth-options-row {
    margin-top: 0.35rem;
    margin-bottom: 1.35rem;
}
.auth-options-row .form-check-input {
    width: 16px;
    height: 16px;
    border-radius: 4px;
    border-color: #d1d5db;
    margin-top: 0.15rem;
}
.auth-options-row .form-check-input:checked {
    background-color: #1d3557;
    border-color: #1d3557;
}
.auth-options-row .form-check-label {
    color: #6b7280;
    font-size: 0.9rem;
}
.text-primary-custom {
    color: #e11d2e !important;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
}
.text-primary-custom:hover {
    text-decoration: underline;
}

.btn-login {
    height: 50px;
    background: #1a365d;
    border: none;
    border-radius: 999px;
    padding: 0.8rem;
    font-weight: 600;
    letter-spacing: 0;
    box-shadow: 0 10px 20px rgba(26, 54, 93, 0.22);
}
.btn-login:hover,
.btn-login:focus {
    background: #122744;
    color: #fff;
}
.btn-login svg {
    width: 18px;
    height: 18px;
}

.auth-divider {
    display: flex;
    align-items: center;
    gap: 0.85rem;
    color: #9ca3af;
    font-size: 0.86rem;
    margin: 1.15rem 0 1rem;
}
.auth-divider::before,
.auth-divider::after {
    content: "";
    flex: 1;
    height: 1px;
    background: #edf0f4;
}
[data-bs-theme="dark"] .auth-divider::before,
[data-bs-theme="dark"] .auth-divider::after {
    background: #323644;
}

.social-row {
    display: flex;
    justify-content: center;
    gap: 0.85rem;
}
.social-btn {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    border: 1px solid #eef0f4;
    background: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 10px rgba(16, 24, 40, 0.06);
    padding: 0;
}
.social-btn:hover {
    background: #f8fafc;
    border-color: #e5e7eb;
}
.social-btn img,
.social-btn svg {
    width: 18px;
    height: 18px;
    display: block;
}
[data-bs-theme="dark"] .social-btn {
    background: #252833;
    border-color: #323644;
}

@media (max-width: 767.98px) {
    .auth-side-wrapper {
        min-height: 280px;
    }
    .auth-form-wrapper {
        padding: 1.85rem 1.25rem 1.6rem;
    }
    .auth-side-copy {
        padding-top: 2.4rem;
        padding-bottom: 1.5rem;
    }
}
</style>
@endpush

@section('content')
<div class="auth-blobs" aria-hidden="true">
    <span class="blob-tr"></span>
    <span class="blob-br"></span>
    <span class="blob-bl"></span>
</div>

<div class="row w-100 mx-0 auth-page justify-content-center">
  <div class="col-md-10 col-lg-9 col-xl-8 mx-auto">
    <div class="auth-card">
      <div class="row g-0">
        <div class="col-md-5 d-none d-md-block">
          <div class="auth-side-wrapper">
            <div class="auth-side-van" aria-hidden="true"></div>
            <span class="auth-pin auth-pin-tl">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>
            </span>
            <span class="auth-pin auth-pin-tr">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>
            </span>
            <span class="auth-pin auth-pin-ml">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>
            </span>
            <span class="auth-pin auth-pin-br">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>
            </span>

            <div class="auth-side-copy">
                <div class="auth-hero-icon">
                    <svg viewBox="0 0 140 120" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M8 70c18-8 34-22 44-40" stroke="white" stroke-width="5" stroke-linecap="round"/>
                        <path d="M10 82c20-6 38-16 52-32" stroke="white" stroke-width="4" stroke-linecap="round" opacity="0.55"/>
                        <path d="M14 94c22-4 40-12 56-26" stroke="white" stroke-width="3.2" stroke-linecap="round" opacity="0.3"/>
                        <path d="M62 8c-16.6 0-30 13.2-30 29.4C32 59 62 92 62 92s30-33 30-54.6C92 21.2 78.6 8 62 8z" fill="white"/>
                        <rect x="51" y="24" width="22" height="19" rx="4" fill="#163a73"/>
                        <path d="M55 33.5h14M62 26.5v14" stroke="white" stroke-width="2.4" stroke-linecap="round"/>
                        <path d="M78 78h28c2.6 0 4.9 1.7 5.7 4.2l4.1 12.3H78V78z" fill="white"/>
                        <rect x="78" y="94" width="42" height="14" rx="2.4" fill="white"/>
                        <circle cx="88" cy="109" r="6.2" fill="white"/>
                        <circle cx="88" cy="109" r="3.1" fill="#163a73"/>
                        <circle cx="112" cy="109" r="6.2" fill="white"/>
                        <circle cx="112" cy="109" r="3.1" fill="#163a73"/>
                        <rect x="82" y="83" width="12" height="8" rx="1.6" fill="#163a73" opacity="0.22"/>
                    </svg>
                </div>
                <h3>Safe &amp; Secure</h3>
                <p>Student transport solutions tailored for peace of mind.</p>
            </div>
          </div>
        </div>
        <div class="col-md-7 ps-md-0 auth-form-col">
          <div class="auth-form-wrapper">
            <a href="{{ url('/') }}" class="brand-logo">@if($portal->logoUrl())<img src="{{ $portal->logoUrl() }}" alt="{{ $portal->portalName() }}" style="max-height:52px; max-width:100%;">@elseif($portal->portalName() === 'PickDrop')Pick<span>Drop</span>@else{{ $portal->portalName() }}@endif</a>
            <p class="auth-subtitle">Welcome back! Log in to your account.</p>

            <form class="forms-sample" method="POST" action="{{ route('auth.login.submit') }}">
                @csrf
              <div class="mb-3">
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

              <div class="mb-3">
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

              <div class="d-flex justify-content-between align-items-center auth-options-row">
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
                <a href="{{ route('auth.forgot-password') }}" class="text-primary-custom">Forgot password?</a>
              </div>

              <button type="submit" class="btn btn-login text-white w-100 d-flex justify-content-center align-items-center gap-2">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                    Log In
              </button>
              <p class="small text-center mt-3 mb-0" style="color:#4b5262;">
                By logging in you agree to our
                <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">Terms &amp; Conditions</a> and
                <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">Privacy Policy</a>.
              </p>
            </form>

            <div class="auth-divider">or continue with</div>
            <div class="social-row">
                <button type="button" class="social-btn js-social-login" data-provider="Google" aria-label="Continue with Google">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#EA4335" d="M12 10.2v3.6h5.1c-.2 1.2-1.5 3.6-5.1 3.6-3.1 0-5.6-2.5-5.6-5.6S8.9 6.2 12 6.2c1.8 0 2.9.7 3.6 1.4l2.4-2.4C16.6 3.8 14.5 3 12 3 7 3 3 7 3 12s4 9 9 9c5.2 0 8.6-3.6 8.6-8.7 0-.6 0-1-.1-1.5H12z"/>
                        <path fill="#4285F4" d="M20.6 12.3c0-.5 0-.9-.1-1.5H12v3.6h5.1"/>
                        <path fill="#FBBC05" d="M12 21c2.4 0 4.5-.8 6-2.2l-2.9-2.2c-.8.6-1.9 1-3.1 1-2.4 0-4.4-1.6-5.1-3.8H3.8v2.3C5.3 19.1 8.4 21 12 21z"/>
                        <path fill="#34A853" d="M6.9 13.8A5.4 5.4 0 0 1 6.6 12c0-.6.1-1.2.3-1.8V7.9H3.8A9 9 0 0 0 3 12c0 1.5.4 2.8 1 4l2.9-2.2z"/>
                    </svg>
                </button>
                <button type="button" class="social-btn js-social-login" data-provider="Microsoft" aria-label="Continue with Microsoft">
                    <svg viewBox="0 0 23 23" aria-hidden="true">
                        <rect width="10" height="10" x="1" y="1" fill="#F25022"/>
                        <rect width="10" height="10" x="12" y="1" fill="#7FBA00"/>
                        <rect width="10" height="10" x="1" y="12" fill="#00A4EF"/>
                        <rect width="10" height="10" x="12" y="12" fill="#FFB900"/>
                    </svg>
                </button>
                <button type="button" class="social-btn js-social-login" data-provider="Apple" aria-label="Continue with Apple">
                    <svg viewBox="0 0 24 24" fill="#111" aria-hidden="true">
                        <path d="M16.4 12.6c0-2.1 1.7-3.1 1.8-3.2-1-1.4-2.5-1.6-3-1.6-1.3-.1-2.5.8-3.1.8s-1.6-.8-2.7-.7c-1.4.1-2.6.8-3.3 2-1.4 2.5-.4 6.1 1 8.1.7 1 1.5 2.1 2.6 2 1 .1 1.4-.7 2.7-.7s1.6.7 2.7.6c1.1-.1 1.8-1 2.5-2 .8-1.1 1.1-2.2 1.1-2.3-.1 0-2.1-.8-2.1-3zM14.6 6.5c.6-.7 1-1.7.9-2.7-0.9.1-1.9.6-2.5 1.3-.6.6-1.1 1.6-1 2.6 1 .1 1.9-.5 2.6-1.2z"/>
                    </svg>
                </button>
            </div>
          </div>
        </div>
      </div>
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

    document.querySelectorAll('.js-social-login').forEach(function (btn) {
        btn.addEventListener('click', function () {
            Swal.fire({
                icon: 'info',
                title: btn.getAttribute('data-provider') + ' sign-in',
                text: 'Social login is not enabled for the admin panel. Please use your email and password.',
                confirmButtonColor: '#1a365d',
                scrollbarPadding: false,
                customClass: { popup: 'rounded-4' }
            });
        });
    });
});
</script>
@endpush
