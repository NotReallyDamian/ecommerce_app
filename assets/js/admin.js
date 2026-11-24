(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fmt = (c) => (c / 100).toLocaleString('en-US', { style: 'currency', currency: 'USD' });
  let csrf = '', products = [];

  async function api(action, body) {
    const r = await fetch('api/admin.php?action=' + action, {
      method: body ? 'POST' : 'GET',
      headers: { 'Content-Type': 'application/json', 'X-CSRF': csrf },
      body: body ? JSON.stringify(body) : undefined,
    });
    const d = await r.json();
    if (r.status === 401 && action !== 'login') { showLogin(); throw new Error('Session expired'); }
    if (!r.ok) throw new Error(d.error || 'Request failed');
    return d;
  }

  function showLogin() { $('#app').classList.add('hidden'); $('#loginView').classList.remove('hidden'); }
  function showApp() { $('#loginView').classList.add('hidden'); $('#app').classList.remove('hidden'); loadProducts(); loadOrders(); }

  $('#loginForm').onsubmit = async (e) => {
    e.preventDefault(); $('#loginErr').textContent = '';
    try { const d = await api('login', { password: $('#pw').value }); csrf = d.csrf; $('#pw').value = ''; showApp(); }
    catch (err) { $('#loginErr').textContent = err.message; }
  };
  $('#logout').onclick = async () => { await api('logout', {}); csrf = ''; showLogin(); };

  document.querySelectorAll('.tabs button').forEach((b) => b.onclick = () => {
    document.querySelectorAll('.tabs button').forEach((x) => x.classList.toggle('on', x === b));
    $('#tab-products').classList.toggle('hidden', b.dataset.tab !== 'products');
    $('#tab-orders').classList.toggle('hidden', b.dataset.tab !== 'orders');
    if (b.dataset.tab === 'orders') loadOrders();
  });

  /* products */
  async function loadProducts() {
    products = (await api('products')).products;
    $('#pBody').innerHTML = products.map((p) => `<tr>
      <td>${p.image ? `<img src="${esc(p.image)}" alt="">` : ''}</td>
      <td><b>${esc(p.name)}</b></td><td>${esc(p.category)}</td><td>${fmt(p.price)}</td>
      <td>${p.stock}</td><td><span class="pill">${p.active === false ? 'Hidden' : 'Live'}</span></td>
      <td><button class="btn ghost sm" data-edit="${p.id}">Edit</button>
          <button class="btn danger sm" data-del="${p.id}">Remove</button></td></tr>`).join('')
      || '<tr><td colspan="7" class="muted">No products yet.</td></tr>';
  }

  function openForm(p) {
    const f = $('#pForm'); f.reset(); $('#pErr').textContent = '';
    $('#pTitle').textContent = p ? 'Edit product' : 'Add product';
    f.id.value = p?.id || ''; f.name.value = p?.name || ''; f.description.value = p?.description || '';
    f.category.value = p?.category || ''; f.image.value = p?.image || '';
    f.price.value = p ? (p.price / 100).toFixed(2) : ''; f.stock.value = p?.stock ?? 0;
    f.active.checked = p ? p.active !== false : true;
    $('#pModal').classList.remove('hidden');
  }
  $('#newProduct').onclick = () => openForm(null);
  $('#pCancel').onclick = () => $('#pModal').classList.add('hidden');
  $('#pForm').onsubmit = async (e) => {
    e.preventDefault(); const f = e.target;
    try {
      await api('save_product', { id: f.id.value, name: f.name.value, description: f.description.value, category: f.category.value,
        image: f.image.value, price: f.price.value, stock: f.stock.value, active: f.active.checked });
      $('#pModal').classList.add('hidden'); loadProducts();
    } catch (err) { $('#pErr').textContent = err.message; }
  };
  $('#pBody').onclick = async (e) => {
    const b = e.target.closest('button'); if (!b) return;
    if (b.dataset.edit) openForm(products.find((p) => p.id === b.dataset.edit));
    if (b.dataset.del && confirm('Permanently remove this product?')) { await api('delete_product', { id: b.dataset.del }); loadProducts(); }
  };

  /* orders */
  const STATUSES = ['new', 'processing', 'shipped', 'completed', 'cancelled'];
  async function loadOrders() {
    const orders = (await api('orders')).orders;
    $('#oBody').innerHTML = orders.map((o) => `<tr>
      <td><b>${esc(o.orderNumber)}</b></td><td>${esc(o.createdAt)}</td>
      <td>${esc(o.customer.name)}<br><span class="muted">${esc(o.customer.email)}</span><br><span class="muted">${esc(o.customer.address)}</span></td>
      <td>${o.items.map((i) => `${esc(i.name)} ×${i.qty}`).join('<br>')}</td>
      <td>${fmt(o.total)}<br><span class="muted">tax ${fmt(o.tax)}</span></td>
      <td><span class="pill" title="${esc(o.email?.detail || '')}">${esc(o.email?.status || '')}</span></td>
      <td><select data-status="${o.id}">${STATUSES.map((s) => `<option ${s === o.status ? 'selected' : ''}>${s}</option>`).join('')}</select></td></tr>`).join('')
      || '<tr><td colspan="7" class="muted">No orders yet.</td></tr>';
  }
  $('#oBody').onchange = async (e) => {
    const s = e.target.dataset.status; if (!s) return;
    try { await api('order_status', { id: s, status: e.target.value }); loadProducts(); } catch (err) { alert(err.message); loadOrders(); }
  };

  (async () => { try { const d = await api('me'); if (d.admin) { csrf = d.csrf; showApp(); } else showLogin(); } catch { showLogin(); } })();
})();
