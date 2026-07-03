<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();
$pageTitle  = 'Inventory';
$activePage = 'inventory.php';
include 'includes/layout.php';
?>
  <div class="topbar">
    <div><div class="topbar-title">Inventory</div><div class="topbar-sub">Track and manage stock levels</div></div>
    <div class="topbar-right">
      <div class="search-box">
        <span>🔍</span>
        <input type="text" id="search" placeholder="Search products..." oninput="loadInventory()">
      </div>
      <?php if(isAdmin()): ?>
      <button class="btn btn-primary" onclick="openRestock()">+ Restock</button>
      <?php endif; ?>
    </div>
  </div>

  <div class="content">
    <div id="alert-box"></div>

    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px">
      <div class="stat-card green"><div class="stat-icon">📦</div><div class="stat-val" id="stat-total">—</div><div class="stat-label">Total Units in Stock</div></div>
      <div class="stat-card amber"><div class="stat-icon">⚠️</div><div class="stat-val" id="stat-low">—</div><div class="stat-label">Low Stock Items</div></div>
      <div class="stat-card red"><div class="stat-icon">❌</div><div class="stat-val" id="stat-out">—</div><div class="stat-label">Out of Stock</div></div>
    </div>

    <div id="alerts-section"></div>

    <div class="card">
      <div class="section-header mb-4">
        <div class="section-title">Stock Levels</div>
        <select class="form-select" style="width:160px" id="filter" onchange="loadInventory()">
          <option value="all">All Items</option>
          <option value="low">Low Stock Only</option>
          <option value="out">Out of Stock</option>
        </select>
      </div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Product</th><th>Category</th><th>Stock</th><th>Level</th><th>Alert At</th><th>Status</th><th>Action</th></tr></thead>
          <tbody id="inv-tbody"><tr><td colspan="7" style="text-align:center;color:var(--text3);padding:32px">Loading…</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>

<div class="modal-overlay" id="restock-modal">
  <div class="modal" style="max-width:440px">
    <div class="modal-title">📦 Restock Product</div>
    <div class="form-group">
      <label class="form-label">Select Product</label>
      <select class="form-select" id="r-product"></select>
    </div>
    <div class="form-group">
      <label class="form-label">Quantity to Add</label>
      <input class="form-input" type="number" id="r-qty" placeholder="e.g. 50" min="1">
    </div>
    <div class="flex gap-2" style="margin-top:8px">
      <button class="btn btn-ghost w-full" onclick="closeRestock()">Cancel</button>
      <button class="btn btn-success w-full" id="restock-btn" onclick="doRestock()">✓ Add Stock</button>
    </div>
  </div>
</div>

