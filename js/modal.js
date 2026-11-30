/* ==========================================================================
   modal.js - reusable accessible modal (details + confirmation).
   Save as: barber-shop-booking/js/modal.js
   Public API: Modal.open(opts), Modal.close(), Modal.details(title, fields, href), Modal.confirm(opts)
   Content is always inserted with textContent (never innerHTML), so it is XSS-safe.
   ========================================================================== */
(function (global) {
  'use strict';

  var active = null;
  var counter = 0;

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) { node.className = className; }
    if (text !== undefined && text !== null) { node.textContent = text; }
    return node;
  }

  function focusable(root) {
    return Array.prototype.slice.call(
      root.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])')
    );
  }

  /**
   * opts: { title: string, body: Node, actions: [{label, className, href, onClick}], role: 'dialog'|'alertdialog' }
   */
  function open(opts) {
    close(true);
    counter += 1;
    var titleId = 'modal-title-' + counter;
    var previous = document.activeElement;

    var overlay = el('div', 'modal-overlay');
    var dialog = el('div', 'modal');
    dialog.setAttribute('role', opts.role || 'dialog');
    dialog.setAttribute('aria-modal', 'true');
    dialog.setAttribute('aria-labelledby', titleId);

    var head = el('div', 'modal-head');
    var h2 = el('h2', '', opts.title || '');
    h2.id = titleId;
    var closeBtn = el('button', 'modal-close', '\u00d7');
    closeBtn.type = 'button';
    closeBtn.setAttribute('aria-label', 'Close dialog');
    head.appendChild(h2);
    head.appendChild(closeBtn);

    var body = el('div', 'modal-body');
    if (opts.body) { body.appendChild(opts.body); }

    var foot = el('div', 'modal-foot');
    (opts.actions || []).forEach(function (a) {
      var node;
      if (a.href) {
        node = el('a', a.className || 'btn btn-outline-dark', a.label);
        node.href = a.href;
      } else {
        node = el('button', a.className || 'btn btn-outline-dark', a.label);
        node.type = 'button';
        node.addEventListener('click', function () {
          if (a.onClick) { a.onClick(); }
          if (a.closes !== false) { close(); }
        });
      }
      foot.appendChild(node);
    });

    dialog.appendChild(head);
    dialog.appendChild(body);
    dialog.appendChild(foot);
    overlay.appendChild(dialog);
    document.body.appendChild(overlay);
    document.body.classList.add('modal-open');

    function onKey(e) {
      if (e.key === 'Escape') { e.preventDefault(); close(); return; }
      if (e.key !== 'Tab') { return; }
      var items = focusable(dialog);
      if (!items.length) { return; }
      var first = items[0];
      var last = items[items.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }

    closeBtn.addEventListener('click', function () { close(); });
    overlay.addEventListener('mousedown', function (e) { if (e.target === overlay) { close(); } });
    document.addEventListener('keydown', onKey);

    active = { overlay: overlay, previous: previous, onKey: onKey };
    window.requestAnimationFrame(function () { overlay.classList.add('is-visible'); });

    var firstAction = foot.querySelector('button, a');
    (firstAction || closeBtn).focus();
    return { close: close };
  }

  function close(immediate) {
    if (!active) { return; }
    var current = active;
    active = null;
    document.removeEventListener('keydown', current.onKey);
    document.body.classList.remove('modal-open');
    function finish() {
      if (current.overlay.parentNode) { current.overlay.parentNode.removeChild(current.overlay); }
      if (!immediate && current.previous && current.previous.focus) { current.previous.focus(); }
    }
    if (immediate) { finish(); return; }
    current.overlay.classList.remove('is-visible');
    window.setTimeout(finish, 180);
  }

  /** fields: [[label, value], ...] */
  function details(title, fields, href) {
    var dl = el('dl', 'modal-list');
    fields.forEach(function (pair) {
      var row = el('div');
      row.appendChild(el('dt', '', pair[0]));
      row.appendChild(el('dd', '', pair[1]));
      dl.appendChild(row);
    });
    var actions = [];
    if (href) { actions.push({ label: 'Open full page', href: href, className: 'btn btn-outline-dark' }); }
    actions.push({ label: 'Close', className: 'btn btn-gold' });
    return open({ title: title, body: dl, actions: actions });
  }

  /** opts: { title, message, confirmLabel, cancelLabel, danger, onConfirm } */
  function confirm(opts) {
    var p = el('p', '', opts.message || 'Are you sure?');
    return open({
      title: opts.title || 'Please confirm',
      role: 'alertdialog',
      body: p,
      actions: [
        { label: opts.cancelLabel || 'Keep it', className: 'btn btn-outline-dark' },
        { label: opts.confirmLabel || 'Yes, continue', className: 'btn ' + (opts.danger === false ? 'btn-gold' : 'btn-danger'),
          onClick: opts.onConfirm }
      ]
    });
  }

  global.Modal = { open: open, close: close, details: details, confirm: confirm };
})(window);
