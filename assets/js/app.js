(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fmt = (c) => (c / 100).toLocaleString('en-US', { style: 'currency', currency: 'USD' });
  const PLACEHOLDER = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='400' height='300'><rect width='100%' height='100%' fill='%23ecebe6'/></svg>";

  const state = { products: [], cart: loadCart(), taxRate: window.SHOP.taxRate };

  function loadCart() { try { return JSON.parse(localStorage.getItem('cart') || '[]'); } catch { return []; } }
  function saveCart() { try { localStorage.setItem('cart', JSON.stringify(state.cart)); } catch {} }
  const byId = (id) => state.products.find((p) => p.id === id);

  // catalog functions
  function params() {
    const p = new URLSearchParams();
    const q = $('#q').value.trim(), cat = $('input[name="category"]:checked', $('#categoryList'))?.value || '', min = $('#min').value, max = $('#max').value;
    if (q) p.set('q', q); if (cat) p.set('category', cat);
    if (min) p.set('min', min); if (max) p.set('max', max);
    if ($('#inStock').checked) p.set('inStock', '1');
    p.set('sort', $('#sort').value);
    return p;
  }

  let loadSeq = 0;
  async function loadProducts(silent) {
    const seq = ++loadSeq;
    try {
      const r = await fetch('api/products.php?' + params());
      const d = await r.json();
      if (!r.ok) throw new Error(d.error);
      if (seq !== loadSeq) return;
      state.products = d.products;
      state.taxRate = d.taxRate;
      fillCategories(d.categories);
      renderGrid();
      reconcileCart();
      renderCart();
      $('#status').textContent = d.products.length ? '' : 'No products match your filters.';
    } catch (e) {
      if (!silent) $('#status').textContent = e.message || 'Could not load products.';
    }
  }

  function fillCategories(cats) {
    const list = $('#categoryList');
    const cur = $('input[name="category"]:checked', list)?.value || '';
    const sig = JSON.stringify(cats);
    if (list.dataset.sig !== sig) {
      list.innerHTML = [
        `<label><input type="radio" name="category" value=""> All Categories</label>`,
        ...cats.map((category) => `<label><input type="radio" name="category" value="${esc(category)}"> ${esc(category)}</label>`),
      ].join('');
      list.dataset.sig = sig;
    }
    const selected = [...list.querySelectorAll('input[name="category"]')].find((input) => input.value === cur);
    (selected || $('input[name="category"][value=""]', list)).checked = true;
  }

  function stockLabel(s) {
    if (s <= 0) return '<span class="stock out">Out of stock</span>';
    if (s <= 5) return `<span class="stock low">Only ${s} left</span>`;
    return `<span class="stock ok">${s} in stock</span>`;
  }

  function renderGrid() {
    $('#grid').innerHTML = state.products.map((p) => `
      <article class="card">
        <img src="${esc(p.image || PLACEHOLDER)}" alt="${esc(p.name)}" loading="lazy" onerror="this.src='${PLACEHOLDER}'">
        <div class="body">
          <span class="cat">${esc(p.category)}</span>
          <h3>${esc(p.name)}</h3>
          <p>${esc(p.description)}</p>
          <div class="price">${fmt(p.price)}</div>
          ${stockLabel(p.stock)}
          <button class="btn" data-add="${p.id}" ${p.stock <= 0 ? 'disabled' : ''}>${p.stock <= 0 ? 'Sold out' : 'Add to cart'}</button>
        </div>
      </article>`).join('');
  }

  // cart functions
  function reconcileCart() {
    // Drop vanished products and clamp quantities to live stock. Only when the
    // full unfiltered catalog is known; filtered views must not purge the cart.
    if (params().toString() !== 'sort=' + $('#sort').value) return;
    state.cart = state.cart.filter((l) => byId(l.id) && byId(l.id).stock > 0)
      .map((l) => ({ id: l.id, qty: Math.min(l.qty, byId(l.id).stock) }));
    saveCart();
  }

  function totals() {
    const subtotal = state.cart.reduce((s, l) => s + (byId(l.id)?.price || 0) * l.qty, 0);
    const tax = Math.round(subtotal * state.taxRate);
    return { subtotal, tax, total: subtotal + tax };
  }

  function summaryHTML() {
    const t = totals();
    return `<div><span>Subtotal</span><span>${fmt(t.subtotal)}</span></div>
      <div><span>Tax (${+(state.taxRate * 100).toFixed(2)}%)</span><span>${fmt(t.tax)}</span></div>
      <div class="tot"><span>Total</span><span>${fmt(t.total)}</span></div>`;
  }

  function renderCart() {
    const n = state.cart.reduce((s, l) => s + l.qty, 0);
    $('#cartCount').textContent = n;
    const lines = state.cart.filter((l) => byId(l.id));
    $('#cartBody').innerHTML = lines.length ? lines.map((l) => {
      const p = byId(l.id);
      return `<div class="line">
        <img src="${esc(p.image || PLACEHOLDER)}" alt="" onerror="this.src='${PLACEHOLDER}'">
        <div><div class="nm">${esc(p.name)}</div><div class="muted">${fmt(p.price)}</div>
          <div class="qty"><button data-dec="${p.id}" aria-label="Decrease">−</button><input class="qty-input" type="number" inputmode="numeric" min="1" max="${p.stock}" value="${l.qty}" data-qty="${p.id}" aria-label="Quantity"><button data-inc="${p.id}" aria-label="Increase" ${l.qty >= p.stock ? 'disabled' : ''}>+</button><button class="rm" data-rm="${p.id}">Remove</button></div></div>
        <b>${fmt(p.price * l.qty)}</b></div>`;
    }).join('') : '<p class="muted">Your cart is empty.</p>';
    $('#cartFoot').innerHTML = lines.length
      ? `<div class="summary">${summaryHTML()}</div><button class="btn" id="goCheckout" style="width:100%;margin-top:10px">Checkout</button>` : '';
  }

  function setQty(id, qty) {
    const p = byId(id); if (!p) return;
    const line = state.cart.find((l) => l.id === id);
    qty = Math.min(qty, p.stock);
    if (qty <= 0) state.cart = state.cart.filter((l) => l.id !== id);
    else if (line) line.qty = qty; else state.cart.push({ id, qty });
    saveCart(); renderCart();
  }

  function toast(msg) {
    const t = document.createElement('div'); t.className = 'toast'; t.textContent = msg;
    document.body.appendChild(t); setTimeout(() => t.remove(), 1800);
  }

  function openDrawer(open) {
    $('#drawer').classList.toggle('open', open);
    $('#drawer').setAttribute('aria-hidden', String(!open));
    $('#overlay').classList.toggle('hidden', !open);
  }

  // checkout functions 
  function openCheckout() {
    $('#checkoutSummary').innerHTML = summaryHTML();
    $('#formError').textContent = '';
    $('#checkoutView').classList.remove('hidden');
    $('#doneView').classList.add('hidden');
    $('#modal').classList.remove('hidden');
    openDrawer(false);
  }

  async function submitOrder(e) {
    e.preventDefault();
    const f = new FormData(e.target), btn = $('#placeBtn');
    btn.disabled = true; btn.textContent = 'Placing order…'; $('#formError').textContent = '';
    try {
      const r = await fetch('api/checkout.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          customer: { name: f.get('name'), email: f.get('email'), phone: f.get('phone'), address: f.get('address') },
          notes: f.get('notes'), website: f.get('website'),
          items: state.cart.map((l) => ({ id: l.id, qty: l.qty })),
        }),
      });
      const d = await r.json();
      if (!r.ok) throw new Error(d.error || 'Order failed');
      state.cart = []; saveCart(); renderCart(); e.target.reset();
      $('#doneNum').textContent = d.orderNumber;
      $('#checkoutView').classList.add('hidden'); $('#doneView').classList.remove('hidden');
      loadProducts(true);
    } catch (err) {
      $('#formError').textContent = err.message;
      loadProducts(true);
    } finally { btn.disabled = false; btn.textContent = 'Place order'; }
  }

  // events 
  document.addEventListener('click', (e) => {
    const t = e.target.closest('button'); if (!t) return;
    if (t.dataset.add) { const l = state.cart.find((x) => x.id === t.dataset.add); setQty(t.dataset.add, (l?.qty || 0) + 1); toast('Added to cart'); }
    else if (t.dataset.inc) setQty(t.dataset.inc, (state.cart.find((x) => x.id === t.dataset.inc)?.qty || 0) + 1);
    else if (t.dataset.dec) setQty(t.dataset.dec, (state.cart.find((x) => x.id === t.dataset.dec)?.qty || 0) - 1);
    else if (t.dataset.rm) setQty(t.dataset.rm, 0);
    else if (t.id === 'goCheckout') openCheckout();
  });

  document.addEventListener('change', (e) => {
  const input = e.target.closest('input[data-qty]');
  if (!input) return;
  const id = input.dataset.qty;
  let v = parseInt(input.value, 10);
  if (isNaN(v)) v = state.cart.find((x) => x.id === id)?.qty || 1;
  setQty(id, Math.max(1, v));
  });

  $('#cartBtn').onclick = () => openDrawer(true);
  $('#closeCart').onclick = $('#overlay').onclick = () => openDrawer(false);
  $('#cancelCheckout').onclick = () => $('#modal').classList.add('hidden');
  $('#doneBtn').onclick = () => $('#modal').classList.add('hidden');
  $('#checkoutForm').addEventListener('submit', submitOrder);
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { openDrawer(false); $('#modal').classList.add('hidden'); } });

  let timer;
  const debounced = () => { clearTimeout(timer); timer = setTimeout(() => loadProducts(), 250); };
  ['q', 'min', 'max'].forEach((id) => $('#' + id).addEventListener('input', debounced));
  $('#categoryList').addEventListener('change', () => loadProducts());
  ['sort', 'inStock'].forEach((id) => $('#' + id).addEventListener('change', () => loadProducts()));

  loadProducts();
  setInterval(() => { if (!document.hidden) loadProducts(true); }, 15000); // live stock refresh
})();
