{{-- Cookie consent banner. The choice is kept in this browser only (localStorage); window.pdCookieConsent
     is 'all' or 'essential' so any future analytics/marketing script can be gated on it. --}}
<div id="pdCookieBanner" class="pd-cookie" role="dialog" aria-modal="false" aria-labelledby="pdCookieTitle" hidden>
  <div class="pd-cookie__head">
    <svg class="pd-cookie__icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a4.5 4.5 0 0 0 5.3 5.3 3.5 3.5 0 0 0 4.5 4.5z"/><circle cx="8.5" cy="12" r=".6" fill="currentColor"/><circle cx="12" cy="16" r=".6" fill="currentColor"/><circle cx="14.5" cy="11" r=".6" fill="currentColor"/></svg>
    <strong id="pdCookieTitle">We use cookies</strong>
  </div>
  <p class="pd-cookie__text">
    Essential cookies keep you signed in and secure. Optional ones allow third-party content like maps.
    <a href="{{ route('legal.cookies') }}">Cookie Policy</a> &middot; <a href="{{ route('legal.privacy') }}">Privacy Policy</a>
  </p>
  <div class="pd-cookie__actions">
    <button type="button" class="pd-cookie__btn" data-consent="essential">Essential only</button>
    <button type="button" class="pd-cookie__btn pd-cookie__btn--primary" data-consent="all">Accept all</button>
  </div>
</div>

<style>
  .pd-cookie {
    position: fixed; left: 16px; bottom: 16px; z-index: 2000; width: 340px; max-width: calc(100% - 32px);
    padding: 14px 16px; background: #ffffff; color: #1f2430; border: 1px solid #e3e7ee; border-radius: 14px;
    box-shadow: 0 10px 30px rgba(15, 20, 35, .16); font-size: 12.5px; line-height: 1.5;
    animation: pdCookieIn .25s ease-out;
  }
  .pd-cookie[hidden] { display: none; }
  .pd-cookie__head { display: flex; align-items: center; gap: 8px; font-size: 14px; }
  .pd-cookie__icon { color: #1d4ed8; flex: none; }
  .pd-cookie__text { margin: 6px 0 12px; color: #4b5262; }
  .pd-cookie__text a { color: #1d4ed8; text-decoration: none; white-space: nowrap; }
  .pd-cookie__text a:hover { text-decoration: underline; }
  .pd-cookie__actions { display: flex; gap: 8px; }
  .pd-cookie__btn {
    flex: 1; padding: 8px 10px; font: inherit; font-size: 13px; font-weight: 600; color: #1f2430; background: #ffffff;
    border: 1px solid #cdd2db; border-radius: 8px; cursor: pointer; transition: background .15s;
  }
  .pd-cookie__btn:hover { background: #f1f3f7; }
  .pd-cookie__btn--primary { color: #ffffff; background: #1d4ed8; border-color: #1d4ed8; }
  .pd-cookie__btn--primary:hover { background: #1e40af; }
  .pd-cookie__btn:focus-visible, .pd-cookie__text a:focus-visible { outline: 3px solid #f59e0b; outline-offset: 2px; }
  @keyframes pdCookieIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
  @media (prefers-color-scheme: dark) {
    .pd-cookie { background: #181b21; color: #eceef2; border-color: #2d323d; }
    .pd-cookie__text { color: #aab0bd; }
    .pd-cookie__text a, .pd-cookie__icon { color: #8fb0ff; }
    .pd-cookie__btn { color: #eceef2; background: #181b21; border-color: #3a404d; }
    .pd-cookie__btn:hover { background: #222630; }
    .pd-cookie__btn--primary { color: #fff; background: #3b6cf0; border-color: #3b6cf0; }
  }
  @media (prefers-reduced-motion: reduce) { .pd-cookie { animation: none; } }
</style>

<script>
  (function () {
    var KEY = 'pd_cookie_consent';
    var banner = document.getElementById('pdCookieBanner');
    var saved = null;
    try { saved = localStorage.getItem(KEY); } catch (e) {}
    window.pdCookieConsent = saved;
    if (!banner || saved) return;
    banner.hidden = false;
    banner.addEventListener('click', function (event) {
      var button = event.target.closest('[data-consent]');
      if (!button) return;
      var choice = button.getAttribute('data-consent');
      try { localStorage.setItem(KEY, choice); } catch (e) {}
      window.pdCookieConsent = choice;
      banner.hidden = true;
      document.dispatchEvent(new CustomEvent('pd:cookie-consent', { detail: choice }));
    });
  })();
</script>
