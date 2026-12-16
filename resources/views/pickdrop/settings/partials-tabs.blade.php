@php
  $settingsTabs = [
    ['route' => 'portal-settings.edit', 'match' => 'portal-settings.*', 'icon' => 'palette', 'label' => 'Portal & Branding'],
    ['route' => 'mail-settings.edit', 'match' => 'mail-settings.*', 'icon' => 'mail', 'label' => 'Email'],
    ['route' => 'email-templates.index', 'match' => 'email-templates.*', 'icon' => 'file-text', 'label' => 'Email Templates'],
    ['route' => 'data-requests.index', 'match' => 'data-requests.*', 'icon' => 'shield-check', 'label' => 'Privacy Requests'],
    ['route' => 'platform-settings.edit', 'match' => 'platform-settings.*', 'icon' => 'plug', 'label' => 'Platform & Integrations'],
  ];
@endphp
<nav class="st-tabs" aria-label="Settings sections">
  @foreach($settingsTabs as $tab)
    <a href="{{ route($tab['route']) }}" class="st-tab {{ request()->routeIs($tab['match']) ? 'is-active' : '' }}" @if(request()->routeIs($tab['match'])) aria-current="page" @endif>
      <i data-lucide="{{ $tab['icon'] }}"></i>
      <span>{{ $tab['label'] }}</span>
    </a>
  @endforeach
</nav>

<style>
  .st-tabs {
    display: flex; gap: 4px; margin-bottom: 24px; padding: 4px; width: max-content; max-width: 100%;
    overflow-x: auto; scrollbar-width: none;
    background: rgba(100, 100, 120, .08); border-radius: 10px;
  }
  .st-tabs::-webkit-scrollbar { display: none; }
  .st-tab {
    display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; white-space: nowrap;
    font-size: 13px; font-weight: 500; color: var(--bs-secondary-color, #6d7177); text-decoration: none;
    border-radius: 7px; transition: background-color .15s ease, color .15s ease, box-shadow .15s ease;
  }
  .st-tab [data-lucide], .st-tab svg { width: 16px; height: 16px; stroke-width: 1.8; flex-shrink: 0; }
  .st-tab:hover { color: var(--bs-body-color, #15171c); }
  .st-tab.is-active {
    color: var(--bs-primary, #6571ff); font-weight: 600;
    background: var(--bs-body-bg, #fff); box-shadow: 0 1px 3px rgba(0, 0, 0, .12);
  }
  @media (max-width: 575.98px) {
    .st-tabs { width: 100%; }
    .st-tab { padding: 8px 12px; }
  }
</style>
