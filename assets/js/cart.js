/* Cart page: show items, change quantity, remove, live total (no page reload). */
(function () {
  'use strict';
  const { money, el, cartRequest, setBadge } = window.Leafora;

  const list = document.getElementById('cart-list');
  const summary = document.getElementById('cart-summary');
  const status = document.getElementById('cart-status');
  const totalEl = document.getElementById('cart-total');
  const checkout = document.getElementById('checkout-btn');

  function render(cart) {
    setBadge(cart.count);
    if (!cart.items.length) {
      list.replaceChildren(el('div', { class: 'empty' },
        el('p', { text: 'Your cart is empty.' }),
        el('a', { class: 'cat-btn', href: 'menu.php', text: 'Browse the menu' })));
      summary.hidden = true;
      return;
    }
    summary.hidden = false;
    totalEl.textContent = money(cart.total);

    const hasUnavailable = cart.items.some(i => !i.available);
    checkout.classList.toggle('disabled', cart.total <= 0);
    checkout.setAttribute('aria-disabled', String(cart.total <= 0));
    status.textContent = hasUnavailable ? 'Some drinks are now unavailable. Please remove them before checkout.' : '';

    const head = el('div', { class: 'cart-head', 'aria-hidden': 'true' },
      el('span', { text: 'Item' }), el('span', { text: 'Qty' }), el('span', { text: 'Price' }), el('span'));

    list.replaceChildren(head, ...cart.items.map(i => el('article', { class: 'line' + (i.available ? '' : ' is-off') },
      el('div', { class: 'line-info' },
        el('h3', { text: i.name }),
        el('p', { class: 'muted', text: `${i.size} \u00b7 ${i.sugar} sugar \u00b7 ${i.ice}` }),
        i.available ? null : el('p', { class: 'error', text: 'Unavailable' })),
      el('div', { class: 'stepper' },
        el('button', { type: 'button', 'aria-label': 'Decrease quantity of ' + i.name, text: '\u2212', onclick: () => change(i.key, i.qty - 1) }),
        el('output', { text: String(i.qty) }),
        el('button', { type: 'button', 'aria-label': 'Increase quantity of ' + i.name, text: '+', onclick: () => change(i.key, i.qty + 1) })),
      el('div', { class: 'line-price' }, el('strong', { text: money(i.subtotal) })),
      el('button', { type: 'button', class: 'link-danger', text: 'Remove', onclick: () => remove(i.key, i.name) }))));
  }

  async function change(key, qty) {
    if (qty < 1 || qty > 20) return;
    handle(await cartRequest({ action: 'update', key, qty }));
  }
  async function remove(key, name) {
    if (!confirm('Remove ' + name + ' from your cart?')) return;
    handle(await cartRequest({ action: 'remove', key }));
  }
  function handle(out) {
    if (out.cart) render(out.cart);
    if (!out.ok) status.textContent = out.message;
  }

  checkout.addEventListener('click', e => { if (checkout.classList.contains('disabled')) e.preventDefault(); });

  fetch('api/cart.php', { credentials: 'same-origin' })
    .then(r => r.json()).then(d => render(d.cart))
    .catch(() => { status.textContent = 'Could not load your cart. Please refresh.'; });
})();