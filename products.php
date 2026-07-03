<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();
$pageTitle  = 'Products';
$activePage = 'products.php';

// Fetch categories for dropdown
$categories = $conn->query("SELECT * FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);
// Fetch units for dropdown
$units = $conn->query("SELECT * FROM units ORDER BY name")->fetch_all(MYSQLI_ASSOC);
include 'includes/layout.php';
?>
  <div class="topbar">
    <div><div class="topbar-title">Products</div><div class="topbar-sub">Manage your product catalog</div></div>
    <div class="topbar-right">
      <div class="search-box">
        <span>🔍</span>
        <input type="text" id="search" placeholder="Search products..." oninput="renderTable()">
      </div>
      <?php if(isAdmin()): ?>
      <button class="btn btn-primary" onclick="openModal()">+ Add Product</button>
      <?php endif; ?>
    </div>
  </div>

  <div class="content">
    <div id="alert-box"></div>

    <div class="card">
      <div class="section-header mb-4">
        <div class="section-title">All Products <span id="product-count" style="font-size:13px;color:var(--text3);font-weight:400"></span></div>
        <div class="flex gap-2">
          <select class="form-select" style="width:160px" id="cat-filter" onchange="renderTable()">
            <option value="">All Categories</option>
            <?php foreach($categories as $c): ?>
            <option value="<?= htmlspecialchars($c['name']) ?>"><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <select class="form-select" style="width:140px" id="stock-filter" onchange="renderTable()">
            <option value="">All Stock</option>
            <option value="low">Low Stock</option>
            <option value="out">Out of Stock</option>
          </select>
        </div>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>#</th><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
          </thead>
          <tbody id="product-tbody">
            <tr><td colspan="7" style="text-align:center;color:var(--text3);padding:32px">Loading products…</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="product-modal">
  <div class="modal" style="max-width:580px">
    <div class="modal-title" id="modal-title">Add New Product</div>
    <div class="grid-2">
      <div class="form-group" style="grid-column:1/-1">
        <label class="form-label">Product Name *</label>
        <input class="form-input" id="f-name" placeholder="e.g. Unga Dume">
        <div style="font-size:11px;color:var(--text3);margin-top:4px">Enter the base name only — unit will be appended automatically (e.g. "Unga Dume 2kg")</div>
      </div>
      <div class="form-group">
        <label class="form-label">Category *</label>
        <select class="form-select" id="f-cat">
          <?php foreach($categories as $c): ?>
          <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Selling Price (KSh) *</label>
        <input class="form-input" id="f-price" type="number" step="0.01" placeholder="0.00">
      </div>

      <!-- Unit section -->
      <div class="form-group">
        <label class="form-label">Unit of Measure</label>
        <select class="form-select" id="f-unit" onchange="updatePreview()">
          <option value="">— None —</option>
          <?php foreach($units as $u): ?>
          <option value="<?= $u['id'] ?>" data-name="<?= htmlspecialchars($u['name']) ?>"><?= htmlspecialchars($u['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Unit Quantity</label>
        <input class="form-input" id="f-unit-qty" type="number" step="0.001" min="0" placeholder="e.g. 2, 500, 1.5" oninput="updatePreview()">
        <div style="font-size:11px;color:var(--text3);margin-top:4px" id="unit-preview"></div>
      </div>

      <div class="form-group">
        <label class="form-label">Stock Quantity *</label>
        <input class="form-input" id="f-stock" type="number" placeholder="0">
      </div>
      <div class="form-group">
        <label class="form-label">Low Stock Alert At</label>
        <input class="form-input" id="f-alert" type="number" placeholder="5" value="5">
      </div>
      <div class="form-group" style="grid-column:1/-1">
        <label class="form-label">Barcode (optional)</label>
        <input class="form-input" id="f-barcode" placeholder="Scan or type barcode">
      </div>
    </div>
    <div class="flex gap-2" style="margin-top:8px">
      <button class="btn btn-ghost w-full" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary w-full" id="save-btn" onclick="saveProduct()">Save Product</button>
    </div>
  </div>
</div>

<!-- Delete Confirm Modal -->
<div class="modal-overlay" id="delete-modal">
  <div class="modal" style="max-width:400px;text-align:center">
    <div style="font-size:36px;margin-bottom:12px">🗑️</div>
    <div class="modal-title">Delete Product?</div>
    <p style="color:var(--text3);margin-bottom:24px;font-size:14px">This will permanently delete <strong id="delete-name" style="color:var(--text)"></strong>. This cannot be undone.</p>
    <div class="flex gap-2">
      <button class="btn btn-ghost w-full" onclick="closeDelete()">Cancel</button>
      <button class="btn btn-danger w-full" onclick="confirmDelete()">Delete</button>
    </div>
  </div>
</div>

<script>
let allProducts = [];
let editId      = null;
let deleteId    = null;

// ── Live preview of display name ─────────────────────────
function updatePreview() {
  const name    = document.getElementById('f-name').value.trim();
  const unitSel = document.getElementById('f-unit');
  const unitQty = document.getElementById('f-unit-qty').value;
  const unitName= unitSel.options[unitSel.selectedIndex]?.dataset?.name || '';
  const prev    = document.getElementById('unit-preview');

  if (unitName && unitQty && name) {
    const qty = parseFloat(unitQty);
    const qtyStr = Number.isInteger(qty) ? qty : qty;
    prev.innerHTML = `Preview: <strong style="color:var(--primary)">${name} ${qtyStr}${unitName}</strong>`;
  } else if (unitName && unitQty) {
    const qty = parseFloat(unitQty);
    prev.innerHTML = `Unit: <strong style="color:var(--primary)">${qty}${unitName}</strong>`;
  } else {
    prev.textContent = '';
  }
}

// ── Load products from database ──────────────────────────
async function loadProducts() {
  const cat   = document.getElementById('cat-filter').value;
  const stock = document.getElementById('stock-filter').value;
  const q     = document.getElementById('search').value;

  const params = new URLSearchParams({ action:'get_all', search:q, category:cat, stock_filter:stock });
  const res    = await fetch('api/products.php?' + params);
  const data   = await res.json();

  if (!data.success) { showAlert('Failed to load products: ' + data.message, 'danger'); return; }
  allProducts = data.products;
  renderTable();
}

function renderTable() {
  const cat   = document.getElementById('cat-filter').value;
  const stock = document.getElementById('stock-filter').value;
  const q     = document.getElementById('search').value.toLowerCase();

  const filtered = allProducts.filter(p => {
    const matchQ     = p.display_name.toLowerCase().includes(q) || p.name.toLowerCase().includes(q);
    const matchCat   = !cat || p.category_name === cat;
    const isLow      = parseInt(p.stock_quantity) <= parseInt(p.low_stock_alert) && parseInt(p.stock_quantity) > 0;
    const isOut      = parseInt(p.stock_quantity) === 0;
    const matchStock = !stock || (stock==='low' && isLow) || (stock==='out' && isOut);
    return matchQ && matchCat && matchStock;
  });

  document.getElementById('product-count').textContent = `(${filtered.length} items)`;

  if (!filtered.length) {
    document.getElementById('product-tbody').innerHTML =
      `<tr><td colspan="7" style="text-align:center;color:var(--text3);padding:32px">No products found</td></tr>`;
    return;
  }

  document.getElementById('product-tbody').innerHTML = filtered.map((p, i) => {
    const stock  = parseInt(p.stock_quantity);
    const alert  = parseInt(p.low_stock_alert);
    const status = stock === 0
      ? '<span class="badge badge-danger">Out of Stock</span>'
      : stock <= alert
        ? '<span class="badge badge-warning">Low Stock</span>'
        : '<span class="badge badge-success">In Stock</span>';
    const stockColor = stock <= alert ? 'var(--warning)' : 'var(--text)';

    // Display name = name + unit qty + unit (e.g. "Unga Dume 2kg")
    const displayName = p.display_name || p.name;
    const unitBadge = p.unit_name
      ? `<span class="badge badge-blue" style="margin-left:4px">${p.unit_qty ? (parseFloat(p.unit_qty) % 1 === 0 ? parseInt(p.unit_qty) : p.unit_qty) : ''}${p.unit_name}</span>`
      : '';

    <?php if(isAdmin()): ?>
    const actions = `<div class="flex gap-2">
      <button class="btn btn-ghost btn-sm" onclick="editProduct(${p.id})">Edit</button>
      <button class="btn btn-danger btn-sm" onclick="deleteProduct(${p.id},'${displayName.replace(/'/g,"\\'")}')">Delete</button>
    </div>`;
    <?php else: ?>
    const actions = '<span style="color:var(--text3);font-size:12px">View only</span>';
    <?php endif; ?>

    return `<tr>
      <td class="text-mono text-sm">${i+1}</td>
      <td>
        <div style="font-weight:600;color:var(--text)">${p.name}${unitBadge}</div>
        ${p.barcode ? `<div class="text-sm text-muted text-mono">${p.barcode}</div>` : ''}
      </td>
      <td><span class="badge badge-blue">${p.category_name || '—'}</span></td>
      <td class="text-mono">KSh ${parseFloat(p.price).toLocaleString()}</td>
      <td style="font-weight:700;color:${stockColor}">${stock}</td>
      <td>${status}</td>
      <td>${actions}</td>
    </tr>`;
  }).join('');
}

// ── Open modal for add ───────────────────────────────────
function openModal() {
  editId = null;
  document.getElementById('modal-title').textContent = 'Add New Product';
  document.getElementById('save-btn').textContent    = 'Save Product';
  document.getElementById('f-name').value      = '';
  document.getElementById('f-price').value     = '';
  document.getElementById('f-stock').value     = '';
  document.getElementById('f-barcode').value   = '';
  document.getElementById('f-alert').value     = '5';
  document.getElementById('f-unit').value      = '';
  document.getElementById('f-unit-qty').value  = '';
  document.getElementById('unit-preview').textContent = '';
  document.getElementById('product-modal').classList.add('open');
  document.getElementById('f-name').focus();
}

// ── Open modal for edit ──────────────────────────────────
function editProduct(id) {
  const p = allProducts.find(x => x.id == id);
  if (!p) return;
  editId = id;
  document.getElementById('modal-title').textContent = 'Edit Product';
  document.getElementById('save-btn').textContent    = 'Update Product';
  document.getElementById('f-name').value     = p.name;
  document.getElementById('f-cat').value      = p.category_id;
  document.getElementById('f-price').value    = p.price;
  document.getElementById('f-stock').value    = p.stock_quantity;
  document.getElementById('f-barcode').value  = p.barcode || '';
  document.getElementById('f-alert').value    = p.low_stock_alert;
  document.getElementById('f-unit').value     = p.unit_id || '';
  document.getElementById('f-unit-qty').value = p.unit_qty ? parseFloat(p.unit_qty) : '';
  updatePreview();
  document.getElementById('product-modal').classList.add('open');
}

function closeModal() { document.getElementById('product-modal').classList.remove('open'); }

// ── Save (add or update) ─────────────────────────────────
async function saveProduct() {
  const name  = document.getElementById('f-name').value.trim();
  const price = document.getElementById('f-price').value;
  const catId = document.getElementById('f-cat').value;

  if (!name)  { showAlert('Product name is required', 'danger'); return; }
  if (!price) { showAlert('Price is required', 'danger'); return; }
  if (!catId) { showAlert('Please select a category', 'danger'); return; }

  const btn = document.getElementById('save-btn');
  btn.disabled = true; btn.textContent = 'Saving…';

  const body = new FormData();
  body.append('action',          editId ? 'update' : 'add');
  if (editId) body.append('id', editId);
  body.append('name',            name);
  body.append('category_id',     catId);
  body.append('price',           price);
  body.append('stock_quantity',  document.getElementById('f-stock').value  || 0);
  body.append('barcode',         document.getElementById('f-barcode').value);
  body.append('low_stock_alert', document.getElementById('f-alert').value  || 5);
  body.append('unit_id',         document.getElementById('f-unit').value   || '');
  body.append('unit_qty',        document.getElementById('f-unit-qty').value || '');

  const res  = await fetch('api/products.php', { method:'POST', body });
  const data = await res.json();

  btn.disabled = false;
  btn.textContent = editId ? 'Update Product' : 'Save Product';

  if (data.success) {
    closeModal();
    showAlert(editId ? '✓ Product updated successfully' : '✓ Product added successfully', 'success');
    loadProducts();
  } else {
    showAlert('Error: ' + data.message, 'danger');
  }
}

// ── Delete ───────────────────────────────────────────────
function deleteProduct(id, name) {
  deleteId = id;
  document.getElementById('delete-name').textContent = name;
  document.getElementById('delete-modal').classList.add('open');
}
function closeDelete() { document.getElementById('delete-modal').classList.remove('open'); }

async function confirmDelete() {
  const body = new FormData();
  body.append('action', 'delete');
  body.append('id', deleteId);
  const res  = await fetch('api/products.php', { method:'POST', body });
  const data = await res.json();
  closeDelete();
  if (data.success) { showAlert('✓ Product deleted', 'success'); loadProducts(); }
  else { showAlert('Error: ' + data.message, 'danger'); }
}

// ── Alert helper ─────────────────────────────────────────
function showAlert(msg, type) {
  const box = document.getElementById('alert-box');
  box.innerHTML = `<div class="alert alert-${type}">${msg}</div>`;
  setTimeout(() => box.innerHTML = '', 4000);
}

// also update preview when name changes
document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('f-name').addEventListener('input', updatePreview);
});

loadProducts();
</script>
<?php include 'includes/footer.php'; ?>
