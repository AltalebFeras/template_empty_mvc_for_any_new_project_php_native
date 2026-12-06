(function () {
  if (window.__cfTurnstileLazyLoaded) return;

  function loadTurnstileScript() {
    if (window.__cfTurnstileLazyLoaded) return;
    window.__cfTurnstileLazyLoaded = true;
    var script = document.createElement('script');
    script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
    script.async = true;
    script.defer = true;
    document.head.appendChild(script);
  }

  document.querySelectorAll('form').forEach(function (form) {
    if (form.querySelector('.cf-turnstile')) {
      ['focusin', 'input', 'change', 'click'].forEach(function (evt) {
        form.addEventListener(evt, loadTurnstileScript, { once: true, passive: true });
      });
    }
  });
})();
