<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();
$pageTitle  = 'New Sale';
$activePage = 'checkout.php';
include 'includes/layout.php';
?>
  <div class="topbar">
    <div><div class="topbar-title">New Sale</div><div class="topbar-sub">Select products to add to cart</div></div>
    <div class="topbar-right">
      <div class="search-box">
        <span></span>
        <input type="text" id="search" placeholder="Search products or scan barcode..." oninput="filterProducts()">
      </div>
    </div>
  </div>

  <div class="pos-layout">
    <!-- Products Panel -->
    <div class="pos-products">
      <div class="cat-tabs" id="cat-tabs" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px"></div>
      <div id="product-grid" class="product-grid">
        <div style="color:var(--text3);padding:32px;text-align:center">Loading products…</div>
      </div>
    </div>

    <!-- Cart Panel -->
    <div class="pos-cart">
      <div class="cart-header">
        <div class="flex items-center justify-between">
          <h3>🛒 Cart <span id="cart-count" style="font-size:12px;color:var(--text3);font-weight:400"></span></h3>
          <button class="btn btn-ghost btn-sm" onclick="clearCart()">Clear</button>
        </div>
      </div>

      <div class="cart-items" id="cart-items">
        <div class="empty-cart">
          <div class="icon">🛒</div>
          <div>Cart is empty</div>
          <div style="font-size:11px;margin-top:4px">Click products to add them</div>
        </div>
      </div>

      <div class="cart-footer">
        <div class="cart-totals">
          <div class="cart-row"><span>Subtotal</span><span class="mono" id="subtotal">KSh 0.00</span></div>
          <div class="cart-row">
            <span>Discount (KSh)</span>
            <input type="number" id="discount" value="0" min="0"
              style="width:80px;padding:4px 8px;background:var(--bg3);border:1px solid var(--border2);color:var(--text);border-radius:6px;font-size:13px;text-align:right"
              oninput="updateTotals()">
          </div>
          <div class="cart-row total"><span>TOTAL</span><span class="mono" id="total">KSh 0.00</span></div>
        </div>

        <div style="margin-bottom:12px">
          <div class="form-label" style="margin-bottom:8px">Payment Method</div>
          <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px">
            <div class="pay-btn active" id="pay-cash"  onclick="setPayment('cash',  this)" style="padding:10px;border-radius:8px;font-size:12px;font-weight:600;border:1px solid var(--border2);background:var(--success-bg);border-color:var(--success);color:var(--success);cursor:pointer;text-align:center">💵 Cash</div>
            <div class="pay-btn"        id="pay-mpesa" onclick="setPayment('mpesa', this)" style="padding:10px;border-radius:8px;font-size:12px;font-weight:600;border:1px solid var(--border2);background:var(--bg3);color:var(--text2);cursor:pointer;text-align:center">📱 M-Pesa</div>
            <div class="pay-btn"        id="pay-card"  onclick="setPayment('card',  this)" style="padding:10px;border-radius:8px;font-size:12px;font-weight:600;border:1px solid var(--border2);background:var(--bg3);color:var(--text2);cursor:pointer;text-align:center">💳 Card</div>
          </div>
        </div>

        <div id="cash-section">
          <div class="form-group" style="margin-bottom:10px">
            <label class="form-label">Amount Received (KSh)</label>
            <input class="form-input" type="number" id="received" placeholder="0" oninput="calcChange()">
          </div>
          <div class="cart-row" style="margin-bottom:12px">
            <span style="color:var(--success);font-weight:600">Change</span>
            <span class="mono" id="change-amount" style="color:var(--success)">KSh 0.00</span>
          </div>
        </div>

        <div id="alert-box" style="margin-bottom:8px"></div>

        <button class="btn btn-success w-full btn-lg" onclick="processSale()" id="checkout-btn">
          ✓ Complete Sale
        </button>
      </div>
    </div>
  </div>

