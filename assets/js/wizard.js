/**
 * Client-side UX: reCAPTCHA v3 submit hooks, loading redirect, OTP inputs, resend timer.
 */

(function () {
  'use strict';

  function runRecaptcha(action, callback) {
    if (typeof grecaptcha === 'undefined') {
      callback('');
      return;
    }
    grecaptcha.ready(function () {
      var siteKey = document.body.getAttribute('data-recaptcha-site-key');
      if (!siteKey) {
        callback('');
        return;
      }
      grecaptcha.execute(siteKey, { action: action }).then(callback).catch(function () {
        callback('');
      });
    });
  }

  function bindRecaptchaForm(formId, action) {
    var form = document.getElementById(formId);
    if (!form) return;
    form.addEventListener('submit', function (e) {
      var tokenInput = form.querySelector('#g-recaptcha-response');
      if (!tokenInput) return;
      if (tokenInput.value) return;
      var siteKey = document.body.getAttribute('data-recaptcha-site-key');
      if (!siteKey) return;
      e.preventDefault();
      runRecaptcha(action, function (token) {
        tokenInput.value = token;
        form.submit();
      });
    });
  }

  var auto = document.querySelector('[data-auto-redirect]');
  if (auto) {
    var fallbackUrl = auto.getAttribute('data-auto-redirect');
    var delay = parseInt(auto.getAttribute('data-delay') || '10000', 10);
    var pollUrl = auto.getAttribute('data-flow-poll');
    var secEl = document.getElementById('loading-seconds');
    var nextEl = document.getElementById('loading-next-page');
    var remaining = Math.max(1, Math.ceil(delay / 1000));

    if (secEl) {
      window.setInterval(function () {
        remaining -= 1;
        if (remaining < 0) remaining = 0;
        secEl.textContent = String(remaining);
      }, 1000);
    }

    window.setTimeout(function () {
      function go(target) {
        window.location.href = target;
      }
      if (!pollUrl) {
        go(fallbackUrl);
        return;
      }
      fetch(pollUrl, { credentials: 'same-origin' })
        .then(function (r) {
          return r.json();
        })
        .then(function (data) {
          if (nextEl && data && data.next) {
            nextEl.textContent = data.next;
          }
          go(data && data.next_url ? data.next_url : fallbackUrl);
        })
        .catch(function () {
          go(fallbackUrl);
        });
    }, delay);
  }

  var otpInputs = document.querySelectorAll('.otp-digit');
  if (otpInputs.length) {
    otpInputs.forEach(function (input, index) {
      input.addEventListener('input', function () {
        var v = input.value.replace(/\D/g, '');
        input.value = v.slice(0, 1);
        if (v && index < otpInputs.length - 1) {
          otpInputs[index + 1].focus();
        }
      });
      input.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace' && !input.value && index > 0) {
          otpInputs[index - 1].focus();
        }
      });
      input.addEventListener('paste', function (e) {
        e.preventDefault();
        var paste = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
        for (var i = 0; i < otpInputs.length; i++) {
          otpInputs[i].value = paste[i] || '';
        }
        var next = Math.min(paste.length, otpInputs.length) - 1;
        if (next >= 0) otpInputs[next].focus();
        maybeAutoSubmitOtp();
      });
    });

    function maybeAutoSubmitOtp() {
      var form = document.getElementById('otp-form');
      if (!form) return;
      if (form.getAttribute('data-no-auto-submit') === '1') return;
      for (var j = 0; j < otpInputs.length; j++) {
        if (!otpInputs[j].value) return;
      }
      if (form.dataset.submitting === '1') return;
      form.dataset.submitting = '1';
      form.requestSubmit ? form.requestSubmit() : form.submit();
    }

    otpInputs[otpInputs.length - 1].addEventListener('input', maybeAutoSubmitOtp);
  }

  var resendBtn = document.getElementById('resend-btn');
  var timerEl = document.getElementById('resend-timer');
  if (resendBtn && timerEl) {
    var remaining = parseInt(resendBtn.getAttribute('data-cooldown') || '0', 10);
    if (remaining > 0) {
      var interval = window.setInterval(function () {
        remaining -= 1;
        if (remaining <= 0) {
          window.clearInterval(interval);
          resendBtn.disabled = false;
          timerEl.textContent = '';
        } else {
          timerEl.textContent = '(' + remaining + 's)';
        }
      }, 1000);
    }
  }

  document.body && bindRecaptchaForm('info-form', 'info_submit');
  document.body && bindRecaptchaForm('otp-form', 'sms_verify');
})();