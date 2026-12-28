{{-- One clean, single message for server-side validation errors, for every form in the portal.
     Included by both layouts. Replaces per-field messages and long bulleted popups:
       - shows ONE toast: the first error message (+ "(+N more)" when there are several),
       - keeps the red outline on invalid fields but hides the per-field text (only on pages that
         came back with errors, so client-side validation elsewhere is unaffected),
       - focuses the first invalid field and clears a field's outline as soon as it is edited.
     Pages must not add their own error popups. --}}
@php
    $formErrorMessages = collect($errors->getBags())
        ->flatMap(fn ($bag) => $bag->all())
        ->map(fn ($message) => trim((string) $message))
        ->filter()
        ->unique()
        ->values();
@endphp
{{-- Login page only: dark, centred pill toast. Other pages keep their existing toast. --}}
<style>
  html .swal2-popup.swal2-toast.pd-toast-login {
    width: auto !important;
    min-width: 0 !important;
    max-width: min(360px, calc(100vw - 32px)) !important;
    margin-top: 0 !important;
    padding: 6px 14px 6px 8px !important;
    align-items: center !important;
    background: #111827 !important;
    border: 0 !important;
    border-radius: 999px !important;
    box-shadow: 0 10px 30px rgba(0, 0, 0, .25) !important;
    overflow: hidden !important;
    cursor: pointer !important;
  }
  html .swal2-popup.swal2-toast.pd-toast-login .swal2-icon {
    width: 20px !important; height: 20px !important; min-width: 20px !important;
    margin: 0 8px 0 0 !important;
  }
  html .swal2-popup.swal2-toast.pd-toast-login .swal2-icon .swal2-icon-content { font-size: 12px !important; }
  html .swal2-popup.swal2-toast.pd-toast-login .swal2-icon.swal2-error [class^=swal2-x-mark-line] { height: 2px; top: 8px; width: 10px; }
  html .swal2-popup.swal2-toast.pd-toast-login .swal2-icon.swal2-error [class^=swal2-x-mark-line][class$=left]  { left: 4px; }
  html .swal2-popup.swal2-toast.pd-toast-login .swal2-icon.swal2-error [class^=swal2-x-mark-line][class$=right] { right: 4px; }
  html .swal2-popup.swal2-toast.pd-toast-login .swal2-title,
  html .swal2-popup.swal2-toast.pd-toast-login .swal2-html-container {
    margin: 0 !important;
    padding: 0 !important;
    font-size: 12.5px !important;
    line-height: 1.4 !important;
    font-weight: 500 !important;
    color: #f9fafb !important;
    text-align: left !important;
  }
  html .swal2-popup.swal2-toast.pd-toast-login .swal2-timer-progress-bar {
    height: 2px !important;
    background: rgba(255, 255, 255, .35) !important;
  }
</style>
@if($formErrorMessages->isNotEmpty())
<style>
  html.pd-has-form-errors .invalid-feedback { display: none !important; }
</style>
<script>
(function () {
  var messages = @json($formErrorMessages);
  if (!messages.length) return;
  document.documentElement.classList.add('pd-has-form-errors');

  var text = messages[0] + (messages.length > 1 ? ' (+' + (messages.length - 1) + ' more)' : '');
  var isLogin = /\/login\/?$/.test(location.pathname);

  function showMessage() {
    if (window.Swal) {
      Swal.fire({
        icon: 'error',
        title: text,
        toast: true,
        position: isLogin ? 'top' : 'top-end',
        target: 'body',
        showConfirmButton: false,
        timer: 6000,
        timerProgressBar: true,
        customClass: { popup: 'pd-toast pd-toast-single' + (isLogin ? ' pd-toast-login' : '') },
        didOpen: function (toast) { toast.addEventListener('click', function () { Swal.close(); }); }
      });
      return;
    }
    // Fallback when SweetAlert is not on the page.
    var box = document.createElement('div');
    box.setAttribute('role', 'alert');
    box.textContent = text;
    box.style.cssText = 'position:fixed;top:16px;right:16px;z-index:2000;max-width:380px;padding:12px 16px;' +
      'border-radius:10px;background:#fff;color:#b42318;border:1px solid #f1c0bb;box-shadow:0 8px 24px rgba(15,23,42,.14);font-size:14px;';
    document.body.appendChild(box);
    setTimeout(function () { box.remove(); }, 6000);
  }

  function focusFirstInvalid() {
    var field = document.querySelector('.is-invalid');
    if (!field) return;
    var modal = field.closest('.modal');
    var focus = function () {
      field.scrollIntoView({ block: 'center', behavior: 'smooth' });
      try { field.focus({ preventScroll: true }); } catch (e) {}
    };
    if (modal && !modal.classList.contains('show')) {
      // Modal is (re)opening: focus once it has finished opening.
      modal.addEventListener('shown.bs.modal', focus, { once: true });
    } else {
      focus();
    }
  }

  function clearOnEdit() {
    document.querySelectorAll('.is-invalid').forEach(function (field) {
      var clear = function () { field.classList.remove('is-invalid'); };
      field.addEventListener('input', clear, { once: true });
      field.addEventListener('change', clear, { once: true });
    });
  }

  function start() {
    showMessage();
    focusFirstInvalid();
    clearOnEdit();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
</script>
@endif