<!-- Receipt Modal -->
<div class="modal-overlay" id="receipt-modal">
  <div class="modal" style="max-width:380px">
    <div id="receipt-content"></div>
    <div class="flex gap-2" style="margin-top:16px">
      <button class="btn btn-ghost w-full" onclick="printReceipt()">🖨 Print</button>
      <button class="btn btn-primary w-full" onclick="newSale()">+ New Sale</button>
    </div>
  </div>
</div>

<style>
.cat-tab { padding:6px 14px;border-radius:20px;font-size:12px;font-weight:600;border:1px solid var(--border2);color:var(--text2);cursor:pointer;background:var(--bg3);transition:all .15s; }
.cat-tab.active { background:var(--primary);border-color:var(--primary);color:#fff; }
.pay-btn-active { background:var(--success-bg) !important;border-color:var(--success) !important;color:var(--success) !important; }
</style>

<script>
let products    = [];
let cart        = {};
let activeCat   = 'All';
let payMethod   = 'cash';
let lastSale    = null;

// ── Load products from DB ────────────────────────────────
async function loadProducts() {
  try {
    const res  = await fetch('api/products.php?action=get_for_sale');
    const text = await res.text();
    let data;
    try { data = JSON.parse(text); }
    catch(e) {
      document.getElementById('product-grid').innerHTML =
        '<div style="color:var(--danger);padding:20px;font-size:12px">' + text.substring(0,300) + '</div>';
      return;
    }

    if (!data.success) {
      document.getElementById('product-grid').innerHTML =
        '<div style="color:var(--danger);padding:20px">Error: ' + data.message + '</div>';
      return;
    }

    products = data.products;

    // Build category tabs
    const cats = ['All', ...new Set(products.map(p => p.category).filter(Boolean))];
    document.getElementById('cat-tabs').innerHTML = cats.map(c =>
      `<div class="cat-tab${c==='All'?' active':''}" onclick="setCategory('${c}',this)">${c}</div>`
    ).join('');

    filterProducts();
  } catch(e) {
    document.getElementById('product-grid').innerHTML =
      '<div style="color:var(--danger);padding:20px">Network error: ' + e.message + '</div>';
  }
}

function setCategory(cat, el) {
  activeCat = cat;
  document.querySelectorAll('.cat-tab').forEach(t => t.classList.remove('active'));
  el.classList.add('active');
  filterProducts();
}

function filterProducts() {
  const q        = document.getElementById('search').value.toLowerCase();
  const filtered = products.filter(p =>
    (activeCat === 'All' || p.category === activeCat) &&
    p.name.toLowerCase().includes(q)
  );

  if (!filtered.length) {
    document.getElementById('product-grid').innerHTML =
      '<div style="color:var(--text3);padding:32px;text-align:center">No products found</div>';
    return;
  }

  // Emoji map by category
  const emojis = { Beverages:'🥤', Grocery:'🛒', Bakery:'🍞', Dairy:'🥛', General:'🧴', Stationery:'✏️' };

  document.getElementById('product-grid').innerHTML = filtered.map(p => {
    const qty   = cart[p.id] || 0;
    const emoji = emojis[p.category] || '📦';
    const inCart = qty > 0 ? `<div style="position:absolute;top:8px;right:8px;background:var(--primary);color:#fff;border-radius:50%;width:20px;height:20px;font-size:11px;font-weight:700;display:flex;align-items:center;justify-content:center">${qty}</div>` : '';
    return `<div class="product-tile" onclick="addToCart(${p.id})" style="position:relative">
      ${inCart}
      <div class="p-emoji">${emoji}</div>
      <div class="p-name">${p.name}</div>
      <div class="p-price">KSh ${parseFloat(p.price).toLocaleString()}</div>
      <div class="p-stock">${p.stock_quantity} in stock</div>
    </div>`;
  }).join('');
}

// ── Cart ─────────────────────────────────────────────────
function addToCart(id) {
  const p = products.find(x => x.id == id);
  if (!p) return;
  const currentQty = cart[id] || 0;
  if (currentQty >= p.stock_quantity) {
    showAlert('Max stock reached for ' + p.name, 'warning'); return;
  }
  cart[id] = currentQty + 1;
  renderCart();
  filterProducts();
}

function changeQty(id, delta) {
  cart[id] = (cart[id] || 0) + delta;
  if (cart[id] <= 0) delete cart[id];
  renderCart();
  filterProducts();
}

function clearCart() {
  cart = {};
  renderCart();
  filterProducts();
}

function renderCart() {
  const keys = Object.keys(cart);
  document.getElementById('cart-count').textContent = keys.length ? `(${keys.length} items)` : '';

  if (!keys.length) {
    document.getElementById('cart-items').innerHTML = `
      <div class="empty-cart">
        <div class="icon">🛒</div><div>Cart is empty</div>
        <div style="font-size:11px;margin-top:4px">Click products to add them</div>
      </div>`;
    document.getElementById('subtotal').textContent = 'KSh 0.00';
    document.getElementById('total').textContent    = 'KSh 0.00';
    return;
  }

  let sub = 0;
  document.getElementById('cart-items').innerHTML = keys.map(id => {
    const p  = products.find(x => x.id == id);
    const st = parseFloat(p.price) * cart[id];
    sub += st;
    return `<div class="cart-item">
      <div class="cart-item-name">${p.name}</div>
      <div class="flex items-center gap-2">
        <button class="qty-btn" onclick="changeQty(${id},-1)">−</button>
        <span class="qty-val">${cart[id]}</span>
        <button class="qty-btn" onclick="changeQty(${id},1)">+</button>
      </div>
      <div class="cart-item-price">KSh ${st.toFixed(2)}</div>
    </div>`;
  }).join('');

  updateTotals(sub);
}

function updateTotals(sub = null) {
  if (sub === null) {
    sub = Object.keys(cart).reduce((a, id) => {
      const p = products.find(x => x.id == id);
      return a + (p ? parseFloat(p.price) * cart[id] : 0);
    }, 0);
  }
  const disc  = parseFloat(document.getElementById('discount').value) || 0;
  const total = Math.max(0, sub - disc);
  document.getElementById('subtotal').textContent = 'KSh ' + sub.toFixed(2);
  document.getElementById('total').textContent    = 'KSh ' + total.toFixed(2);
  calcChange();
}

function calcChange() {
  const disc  = parseFloat(document.getElementById('discount').value) || 0;
  const sub   = Object.keys(cart).reduce((a, id) => {
    const p = products.find(x => x.id == id);
    return a + (p ? parseFloat(p.price) * cart[id] : 0);
  }, 0);
  const total  = Math.max(0, sub - disc);
  const recv   = parseFloat(document.getElementById('received').value) || 0;
  const change = Math.max(0, recv - total);
  document.getElementById('change-amount').textContent = 'KSh ' + change.toFixed(2);
}

// ── Payment method ───────────────────────────────────────
function setPayment(method, el) {
  payMethod = method;
  document.querySelectorAll('.pay-btn').forEach(b => {
    b.style.background   = 'var(--bg3)';
    b.style.borderColor  = 'var(--border2)';
    b.style.color        = 'var(--text2)';
  });
  el.style.background  = 'var(--success-bg)';
  el.style.borderColor = 'var(--success)';
  el.style.color       = 'var(--success)';
  document.getElementById('cash-section').style.display = method === 'cash' ? 'block' : 'none';
}

// ── Process sale ─────────────────────────────────────────
async function processSale() {
  const keys = Object.keys(cart);
  if (!keys.length) { showAlert('Cart is empty!', 'danger'); return; }

  const disc  = parseFloat(document.getElementById('discount').value) || 0;
  const sub   = keys.reduce((a, id) => {
    const p = products.find(x => x.id == id);
    return a + parseFloat(p.price) * cart[id];
  }, 0);
  const total       = Math.max(0, sub - disc);
  const amount_paid = payMethod === 'cash'
    ? (parseFloat(document.getElementById('received').value) || total)
    : total;

  if (payMethod === 'cash' && amount_paid < total) {
    showAlert('Amount received is less than total!', 'danger'); return;
  }

  const btn = document.getElementById('checkout-btn');
  btn.disabled = true; btn.textContent = 'Processing…';

  const items = keys.map(id => ({
    product_id: parseInt(id),
    quantity:   cart[id]
  }));

  try {
    const res  = await fetch('api/sales.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action:'process', items, discount:disc, amount_paid, payment_method:payMethod })
    });
    const data = await res.json();

    btn.disabled = false; btn.textContent = '✓ Complete Sale';

    if (data.success) {
      lastSale = { id:data.sale_id, total:data.total, change:data.change, disc, amount_paid, method:payMethod, items: [...keys.map(id=>({...products.find(x=>x.id==id), qty:cart[id]}))] };
      showReceipt();
    } else {
      showAlert('Error: ' + data.message, 'danger');
    }
  } catch(e) {
    btn.disabled = false; btn.textContent = '✓ Complete Sale';
    showAlert('Network error: ' + e.message, 'danger');
  }
}

