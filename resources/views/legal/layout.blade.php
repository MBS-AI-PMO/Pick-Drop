<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title') · {{ $portal->portalName() }}</title>
  <link rel="shortcut icon" href="{{ $portal->faviconUrl() }}">
  <style>
    :root { --bg: #f3f5f9; --card: #ffffff; --text: #1b2130; --muted: #5a6275; --line: #e3e7ee; --link: #1d4ed8; --accent: #1d4ed8; --accent-soft: #e8efff; --th: #f6f8fb; --shadow: 0 1px 2px rgba(16,24,40,.04), 0 8px 28px rgba(16,24,40,.07); }
    @media (prefers-color-scheme: dark) {
      :root { --bg: #0f1115; --card: #181b21; --text: #eceef2; --muted: #aab0bd; --line: #2d323d; --link: #8fb0ff; --accent: #6f95ff; --accent-soft: #1f2a46; --th: #1e222a; --shadow: none; }
    }
    * { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body { margin: 0; background: var(--bg); color: var(--text); font: 16px/1.7 system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; }
    a { color: var(--link); }
    a:focus-visible, button:focus-visible, input:focus-visible, textarea:focus-visible { outline: 3px solid #f59e0b; outline-offset: 2px; }
    .skip { position: absolute; left: 8px; top: -60px; padding: 10px 16px; background: #1d4ed8; color: #fff; border-radius: 6px; z-index: 3000; }
    .skip:focus { top: 8px; }
    .wrap { width: min(900px, 100% - 32px); margin-inline: auto; }

    .topbar { position: sticky; top: 0; z-index: 100; background: color-mix(in srgb, var(--card) 88%, transparent); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border-bottom: 1px solid var(--line); }
    .topbar .wrap { display: flex; align-items: center; gap: 20px; min-height: 64px; }
    .brand { display: inline-flex; align-items: center; gap: 10px; font-weight: 700; font-size: 19px; color: var(--text); text-decoration: none; flex: none; }
    .brand img { max-height: 34px; }
    .tabs { display: flex; gap: 4px; margin-left: auto; overflow-x: auto; scrollbar-width: none; padding: 4px 0; }
    .tabs::-webkit-scrollbar { display: none; }
    .tabs a { white-space: nowrap; padding: 8px 14px; border-radius: 999px; font-size: 14px; font-weight: 600; color: var(--muted); text-decoration: none; transition: background .15s, color .15s; }
    .tabs a:hover { background: var(--accent-soft); color: var(--accent); }
    .tabs a[aria-current="page"] { background: var(--accent); color: #fff; }
    @media (max-width: 720px) {
      .topbar .wrap { flex-wrap: wrap; gap: 0; padding-top: 10px; }
      .tabs { margin-left: 0; width: 100%; padding-bottom: 10px; }
    }

    main { width: min(900px, 100% - 32px); margin: 28px auto 16px; background: var(--card); border: 1px solid var(--line); border-radius: 18px; padding: 40px clamp(20px, 5vw, 52px) 44px; box-shadow: var(--shadow); }
    h1 { font-size: clamp(26px, 4vw, 34px); line-height: 1.2; margin: 0 0 8px; letter-spacing: -.01em; }
    h2 { font-size: 19px; margin: 36px 0 10px; padding-left: 12px; border-left: 4px solid var(--accent); line-height: 1.3; }
    h3 { font-size: 16px; margin: 20px 0 6px; }
    p, li { color: var(--text); }
    li { margin: 4px 0; }
    .meta { display: inline-block; color: var(--muted); font-size: 13px; background: var(--th); border: 1px solid var(--line); border-radius: 999px; padding: 3px 12px; margin: 0 0 26px; }
    ul { padding-left: 22px; }
    table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 15px; margin: 12px 0; border: 1px solid var(--line); border-radius: 12px; overflow: hidden; }
    th, td { text-align: left; padding: 12px 14px; border-bottom: 1px solid var(--line); vertical-align: top; }
    th { background: var(--th); font-size: 13px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
    tbody tr:last-child td { border-bottom: 0; }
    tbody td:first-child { font-weight: 600; white-space: nowrap; }
    @media (max-width: 640px) { table { display: block; overflow-x: auto; } }

    .business-details { margin-top: 18px; padding: 16px 18px; background: var(--th); border: 1px solid var(--line); border-radius: 12px; font-size: 15px; line-height: 1.6; }
    footer { width: min(900px, 100% - 32px); margin-inline: auto; padding: 8px 0 80px; color: var(--muted); font-size: 14px; }
    footer nav { display: flex; flex-wrap: wrap; gap: 6px 18px; margin-bottom: 12px; }
    footer .business-details { background: transparent; border: 0; padding: 0; margin: 0; }

    label { display: block; font-weight: 600; margin: 16px 0 6px; }
    input[type=text], input[type=email], textarea { width: 100%; padding: 11px 13px; font: inherit; color: var(--text); background: var(--bg); border: 1px solid #8a91a0; border-radius: 10px; }
    input[type=text]:focus, input[type=email]:focus, textarea:focus { border-color: var(--accent); }
    .btn { margin-top: 22px; padding: 12px 24px; font: inherit; font-weight: 600; color: #fff; background: var(--accent); border: 0; border-radius: 10px; cursor: pointer; }
    .btn:hover { filter: brightness(1.08); }
    .alert { padding: 12px 16px; border-radius: 10px; margin: 0 0 20px; border: 1px solid; }
    .alert--ok { background: #e7f6ec; color: #14532d; border-color: #86c9a0; }
    .alert--err { background: #fdeaea; color: #7f1d1d; border-color: #e8a0a0; }
    .field-error { color: #b42318; font-size: 14px; margin-top: 4px; }
    .check { display: flex; gap: 10px; align-items: flex-start; font-weight: 400; }
    .check input { margin-top: 5px; }
  </style>
</head>
<body>
  <a href="#content" class="skip">Skip to main content</a>
  @php
    $legalTabs = [
      'legal.privacy' => 'Privacy Policy',
      'legal.terms' => 'Terms & Conditions',
      'legal.refund' => 'Refund Policy',
      'legal.cookies' => 'Cookie Policy',
      'legal.data-deletion' => 'Delete my data',
    ];
  @endphp
  <header class="topbar">
    <div class="wrap">
      <a href="{{ url('/') }}" class="brand">
        @if($portal->logoUrl())<img src="{{ $portal->logoUrl() }}" alt="">@endif
        <span>{{ $portal->portalName() }}</span>
      </a>
      <nav class="tabs" aria-label="Legal pages">
        @foreach($legalTabs as $routeName => $label)
          <a href="{{ route($routeName) }}" @if(request()->routeIs($routeName)) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
      </nav>
    </div>
  </header>

  <main id="content" tabindex="-1">
    @yield('content')
  </main>

  <footer>
    <nav aria-label="Legal">
      <a href="{{ route('legal.privacy') }}">Privacy Policy</a>
      <a href="{{ route('legal.terms') }}">Terms &amp; Conditions</a>
      <a href="{{ route('legal.refund') }}">Refund Policy</a>
      <a href="{{ route('legal.cookies') }}">Cookie Policy</a>
      <a href="{{ route('legal.data-deletion') }}">Delete my data</a>
    </nav>
    @include('legal.partials.business')
  </footer>

  @include('layout.partials.cookie-consent')
</body>
</html>
