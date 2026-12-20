/* Shared helpers for the catalogue and cart pages (Nur Najla Maisarah). */
(function () {
  'use strict';

  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  function money(n) { return 'RM ' + Number(n).toFixed(2); }

  /* Build DOM nodes with textContent only (never innerHTML) so user/DB text cannot inject HTML = XSS defence. */
  function el(tag, attrs, ...kids) {
    const node = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs || {})) {
      if (k === 'class') node.className = v;
      else if (k === 'text') node.textContent = v;
      else if (k.startsWith('on')) node.addEventListener(k.slice(2), v);
      else node.setAttribute(k, v);
    }
    kids.flat().forEach(c => c != null && node.append(c));
    return node;
  }

  async function cartRequest(payload) {
    const res = await fetch('api/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
      body: JSON.stringify(payload),
      credentials: 'same-origin'
    });
    return res.json().catch(() => ({ ok: false, message: 'Unexpected server response.' }));
  }

  function setBadge(count) {
    const b = (document.getElementById('cartBadge') || document.getElementById('cart-count'));
    if (b) b.textContent = count;
  }

  let toastTimer;
  function toast(msg) {
    const t = document.getElementById('toast');
    if (!t) return;
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 2500);
  }

  window.Leafora = { money, el, cartRequest, setBadge, toast };
})();
