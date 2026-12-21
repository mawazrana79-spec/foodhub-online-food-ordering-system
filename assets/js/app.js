/* FoodHub - client side script (vanilla JS, no jQuery) */
const FH = {
  csrf: document.querySelector('meta[name="csrf"]')?.content || '',

  toast(msg) {
    const t = document.getElementById('toast');
    if (!t) return;
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(FH._t);
    FH._t = setTimeout(() => t.classList.remove('show'), 2600);
  },

  async post(url, data) {
    const body = new FormData();
    Object.entries(data).forEach(([k, v]) => body.append(k, v));
    body.append('csrf', FH.csrf);
    const res = await fetch((window.FH_BASE || '') + '/' + url, { method: 'POST', body });
    return res.json();
  },

  /* Cart actions: add / inc / dec / remove (AJAX) */
  async cart(action, id, replace = false) {
    let r = await FH.post('api/cart.php', { action, id, replace: replace ? 1 : 0 });
    if (r.confirm && confirm(r.message)) {
      r = await FH.post('api/cart.php', { action, id, replace: 1 });
    }
    if (!r.ok) { if (r.message) FH.toast(r.message); return; }
    document.getElementById('cart-count') && (document.getElementById('cart-count').textContent = r.count);
    FH.toast(r.message || 'Cart updated');
    if (document.body.dataset.reload === 'cart') location.reload();
    FH.renderMiniCart(r);
  },

  renderMiniCart(r) {
    const box = document.getElementById('mini-cart');
    if (!box || !r.cart) return;
    if (!r.cart.items.length) { box.innerHTML = '<div class="empty" style="padding:30px 0"><div class="ic" style="font-size:54px">🛒</div><p class="muted">Your cart is empty</p></div>'; return; }
    let html = '';
    r.cart.items.forEach(i => {
      html += `<div class="cart-line"><div style="flex:1"><b style="font-size:14px">${i.name}</b><div class="muted small">Rs. ${i.price} × ${i.qty}</div></div>
      <div class="qty"><button onclick="FH.cart('dec',${i.id})">−</button><span>${i.qty}</span><button onclick="FH.cart('inc',${i.id})">+</button></div></div>`;
    });
    html += `<div class="sum-row total"><span>Subtotal</span><span>Rs. ${Number(r.cart.subtotal).toLocaleString()}</span></div>
             <a class="btn btn-primary btn-block mt-2" href="${window.FH_BASE}/cart.php">Go to cart →</a>`;
    box.innerHTML = html;
  },

  /* Live order tracking: polls the order status every 10 seconds */
  track(orderId, current) {
    setInterval(async () => {
      try {
        const res = await fetch(`${window.FH_BASE}/api/order_status.php?id=${orderId}`);
        const d = await res.json();
        if (d.ok && d.status !== current) { location.reload(); }
      } catch (e) {}
    }, 10000);
  },

  openModal(id) { document.getElementById(id).classList.add('show'); },
  closeModal(id) { document.getElementById(id).classList.remove('show'); },
};

/* Close dropdown when clicking outside */
document.addEventListener('click', e => {
  document.querySelectorAll('.user-menu.open').forEach(m => { if (!m.contains(e.target)) m.classList.remove('open'); });
  if (e.target.classList.contains('modal')) e.target.classList.remove('show');
});

/* Confirm dangerous actions */
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', e => { if (!confirm(el.dataset.confirm)) e.preventDefault(); });
});

/* Simple client-side form validation for elements with data-validate */
document.querySelectorAll('form[data-validate]').forEach(f => {
  f.addEventListener('submit', e => {
    let ok = true;
    f.querySelectorAll('.error-text.js').forEach(x => x.remove());
    f.querySelectorAll('[required]').forEach(inp => {
      let msg = '';
      if (!inp.value.trim()) msg = 'This field is required';
      else if (inp.type === 'email' && !/^\S+@\S+\.\S+$/.test(inp.value)) msg = 'Enter a valid email';
      else if (inp.dataset.min && inp.value.length < +inp.dataset.min) msg = `Minimum ${inp.dataset.min} characters`;
      else if (inp.dataset.match && inp.value !== f.querySelector(inp.dataset.match).value) msg = 'Passwords do not match';
      else if (inp.dataset.phone && !/^03\d{2}-?\d{7}$/.test(inp.value)) msg = 'Format: 03XX-XXXXXXX';
      if (msg) { ok = false; inp.insertAdjacentHTML('afterend', `<div class="error-text js">${msg}</div>`); }
    });
    if (!ok) e.preventDefault();
  });
});
