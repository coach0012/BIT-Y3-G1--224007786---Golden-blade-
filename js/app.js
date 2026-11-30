/* ==========================================================================
   app.js - site behaviour (no inline handlers anywhere; addEventListener only).
   Save as: barber-shop-booking/js/app.js
   ========================================================================== */
(function () {
  'use strict';

  document.documentElement.classList.add('js');

  document.addEventListener('DOMContentLoaded', function () {

    /* ---- hamburger menu ---- */
    var toggle = document.querySelector('.nav-toggle');
    var nav = document.getElementById('site-nav');
    if (toggle && nav) {
      toggle.addEventListener('click', function () {
        var open = nav.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && nav.classList.contains('is-open')) {
          nav.classList.remove('is-open');
          toggle.setAttribute('aria-expanded', 'false');
          toggle.focus();
        }
      });
    }

    /* ---- flash messages: dismiss button + auto-hide for success/info ---- */
    function dismiss(flash) {
      flash.classList.add('is-leaving');
      window.setTimeout(function () { if (flash.parentNode) { flash.parentNode.removeChild(flash); } }, 300);
    }
    Array.prototype.forEach.call(document.querySelectorAll('.flash-area .flash'), function (flash) {
      var btn = flash.querySelector('.flash-close');
      if (btn) { btn.addEventListener('click', function () { dismiss(flash); }); }
      if (flash.classList.contains('flash-success') || flash.classList.contains('flash-info')) {
        window.setTimeout(function () { dismiss(flash); }, 7000);
      }
    });


    /* ---- live search: Fetch + JSON API (api/search-appointments.php) ---- */
    Array.prototype.forEach.call(document.querySelectorAll('input[data-live-search]'), function (input) {
      var list = document.createElement('ul');
      list.className = 'live-results';
      list.setAttribute('role', 'listbox');
      list.hidden = true;
      input.parentNode.appendChild(list);
      var timer = null;
      var controller = null;

      function clear(message) {
        list.textContent = '';
        if (message) {
          var li = document.createElement('li');
          li.className = 'live-empty';
          li.textContent = message;
          list.appendChild(li);
        }
        list.hidden = !message;
      }

      function render(data) {
        list.textContent = '';
        if (!data.results.length) { clear('No matches.'); return; }
        data.results.forEach(function (r) {
          var li = document.createElement('li');
          var a = document.createElement('a');
          a.href = (input.getAttribute('data-base') || '') + r.url;
          a.setAttribute('role', 'option');
          var title = document.createElement('strong');
          title.textContent = r.client + ' \u2013 ' + r.service;
          var meta = document.createElement('span');
          meta.textContent = r.when + ' \u00b7 ' + r.barber + ' \u00b7 ' + r.status;
          a.appendChild(title);
          a.appendChild(meta);
          li.appendChild(a);
          list.appendChild(li);
        });
        if (data.total > data.results.length) {
          var more = document.createElement('li');
          more.className = 'live-empty';
          more.textContent = data.total + ' matches - press Enter to see all.';
          list.appendChild(more);
        }
        list.hidden = false;
      }

      input.addEventListener('input', function () {
        window.clearTimeout(timer);
        var q = input.value.trim();
        if (q.length < 2) { clear(''); return; }
        timer = window.setTimeout(function () {
          if (controller) { controller.abort(); }
          controller = new AbortController();
          fetch(input.getAttribute('data-endpoint') + '?q=' + encodeURIComponent(q), {
            headers: { 'Accept': 'application/json' }, credentials: 'same-origin', signal: controller.signal
          })
            .then(function (res) { return res.json(); })
            .then(function (data) { if (data && data.ok) { render(data); } else { clear('Search failed. Please try again.'); } })
            .catch(function (err) { if (err.name !== 'AbortError') { clear('Search failed. Please try again.'); } });
        }, 250);
      });
      input.addEventListener('keydown', function (e) { if (e.key === 'Escape') { clear(''); } });
      document.addEventListener('click', function (e) { if (!input.parentNode.contains(e.target)) { clear(''); } });
    });

    /* ---- booking page: changing a dropdown re-submits the GET form ---- */
    Array.prototype.forEach.call(document.querySelectorAll('form[data-autosubmit]'), function (form) {
      form.addEventListener('change', function (e) {
        if (e.target && e.target.name) { form.submit(); }
      });
    });
  });

  /* ---- details modal (buttons carry data-title, data-fields JSON, data-href) ---- */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest ? e.target.closest('[data-modal-details]') : null;
    if (!btn || !window.Modal) { return; }
    var fields = [];
    try { fields = JSON.parse(btn.getAttribute('data-fields') || '[]'); } catch (err) { fields = []; }
    window.Modal.details(btn.getAttribute('data-title') || 'Details', fields, btn.getAttribute('data-href'));
  });

  /* ---- delete / cancel confirmation (the modal names the record) ---- */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches || !form.matches('form[data-confirm]') || !window.Modal) { return; }
    e.preventDefault();
    window.Modal.confirm({
      title: form.getAttribute('data-confirm-title') || 'Please confirm',
      message: form.getAttribute('data-confirm-message') || 'Are you sure?',
      confirmLabel: 'Yes, delete',
      onConfirm: function () { form.submit(); }
    });
  });

  document.addEventListener('click', function (e) {
    var btn = e.target.closest ? e.target.closest('button[data-confirm-message]') : null;
    if (!btn || !btn.form || !window.Modal) { return; }
    e.preventDefault();
    var form = btn.form;
    window.Modal.confirm({
      title: btn.getAttribute('data-confirm-title') || 'Please confirm',
      message: btn.getAttribute('data-confirm-message'),
      confirmLabel: 'Yes, continue',
      onConfirm: function () {
        var hidden = document.createElement('input');   // form.submit() does not send the clicked button
        hidden.type = 'hidden';
        hidden.name = btn.name;
        hidden.value = btn.value;
        form.appendChild(hidden);
        form.submit();
      }
    });
  });
})();