// ── Receipt ──────────────────────────────────────────────
function showReceipt() {
  const s      = lastSale;
  const now    = new Date();
  const method = s.method === 'mpesa' ? 'M-Pesa' : s.method.charAt(0).toUpperCase() + s.method.slice(1);

  const lines = s.items.map(p =>
    `<div style="display:flex;justify-content:space-between;color:var(--text2);margin-bottom:4px;font-size:12px">
      <span>${p.name} x${p.qty}</span>
      <span>KSh ${(parseFloat(p.price)*p.qty).toFixed(2)}</span>
    </div>`
  ).join('');

  document.getElementById('receipt-content').innerHTML = `
    <div style="background:var(--bg3);border-radius:8px;padding:16px;font-family:'DM Mono',monospace">
      <div style="text-align:center;margin-bottom:12px;padding-bottom:10px;border-bottom:1px dashed var(--border)">
        <div style="font-size:16px;font-weight:700;color:var(--text)">🛒 ShopPOS</div>
        <div style="font-size:11px;color:var(--text3)">Receipt #${s.id}</div>
        <div style="font-size:11px;color:var(--text3)">${now.toLocaleString('en-KE')}</div>
        <div style="font-size:11px;color:var(--text3)">Served by: <?= htmlspecialchars(currentUser()['name']) ?></div>
      </div>
      ${lines}
      <div style="margin-top:8px;font-size:12px">
        ${s.disc > 0 ? `<div style="display:flex;justify-content:space-between;color:var(--warning)"><span>Discount</span><span>-KSh ${s.disc.toFixed(2)}</span></div>` : ''}
        <div style="display:flex;justify-content:space-between;font-weight:700;color:var(--text);border-top:1px dashed var(--border);padding-top:8px;margin-top:4px;font-size:14px">
          <span>TOTAL</span><span>KSh ${parseFloat(s.total).toFixed(2)}</span>
        </div>
        <div style="display:flex;justify-content:space-between;color:var(--text2)">
          <span>Payment (${method})</span><span>KSh ${parseFloat(s.amount_paid).toFixed(2)}</span>
        </div>
        ${s.change > 0 ? `<div style="display:flex;justify-content:space-between;color:var(--success)"><span>Change</span><span>KSh ${parseFloat(s.change).toFixed(2)}</span></div>` : ''}
      </div>
      <div style="text-align:center;font-size:11px;color:var(--text3);margin-top:12px;border-top:1px dashed var(--border);padding-top:8px">
        Thank you for shopping with us!
      </div>
    </div>`;
  document.getElementById('receipt-modal').classList.add('open');
}

function printReceipt() { window.print(); }

function newSale() {
  cart = {};
  document.getElementById('discount').value  = '0';
  document.getElementById('received').value  = '';
  document.getElementById('receipt-modal').classList.remove('open');
  renderCart();
  loadProducts();
}

// ── Alert ────────────────────────────────────────────────
function showAlert(msg, type) {
  const box = document.getElementById('alert-box');
  box.innerHTML = `<div class="alert alert-${type}" style="margin-bottom:0;font-size:12px">${msg}</div>`;
  setTimeout(() => box.innerHTML = '', 4000);
}

// ── Init ─────────────────────────────────────────────────
loadProducts();
</script>
<?php include 'includes/footer.php'; ?>
