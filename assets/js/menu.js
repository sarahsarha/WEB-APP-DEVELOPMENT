/* Menu page: category tabs, live search, customise panel, add to cart. */
(function () {
  'use strict';
  const { money, el, cartRequest, setBadge, toast } = window.Leafora;

  const grid = document.getElementById('menu-grid');
  const tabs = document.getElementById('category-tabs');
  const search = document.getElementById('search');
  const status = document.getElementById('menu-status');
  const dlg = document.getElementById('customise');

  const urlParams = new URLSearchParams(location.search);
  let category = parseInt(urlParams.get('category'), 10) || 0;
  // The Home page links look like menu.php?series=signature (also botanical, fruit, special).
  // We match that word against the series names the database gives us.
  let seriesWord = (urlParams.get('series') || '').toLowerCase().trim();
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
      if (!categoriesBuilt) {
        buildTabs(data.categories);
        if (seriesWord && !category) {
          const match = data.categories.find(c => c.name.toLowerCase().includes(seriesWord));
          seriesWord = '';
          if (match) { category = match.id; markTab(); return load(); }   // reload with the series filter
        }
      }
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
      document.getElementById('c-series').textContent = d.category + (d.description ? ' \u00b7 ' + d.description : '');
      document.getElementById('c-error').textContent = '';

      sizeGroup(d.sizes, d.price);
      choiceGroup('c-sugar', d.sugar, v => v, v => v, v => v === state.sugar, v => { state.sugar = v; refresh(); });
      choiceGroup('c-ice', d.ice, v => v, v => v, v => v === state.ice, v => { state.ice = v; refresh(); });
      refresh();
      dlg.showModal();
    } catch (err) { toast(err.message || 'Could not open this drink.'); }
  }

  // Cup size: two option boxes, e.g.  Regular / RM 9.90   and   Large / + RM 1.50 . RM 11.40
  function sizeGroup(sizes, base) {
    const box = document.getElementById('c-sizes');
    box.replaceChildren(...sizes.map(sz => {
      const price = base + sz.extra;
      const label = sz.extra ? '+ ' + money(sz.extra) + ' \u00b7 ' + money(price) : money(price);
      return el('button', {
        type: 'button', class: 'size-opt', 'aria-pressed': String(sz.id === state.size.id),
        onclick: () => {
          state.size = sz;
          box.querySelectorAll('.size-opt').forEach((b, i) => b.setAttribute('aria-pressed', String(sizes[i].id === sz.id)));
          refresh();
        }
      }, el('span', { class: 'so-name', text: sz.name }), el('span', { class: 'so-price', text: label }));
    }));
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