<script>
async function loadInventory() {
  const filter = document.getElementById('filter').value;
  const search = document.getElementById('search').value;
  try {
    const res  = await fetch('api/inventory.php?action=get_all&filter=' + filter + '&search=' + encodeURIComponent(search));
    const text = await res.text();
    let data;
    try { data = JSON.parse(text); }
    catch(e) {
      document.getElementById('inv-tbody').innerHTML =
        '<tr><td colspan="7" style="color:var(--danger);padding:20px;font-size:12px">' + text.substring(0,500) + '</td></tr>';
      return;
    }
    if (!data.success) { showAlert('Error: ' + data.message, 'danger'); return; }

    document.getElementById('stat-total').textContent = parseInt(data.counts.total_units||0).toLocaleString();
    document.getElementById('stat-low').textContent   = data.counts.low_count||0;
    document.getElementById('stat-out').textContent   = data.counts.out_count||0;

    const lowItems = data.products.filter(p=>parseInt(p.stock_quantity)<=parseInt(p.low_stock_alert)&&parseInt(p.stock_quantity)>0);
    const outItems = data.products.filter(p=>parseInt(p.stock_quantity)===0);
    let ah = '';
    if (outItems.length) ah += '<div class="alert alert-danger">❌ Out of stock: '+outItems.map(p=>p.name).join(', ')+'</div>';
    if (lowItems.length) ah += '<div class="alert alert-warning">⚠ Low stock: '+lowItems.map(p=>p.name).join(', ')+'</div>';
    document.getElementById('alerts-section').innerHTML = ah;

    if (!data.products.length) {
      document.getElementById('inv-tbody').innerHTML = '<tr><td colspan="7" style="text-align:center;color:var(--text3);padding:32px">No products found</td></tr>';
      return;
    }

    document.getElementById('inv-tbody').innerHTML = data.products.map(p => {
      const stock=parseInt(p.stock_quantity), alert=parseInt(p.low_stock_alert);
      const max=alert*10||100, pct=Math.min(100,Math.round((stock/max)*100));
      const col=stock===0?'#ef4444':stock<=alert?'#f59e0b':'#22c55e';
      const status=stock===0?'<span class="badge badge-danger">Out of Stock</span>':stock<=alert?'<span class="badge badge-warning">Low Stock</span>':'<span class="badge badge-success">OK</span>';
      <?php if(isAdmin()): ?>
      const action='<button class="btn btn-ghost btn-sm" onclick="quickRestock('+p.id+')">+ Restock</button>';
      <?php else: ?>
      const action='—';
      <?php endif; ?>
      return '<tr><td><div style="font-weight:600;color:var(--text)">'+p.name+'</div></td><td><span class="badge badge-blue">'+(p.category||'—')+'</span></td><td><span style="font-size:20px;font-weight:700;font-family:DM Mono,monospace;color:'+col+'">'+stock+'</span></td><td style="width:180px"><div style="height:7px;background:var(--bg3);border-radius:10px;overflow:hidden"><div style="height:7px;width:'+pct+'%;background:'+col+';border-radius:10px"></div></div><div style="font-size:10px;color:var(--text3);margin-top:3px">'+stock+'/'+max+' units</div></td><td style="color:var(--text3)">'+alert+' units</td><td>'+status+'</td><td>'+action+'</td></tr>';
    }).join('');
  } catch(e) {
    document.getElementById('inv-tbody').innerHTML='<tr><td colspan="7" style="text-align:center;color:var(--danger);padding:32px">'+e.message+'</td></tr>';
  }
}

async function openRestock(selectedId=null) {
  const res=await fetch('api/products.php?action=get_all&search=');
  const data=await res.json();
  document.getElementById('r-product').innerHTML=data.products.map(p=>'<option value="'+p.id+'"'+(p.id==selectedId?' selected':'')+'>'+p.name+' ('+p.stock_quantity+' in stock)</option>').join('');
  document.getElementById('r-qty').value='';
  document.getElementById('restock-modal').classList.add('open');
}
function quickRestock(id){openRestock(id);}
function closeRestock(){document.getElementById('restock-modal').classList.remove('open');}

async function doRestock() {
  const product_id=document.getElementById('r-product').value;
  const qty=parseInt(document.getElementById('r-qty').value);
  if(!qty||qty<1){showAlert('Enter a valid quantity','danger');return;}
  const btn=document.getElementById('restock-btn');
  btn.disabled=true;btn.textContent='Saving…';
  const body=new FormData();
  body.append('action','restock');body.append('product_id',product_id);body.append('quantity',qty);
  const res=await fetch('api/inventory.php',{method:'POST',body});
  const data=await res.json();
  btn.disabled=false;btn.textContent='✓ Add Stock';
  if(data.success){closeRestock();showAlert('✓ Stock updated! New quantity: '+data.new_stock,'success');loadInventory();}
  else{showAlert('Error: '+data.message,'danger');}
}

function showAlert(msg,type){
  const box=document.getElementById('alert-box');
  box.innerHTML='<div class="alert alert-'+type+'">'+msg+'</div>';
  setTimeout(()=>box.innerHTML='',5000);
}

loadInventory();
</script>
<?php include 'includes/footer.php'; ?>
