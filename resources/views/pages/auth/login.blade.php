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
    background:
        radial-gradient(120% 70% at 50% 22%, rgba(59, 130, 246, 0.42) 0%, rgba(59, 130, 246, 0) 55%),
        radial-gradient(60% 40% at 100% 0%, rgba(96, 165, 250, 0.35) 0%, rgba(96, 165, 250, 0) 70%),
        radial-gradient(70% 45% at 0% 62%, rgba(225, 29, 46, 0.22) 0%, rgba(225, 29, 46, 0) 70%),
        linear-gradient(160deg, #1e4a8f 0%, #163a73 35%, #0f2a5c 65%, #0a1f45 100%);
    overflow: hidden;
    isolation: isolate;
}
/* faint map grid, fading toward the bottom */
.auth-side-grid {
    position: absolute;
    inset: 0;
    background:
        repeating-linear-gradient(0deg, rgba(255,255,255,0.05) 0 1px, transparent 1px 34px),
        repeating-linear-gradient(90deg, rgba(255,255,255,0.05) 0 1px, transparent 1px 34px);
    -webkit-mask-image: radial-gradient(90% 60% at 50% 30%, #000 0%, transparent 85%);
            mask-image: radial-gradient(90% 60% at 50% 30%, #000 0%, transparent 85%);
    pointer-events: none;
    z-index: 0;
}
/* animated route connecting the pins */
.auth-side-route {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 2;
}
.auth-side-route .route-glow {
    stroke: rgba(147, 197, 253, 0.16);
    stroke-width: 8;
    fill: none;
    stroke-linecap: round;
}
.auth-side-route .route-line {
    stroke: rgba(191, 219, 254, 0.6);
    stroke-width: 2;
    fill: none;
    stroke-linecap: round;
    stroke-dasharray: 2 10;
    animation: authRouteFlow 2.4s linear infinite;
}
.auth-side-route .route-line.alt {
    stroke: rgba(191, 219, 254, 0.3);
    animation-duration: 3.6s;
}
.auth-side-route .route-stop {
    fill: #fff;
    opacity: 0.85;
}
.auth-side-route .route-stop-ring {
    fill: none;
    stroke: rgba(255, 255, 255, 0.45);
    stroke-width: 1.5;
    transform-box: fill-box;
    transform-origin: center;
    animation: authStopPulse 2.6s ease-out infinite;
}
@keyframes authRouteFlow {
    to { stroke-dashoffset: -24; }
}
@keyframes authStopPulse {
    0%   { transform: scale(0.6); opacity: 0.9; }
    100% { transform: scale(2.2); opacity: 0; }
}
.auth-side-van {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 44%;
    pointer-events: none;
}
.auth-side-van svg {
    display: block;
    width: 100%;
    height: 100%;
}
.auth-side-van .road-dash {
    stroke: rgba(255, 255, 255, 0.55);
    stroke-width: 3;
    stroke-dasharray: 18 16;
    animation: authRoadMove 0.9s linear infinite;
}
.auth-side-van .van-body {
    animation: authVanBob 1.2s ease-in-out infinite;
}
.auth-side-van .van-wheel {
    transform-box: fill-box;
    transform-origin: center;
    animation: authWheelSpin 0.7s linear infinite;
}
.auth-side-van .lamp-glow {
    animation: authLampFlicker 5s ease-in-out infinite;
}
@keyframes authRoadMove {
    to { stroke-dashoffset: 34; }
}
@keyframes authVanBob {
    0%, 100% { transform: translateY(0); }
    50%      { transform: translateY(-1.2px); }
}
@keyframes authWheelSpin {
    to { transform: rotate(360deg); }
}
@keyframes authLampFlicker {
    0%, 100% { opacity: 1; }
    50%      { opacity: 0.75; }
}
@media (prefers-reduced-motion: reduce) {
    .auth-side-van .road-dash,
    .auth-side-van .van-body,
    .auth-side-van .van-wheel,
    .auth-side-van .lamp-glow {
        animation: none;
    }
}
.auth-side-wrapper::before {
    content: "";
    position: absolute;
    inset: 0;
    background:
        radial-gradient(circle at 18% 14%, rgba(255,255,255,0.22) 0 1.5px, transparent 2.5px),
        radial-gradient(circle at 82% 18%, rgba(255,255,255,0.18) 0 1.5px, transparent 2.5px),
        radial-gradient(circle at 12% 48%, rgba(255,255,255,0.14) 0 1px, transparent 2px),
        radial-gradient(circle at 70% 40%, rgba(255,255,255,0.14) 0 1px, transparent 2px),
        radial-gradient(circle at 40% 8%, rgba(255,255,255,0.16) 0 1px, transparent 2px),
        radial-gradient(circle at 92% 52%, rgba(255,255,255,0.12) 0 1px, transparent 2px);
    pointer-events: none;
    z-index: 1;
}

.auth-pin {
    position: absolute;
    color: rgba(147, 197, 253, 0.75);
    z-index: 2;
    filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.3));
    animation: authPinFloat 4s ease-in-out infinite;
}
.auth-pin-tr { animation-delay: -1s; }
.auth-pin-ml { animation-delay: -2s; }
.auth-pin-br { animation-delay: -3s; color: rgba(252, 165, 165, 0.8); }
.auth-pin svg {
    width: 22px;
    height: 22px;
}
@keyframes authPinFloat {
    0%, 100% { transform: translateY(0); }
    50%      { transform: translateY(-5px); }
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
    position: relative;
    width: 132px;
    height: 132px;
    margin: 0 auto 1.15rem;
    color: #fff;
    filter: drop-shadow(0 10px 18px rgba(0, 0, 0, 0.25));
}
.auth-hero-icon svg {
    position: relative;
    z-index: 1;
}
.auth-hero-icon::before,
.auth-hero-icon::after {
    content: "";
    position: absolute;
    left: 50%;
    top: 50%;
    border-radius: 50%;
    transform: translate(-50%, -50%);
    pointer-events: none;
}
.auth-hero-icon::before {
    width: 210px;
    height: 210px;
    background: radial-gradient(circle, rgba(96, 165, 250, 0.45) 0%, rgba(96, 165, 250, 0.12) 45%, rgba(96, 165, 250, 0) 70%);
}
.auth-hero-icon::after {
    width: 170px;
    height: 170px;
    border: 1px solid rgba(191, 219, 254, 0.25);
    box-shadow: 0 0 0 22px rgba(191, 219, 254, 0.04), 0 0 0 44px rgba(191, 219, 254, 0.025);
}
.auth-side-copy h3 {
    text-shadow: 0 2px 12px rgba(0, 0, 0, 0.25);
}

