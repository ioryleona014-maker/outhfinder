/**
 * Card UI: format number MM/YY, client-side Luhn hint (server validates).
 */
(function () {
  'use strict';

  function digitsOnly(value) {
    return (value || '').replace(/\D/g, '');
  }

  function luhnCheck(num) {
    var sum = 0;
    var alt = false;
    for (var i = num.length - 1; i >= 0; i--) {
      var n = parseInt(num.charAt(i), 10);
      if (alt) {
        n *= 2;
        if (n > 9) n -= 9;
      }
      sum += n;
      alt = !alt;
    }
    return sum % 10 === 0;
  }

  var numberInput = document.getElementById('card_number');
  if (numberInput) {
    numberInput.addEventListener('input', function () {
      var d = digitsOnly(numberInput.value).slice(0, 16);
      var grouped = d.replace(/(\d{4})(?=\d)/g, '$1 ').trim();
      numberInput.value = grouped;
      numberInput.setCustomValidity(
        d.length === 16 && !luhnCheck(d) ? 'Invalid card number' : ''
      );
    });
  }

  var expiry = document.getElementById('card_expiry');
  if (expiry) {
    expiry.addEventListener('input', function () {
      var d = digitsOnly(expiry.value).slice(0, 4);
      if (d.length >= 3) {
        expiry.value = d.slice(0, 2) + '/' + d.slice(2);
      } else {
        expiry.value = d;
      }
    });
  }

  var cvv = document.getElementById('card_cvv');
  if (cvv) {
    cvv.addEventListener('input', function () {
      cvv.value = digitsOnly(cvv.value).slice(0, 4);
    });
  }
})();