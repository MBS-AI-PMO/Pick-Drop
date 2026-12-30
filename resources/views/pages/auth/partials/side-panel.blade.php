{{-- Left side of the login card: van scene photo with the "Safe & Secure" message on top. --}}
<style>
.auth-side {
    position: relative;
    height: 100%;
    padding: 13.8% 1rem 58%;
    text-align: center;
    color: #fff;
    background: #04254f url("{{ asset('images/auth/login-panel.jpg') }}") center bottom / cover no-repeat;
}
.auth-side svg {
    display: block;
    width: 32%;
    margin: 5% auto 0;
    overflow: visible;
}
.auth-side h2 {
    margin: 1.1rem 0 0.7rem;
    color: #fff;
    font-family: 'Figtree', sans-serif;
    font-size: 2.2rem;
    font-weight: 700;
    line-height: 1.2;
}
.auth-side p {
    margin: 0;
    color: #dbe5f5;
    font-size: 1.26rem;
    line-height: 1.5;
}
@media (max-width: 1099.98px) {
    .auth-side { padding-left: 1rem; padding-right: 1rem; }
    .auth-side h2 { font-size: 1.6rem; }
    .auth-side p { font-size: 1rem; }
}
</style>

<div class="auth-side">
    <svg viewBox="0 0 92 82" aria-hidden="true">
        <path fill="#fff" fill-rule="evenodd" d="M47 66C41 55 24.5 39 24.5 22.500a22.5 22.5 0 0 1 45 0C69.5 39 53 55 47 66ZM47 34.700a12.2 12.2 0 1 0 0-24.4 12.2 12.2 0 0 0 0 24.400Z"/>
        <path stroke="#fff" stroke-width="2" stroke-linecap="round" d="M47 16.300v12.400M40.8 22.500h12.4"/>
        <path fill="#f3f7fd" d="M0 78c12-8 28-13 46-15.500C62 60 76 57.5 92 56 72 60.5 54 64 40 69.500c-9 3.5-10 7 0 9.2 5 1.1 10 1.6 15 1.900H12C7 80.6 3 79.8 0 78Z"/>
        <path fill="none" stroke="#c3d0e4" stroke-width="0.7" d="M17 79c1-6 8-10.5 19-13.5"/>
    </svg>
    <h2>Safe &amp; Secure</h2>
    <p>Student transport solutions<br>tailored for peace of mind.</p>
</div>