@media (prefers-reduced-motion: reduce) {
    .auth-pin,
    .auth-side-route .route-line,
    .auth-side-route .route-stop-ring {
        animation: none;
    }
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
            <div class="auth-side-grid" aria-hidden="true"></div>
            <svg class="auth-side-route" viewBox="0 0 380 620" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <path class="route-glow" d="M39 46 C 8 130, 70 200, 29 307 S 190 340, 347 384"/>
                <path class="route-line" d="M39 46 C 8 130, 70 200, 29 307 S 190 340, 347 384"/>
                <path class="route-line alt" d="M327 60 C 372 140, 300 210, 366 300"/>
                <circle class="route-stop-ring" cx="29" cy="307" r="7"/>
                <circle class="route-stop" cx="29" cy="307" r="3"/>
                <circle class="route-stop-ring" cx="347" cy="384" r="7" style="animation-delay:-1.3s"/>
                <circle class="route-stop" cx="347" cy="384" r="3"/>
            </svg>
            <div class="auth-side-van" aria-hidden="true">
                <svg viewBox="0 0 380 272" preserveAspectRatio="xMidYMax slice" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="authSkyFade" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#1a3e7c" stop-opacity="0"/>
                            <stop offset="1" stop-color="#1a3e7c" stop-opacity="0.55"/>
                        </linearGradient>
                        <linearGradient id="authRoad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#0b1c3f"/>
                            <stop offset="1" stop-color="#06122b"/>
                        </linearGradient>
                        <linearGradient id="authBeam" x1="0" y1="0" x2="1" y2="0">
                            <stop offset="0" stop-color="#fde68a" stop-opacity="0.45"/>
                            <stop offset="1" stop-color="#fde68a" stop-opacity="0"/>
                        </linearGradient>
                        <linearGradient id="authGlass" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0" stop-color="#3b6cb8"/>
                            <stop offset="1" stop-color="#1b3a70"/>
                        </linearGradient>
                        <radialGradient id="authLamp" cx="0.5" cy="0.5" r="0.5">
                            <stop offset="0" stop-color="#fde68a" stop-opacity="0.55"/>
                            <stop offset="1" stop-color="#fde68a" stop-opacity="0"/>
                        </radialGradient>
                    </defs>

                    <!-- horizon glow -->
                    <rect x="0" y="60" width="380" height="150" fill="url(#authSkyFade)"/>

                    <!-- back skyline -->
                    <g fill="#1d4282" opacity="0.75">
                        <rect x="0" y="120" width="26" height="90"/>
                        <rect x="30" y="96" width="22" height="114"/>
                        <rect x="56" y="132" width="30" height="78"/>
                        <rect x="92" y="88" width="18" height="122"/>
                        <rect x="114" y="112" width="28" height="98"/>
                        <rect x="150" y="100" width="20" height="110"/>
                        <rect x="176" y="128" width="34" height="82"/>
                        <rect x="216" y="92" width="22" height="118"/>
                        <rect x="244" y="118" width="26" height="92"/>
                        <rect x="276" y="104" width="20" height="106"/>
                        <rect x="302" y="126" width="32" height="84"/>
                        <rect x="340" y="98" width="20" height="112"/>
                        <rect x="364" y="122" width="16" height="88"/>
                    </g>

                    <!-- front skyline -->
                    <g fill="#10295a">
                        <rect x="8" y="146" width="34" height="64"/>
                        <rect x="46" y="128" width="24" height="82"/>
                        <rect x="74" y="152" width="40" height="58"/>
                        <rect x="120" y="136" width="26" height="74"/>
                        <rect x="152" y="156" width="36" height="54"/>
                        <rect x="194" y="132" width="24" height="78"/>
                        <rect x="224" y="150" width="38" height="60"/>
                        <rect x="268" y="140" width="22" height="70"/>
                        <rect x="296" y="154" width="36" height="56"/>
                        <rect x="338" y="134" width="26" height="76"/>
                    </g>

                    <!-- lit windows -->
                    <g fill="#fcd34d">
                        <rect x="52" y="136" width="4" height="5" opacity="0.7"/>
                        <rect x="60" y="148" width="4" height="5" opacity="0.45"/>
                        <rect x="126" y="144" width="4" height="5" opacity="0.6"/>
                        <rect x="134" y="160" width="4" height="5" opacity="0.4"/>
                        <rect x="200" y="140" width="4" height="5" opacity="0.65"/>
                        <rect x="208" y="156" width="4" height="5" opacity="0.4"/>
                        <rect x="274" y="148" width="4" height="5" opacity="0.55"/>
                        <rect x="344" y="142" width="4" height="5" opacity="0.6"/>
                        <rect x="352" y="160" width="4" height="5" opacity="0.4"/>
                        <rect x="16" y="156" width="4" height="5" opacity="0.5"/>
                        <rect x="306" y="164" width="4" height="5" opacity="0.45"/>
                    </g>

                    <!-- trees -->
                    <g fill="#0d3b52">
                        <rect x="35" y="190" width="3" height="16" fill="#0a2340"/>
                        <circle cx="36.5" cy="186" r="11"/>
                        <rect x="310" y="188" width="3" height="18" fill="#0a2340"/>
                        <circle cx="311.5" cy="183" r="13"/>
                        <circle cx="330" cy="192" r="8"/>
                    </g>

                    <!-- street lamps -->
                    <g>
                        <circle class="lamp-glow" cx="88" cy="146" r="26" fill="url(#authLamp)"/>
                        <rect x="86.5" y="146" width="3" height="62" fill="#0a2340"/>
                        <rect x="82" y="142" width="12" height="5" rx="2.5" fill="#fde68a"/>
                        <circle class="lamp-glow" cx="262" cy="146" r="26" fill="url(#authLamp)"/>
                        <rect x="260.5" y="146" width="3" height="62" fill="#0a2340"/>
                        <rect x="256" y="142" width="12" height="5" rx="2.5" fill="#fde68a"/>
                    </g>

                    <!-- road -->
                    <rect x="0" y="206" width="380" height="66" fill="url(#authRoad)"/>
                    <rect x="0" y="204" width="380" height="3" fill="#2b4f8c" opacity="0.8"/>
                    <line class="road-dash" x1="-40" y1="248" x2="420" y2="248"/>

                    <!-- van -->
                    <ellipse cx="200" cy="232" rx="98" ry="5" fill="#000" opacity="0.35"/>
                    <path d="M288 196 L380 182 L380 232 L288 210 Z" fill="url(#authBeam)"/>
                    <g class="van-body">
                        <path d="M112 222 V158 Q112 144 126 144 H240 Q252 144 259 153 L279 182 Q288 186 288 196 V215 Q288 222 281 222 Z" fill="#f8fafc"/>
                        <path d="M112 200 H288 V215 Q288 222 281 222 H112 Z" fill="#dbe4ef"/>
                        <rect x="112" y="192" width="176" height="6" fill="#e11d2e"/>
                        <rect x="122" y="154" width="30" height="24" rx="4" fill="url(#authGlass)"/>
                        <rect x="158" y="154" width="30" height="24" rx="4" fill="url(#authGlass)"/>
                        <rect x="194" y="154" width="30" height="24" rx="4" fill="url(#authGlass)"/>
                        <path d="M230 154 H248 Q252 154 255 158 L270 182 H230 Z" fill="url(#authGlass)"/>
                        <path d="M124 156 l10 0 l-10 14 z M160 156 l10 0 l-10 14 z M196 156 l10 0 l-10 14 z" fill="#fff" opacity="0.18"/>
                        <rect x="227" y="152" width="2" height="48" fill="#cbd5e1"/>
                        <rect x="234" y="186" width="10" height="2.5" rx="1.2" fill="#94a3b8"/>
                        <rect x="268" y="176" width="7" height="9" rx="2" fill="#1e293b"/>
                        <rect x="281" y="186" width="7" height="6" rx="2" fill="#fde68a"/>
                        <rect x="110" y="182" width="4" height="10" rx="1.5" fill="#e11d2e"/>
                        <rect x="108" y="214" width="182" height="8" rx="4" fill="#64748b"/>
                    </g>
                    <circle cx="146" cy="222" r="16" fill="#0a1f45"/>
                    <circle cx="254" cy="222" r="16" fill="#0a1f45"/>
                    <g class="van-wheel">
                        <circle cx="146" cy="222" r="12.5" fill="#111827"/>
                        <circle cx="146" cy="222" r="6" fill="#94a3b8"/>
                        <path d="M146 216 V228 M140 222 H152" stroke="#475569" stroke-width="1.6"/>
                    </g>
                    <g class="van-wheel">
                        <circle cx="254" cy="222" r="12.5" fill="#111827"/>
                        <circle cx="254" cy="222" r="6" fill="#94a3b8"/>
                        <path d="M254 216 V228 M248 222 H260" stroke="#475569" stroke-width="1.6"/>
                    </g>
                </svg>
            </div>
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
