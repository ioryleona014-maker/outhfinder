/**
 * skat.dk UI: cookie banner + placeholder modals (no tracking).
 */
(function () {
  'use strict';

  var KEY = 'borger_portal_cookie';

  function hideCookie() {
    var el = document.getElementById('cookie-banner');
    if (el) {
      el.hidden = true;
    }
  }

  function acceptCookie(value) {
    try {
      localStorage.setItem(KEY, value);
    } catch (e) {
      /* ignore */
    }
    hideCookie();
  }

  function initCookie() {
    var el = document.getElementById('cookie-banner');
    if (!el) return;
    try {
      if (localStorage.getItem(KEY)) {
        el.hidden = true;
        return;
      }
    } catch (e) {
      /* show banner */
    }
    el.hidden = false;

    var accept = document.getElementById('cookie-accept');
    var necessary = document.getElementById('cookie-necessary');
    var close = document.getElementById('cookie-close');
    var toggle = document.getElementById('cookie-toggle');
    var details = document.getElementById('cookie-details');

    if (accept) accept.addEventListener('click', function () { acceptCookie('all'); });
    if (necessary) necessary.addEventListener('click', function () { acceptCookie('necessary'); });
    if (close) close.addEventListener('click', function () { acceptCookie('necessary'); });
    if (toggle && details) {
      toggle.addEventListener('click', function () {
        var open = details.hidden;
        details.hidden = !open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.textContent = open ? 'Skjul detaljer' : 'Vis detaljer';
      });
    }
  }

  document.addEventListener('DOMContentLoaded', initCookie);
})();