<footer class="footer d-flex flex-column align-items-center justify-content-center text-center gap-2 px-4 py-3 border-top small">
  @if(filled($portal->footer_text))
    <p class="text-secondary mb-0">{{ $portal->footer_text }}</p>
  @else
    <p class="text-secondary mb-0">Copyright © 2026 <a href="https://solochoicez.com/pk/" target="_blank">SoloChoicez</a>.</p>
  @endif
  <nav aria-label="Legal" class="d-flex flex-wrap justify-content-center gap-3 small">
    <a href="{{ route('legal.privacy') }}">Privacy</a>
    <a href="{{ route('legal.terms') }}">Terms</a>
    <a href="{{ route('legal.refund') }}">Refunds</a>
    <a href="{{ route('legal.cookies') }}">Cookies</a>
    <a href="{{ route('legal.data-deletion') }}">Delete my data</a>
  </nav>
</footer>
