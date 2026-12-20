/* Menu page: category tabs, live search, customise panel, add to cart. */
(function () {
  'use strict';
  const { money, el, cartRequest, setBadge, toast } = window.Leafora;

  const grid = document.getElementById('menu-grid');
  const tabs = document.getElementById('category-tabs');
  const search = document.getElementById('search');
  const status = document.getElementById('menu-status');
  const dlg = document.getElementById('customise');

  let category = parseInt(new URLSearchParams(location.search).get('category'), 10) || 0;
  let categoriesBuilt = false;
  let timer;

  /* ---------- load + render the menu (no page reload) ---------- */
  async function load() {
    status.textContent = 'Loading menu...';
    const params = new URLSearchParams();
    if (category) params.set('category', category);
    if (search.value.trim()) params.set('q', search.value.trim());
    try {
      const res = await fetch('api/beverages.php?' + params, { credentials: 'same-origin' });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Could not load the menu.');
      if (!categoriesBuilt) buildTabs(data.categories);
      renderGrid(data.beverages);
      status.textContent = data.beverages.length ? '' : 'No beverages found. Try another name or series.';
    } catch (err) {
      grid.replaceChildren();
      status.textContent = err.message;
    }
  }

  function buildTabs(categories) {
    categoriesBuilt = true;
    const all = [{ id: 0, name: 'All' }, ...categories];
    tabs.replaceChildren(...all.map(c => el('button', {
      type: 'button', class: 'tab', role: 'tab', 'data-id': c.id,
      'aria-selected': String(c.id === category), text: c.name,
      onclick: () => { category = c.id; markTab(); load(); }
    })));
  }
  function markTab() {
    tabs.querySelectorAll('.tab').forEach(t =>
      t.setAttribute('aria-selected', String(parseInt(t.dataset.id, 10) === category)));
  }

  function renderGrid(list) {
    grid.replaceChildren(...list.map(b => {
      const btn = b.available
        ? el('button', { type: 'button', class: 'cat-btn', text: 'Customise', onclick: () => openPanel(b.id) })
        : el('button', { type: 'button', class: 'cat-btn', disabled: '', text: 'Unavailable' });
      return el('article', { class: 'card' + (b.available ? '' : ' is-off') },
        el('div', { class: 'card-img' },
          el('img', { src: b.image, alt: b.name, loading: 'lazy' }),
          b.available ? null : el('span', { class: 'pill', text: 'Unavailable' })),
        el('div', { class: 'card-body' },
          el('h3', { text: b.name }),
          el('p', { class: 'muted', text: b.description || '' }),
          el('div', { class: 'card-foot' }, el('strong', { text: money(b.price) }), btn)));
    }));
  }

  search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(load, 300); });

  /* ---------- customise panel ---------- */
  const state = { drink: null, size: null, sugar: '50%', ice: 'Normal ice', qty: 1 };

  async function openPanel(id) {
    try {
      const res = await fetch('api/beverage.php?id=' + encodeURIComponent(id), { credentials: 'same-origin' });
      const d = await res.json();
      if (!res.ok) throw new Error(d.error);
      if (!d.available) return toast('Sorry, this drink is unavailable.');
      state.drink = d; state.size = d.sizes[0]; state.sugar = '50%'; state.ice = 'Normal ice'; state.qty = 1;

      document.getElementById('c-img').src = d.image;
      document.getElementById('c-name').textContent = d.name;
      document.getElementById('c-series').textContent = d.category;
      document.getElementById('c-desc').textContent = d.description || '';
      document.getElementById('c-error').textContent = '';

      choiceGroup('c-sizes', d.sizes, s => s.id, s => s.name + (s.extra ? ' + ' + money(s.extra) : ' ' + money(d.price)),
                  s => s.id === state.size.id, s => { state.size = s; refresh(); });
      choiceGroup('c-sugar', d.sugar, v => v, v => v, v => v === state.sugar, v => { state.sugar = v; refresh(); });
      choiceGroup('c-ice', d.ice, v => v, v => v, v => v === state.ice, v => { state.ice = v; refresh(); });
      refresh();
      dlg.showModal();
    } catch (err) { toast(err.message || 'Could not open this drink.'); }
  }

  function choiceGroup(id, items, getKey, getLabel, isOn, onPick) {
    const box = document.getElementById(id);
    box.replaceChildren(...items.map(it => el('button', {
      type: 'button', class: 'choice', 'aria-pressed': String(isOn(it)), text: getLabel(it),
      onclick: () => { onPick(it); box.querySelectorAll('.choice').forEach((b, i) =>
        b.setAttribute('aria-pressed', String(getKey(items[i]) === getKey(it)))); }
    })));
  }

  function refresh() {
    document.getElementById('c-qty').textContent = state.qty;
    document.getElementById('c-total').textContent =
      money((state.drink.price + state.size.extra) * state.qty);   // display only; server recalculates
  }

  document.getElementById('c-minus').addEventListener('click', () => { if (state.qty > 1) { state.qty--; refresh(); } });
  document.getElementById('c-plus').addEventListener('click', () => { if (state.qty < 20) { state.qty++; refresh(); } });

  document.getElementById('c-add').addEventListener('click', async () => {
    const out = await cartRequest({
      action: 'add', beverage_id: state.drink.id, size_id: state.size.id,
      sugar: state.sugar, ice: state.ice, qty: state.qty
    });
    if (out.ok) {
      setBadge(out.cart.count);
      dlg.close();
      toast(state.drink.name + ' added to your cart.');
    } else {
      document.getElementById('c-error').textContent = out.message;
    }
  });

  load();
})();