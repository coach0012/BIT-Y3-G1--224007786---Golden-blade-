/* ==========================================================================
   validation.js - live client-side validation (a convenience only).
   The server ALWAYS validates again (includes/validation.php) and the database
   enforces constraints. Save as: barber-shop-booking/js/validation.js
   Usage: <form data-validate novalidate> + inputs with required / minlength /
   maxlength / data-rule="..." / data-match="#other".
   ========================================================================== */
(function () {
  'use strict';

  var RULES = {
    'person-name': function (v) {
      if (v.length < 2 || v.length > 100) { return 'must be between 2 and 100 characters.'; }
      if (!/^\p{L}[\p{L} .'\-]*$/u.test(v)) { return 'may only contain letters, spaces, dots, apostrophes and hyphens.'; }
      return '';
    },
    'username': function (v) {
      if (v.length < 3 || v.length > 50) { return 'must be between 3 and 50 characters.'; }
      if (!/^[\p{L}\p{N}][\p{L}\p{N} ._'\-]*$/u.test(v)) { return 'may only contain letters, numbers, spaces, dots, underscores, apostrophes and hyphens.'; }
      return '';
    },
    'phone': function (v) {
      return /^\+?[0-9][0-9 \-]{5,17}[0-9]$/.test(v) ? '' : 'must be a valid phone number (digits, spaces or hyphens, e.g. +250 788 123 456).';
    },
    'email': function (v) {
      return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) ? '' : 'must be a valid email address.';
    },
    'password': function (v) {
      if (v.length < 8) { return 'must be at least 8 characters.'; }
      if (v.length > 72) { return 'must be at most 72 characters.'; }
      return (/[A-Za-z]/.test(v) && /[0-9]/.test(v)) ? '' : 'must contain at least one letter and one number.';
    },
    'price': function (v) {
      if (!/^\d{1,8}(\.\d{1,2})?$/.test(v)) { return 'must be a number with at most 2 decimals.'; }
      return parseFloat(v) > 0 ? '' : 'must be greater than zero.';
    },
    'duration': function (v) {
      if (!/^\d{1,3}$/.test(v)) { return 'must be a whole number of minutes.'; }
      var n = parseInt(v, 10);
      if (n < 5 || n > 240) { return 'must be between 5 and 240 minutes.'; }
      return n % 5 === 0 ? '' : 'must be a multiple of 5 minutes.';
    },
    'text': function () { return ''; }
  };

  function labelOf(field) {
    var label = field.id ? document.querySelector('label[for="' + field.id + '"]') : null;
    var text = label ? label.textContent.replace('*', '').trim() : (field.name || 'This field');
    return text.replace(/\s*\(.*\)\s*$/, '');
  }

  function errorSlot(field) {
    var form = field.form;
    var slot = form.querySelector('[data-error-for="' + field.name + '"]');
    if (!slot) {
      slot = document.createElement('span');
      slot.className = 'field-error';
      slot.setAttribute('data-error-for', field.name);
      field.parentNode.appendChild(slot);
    }
    return slot;
  }

  /** Returns an error message, or '' when the field is fine. */
  function check(field) {
    if (field.disabled || field.readOnly || field.type === 'hidden' || field.type === 'submit') { return ''; }
    var label = labelOf(field);

    if (field.type === 'radio') {
      var group = field.form.querySelectorAll('input[type="radio"][name="' + field.name + '"]');
      var any = Array.prototype.some.call(group, function (r) { return r.checked; });
      return (field.required && !any) ? 'Please choose a time slot.' : '';
    }

    var value = field.value.trim();
    if (value === '') {
      return field.required ? label + ' is required.' : '';
    }
    var min = parseInt(field.getAttribute('minlength'), 10);
    var max = parseInt(field.getAttribute('maxlength'), 10);
    var ruleName = field.getAttribute('data-rule');

    if (ruleName && RULES[ruleName]) {
      var msg = RULES[ruleName](value);
      if (msg) { return label + ' ' + msg; }
    }
    if (!isNaN(min) && value.length < min) { return label + ' must be at least ' + min + ' characters.'; }
    if (!isNaN(max) && value.length > max) { return label + ' must be at most ' + max + ' characters.'; }
    if (field.type === 'date') {
      if (field.min && value < field.min) { return label + ' cannot be before ' + field.min + '.'; }
      if (field.max && value > field.max) { return label + ' cannot be after ' + field.max + '.'; }
    }
    var matchSel = field.getAttribute('data-match');
    if (matchSel) {
      var other = field.form.querySelector(matchSel);
      if (other && other.value !== field.value) { return 'The two passwords do not match.'; }
    }
    return '';
  }

  function show(field, message) {
    var group = field.closest('.form-group') || field.closest('fieldset') || field.parentNode;
    var slot = errorSlot(field);
    slot.textContent = message;
    group.classList.toggle('has-error', message !== '');
    group.classList.toggle('is-valid', message === '' && field.value.trim() !== '');
    if (message) { field.setAttribute('aria-invalid', 'true'); } else { field.removeAttribute('aria-invalid'); }
  }

  function validateField(field) {
    var message = check(field);
    show(field, message);
    return message === '';
  }

  function fieldsOf(form) {
    return Array.prototype.slice.call(form.querySelectorAll('input, select, textarea'));
  }

  function init(form) {
    var touched = {};

    form.addEventListener('focusout', function (e) {
      var f = e.target;
      if (!f.name) { return; }
      touched[f.name] = true;
      validateField(f);
    });

    function live(e) {
      var f = e.target;
      if (!f.name) { return; }
      if (touched[f.name] || f.closest('.has-error')) { validateField(f); }
      var dependants = form.querySelectorAll('[data-match="#' + f.id + '"]');
      Array.prototype.forEach.call(dependants, function (d) { if (d.value !== '') { validateField(d); } });
    }
    form.addEventListener('input', live);
    form.addEventListener('change', live);

    form.addEventListener('submit', function (e) {
      var firstBad = null;
      fieldsOf(form).forEach(function (f) {
        if (!f.name || f.type === 'hidden' || f.type === 'submit' || f.type === 'button') { return; }
        if (!validateField(f) && !firstBad) { firstBad = f; }
      });
      if (firstBad) {
        e.preventDefault();
        firstBad.focus();
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    Array.prototype.forEach.call(document.querySelectorAll('form[data-validate]'), init);
  });
})();
