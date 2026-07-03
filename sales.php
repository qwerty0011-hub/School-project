<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();
$pageTitle  = 'Sales History';
$activePage = 'sales.php';
include 'includes/layout.php';
?>
  <div class="topbar">
    <div><div class="topbar-title">Sales History</div><div class="topbar-sub">All transactions</div></div>
    <div class="topbar-right">
      <div class="search-box">
        <span>🔍</span>
        <input type="text" id="search" placeholder="Search receipt #..." oninput="loadSales()">
      </div>
      <input type="date" class="form-input" id="date-filter" style="width:160px" onchange="loadSales()">
      <button class="btn btn-ghost" onclick="exportCSV()">⬇ Export</button>
    </div>
  </div>

  <div class="content">
    <div id="alert-box"></div>

    <!-- Summary stats -->
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px">
      <div class="stat-card blue">
        <div class="stat-icon">📅</div>
        <div class="stat-val" id="stat-revenue">—</div>
        <div class="stat-label">Today's Revenue</div>
      </div>
      <div class="stat-card green">
        <div class="stat-icon">🧾</div>
        <div class="stat-val" id="stat-txns">—</div>
        <div class="stat-label">Transactions Today</div>
      </div>
      <div class="stat-card amber">
        <div class="stat-icon">💰</div>
        <div class="stat-val" id="stat-avg">—</div>
        <div class="stat-label">Average Sale</div>
      </div>
    </div>

    <div class="card">
      <div class="section-header mb-4">
        <div class="section-title">Transactions</div>
        <select class="form-select" style="width:160px" id="pay-filter" onchange="loadSales()">
          <option value="">All Payments</option>
          <option value="cash">Cash</option>
          <option value="mpesa">M-Pesa</option>
          <option value="card">Card</option>
        </select>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Receipt #</th><th>Date & Time</th><th>Cashier</th><th>Items</th><th>Payment</th><th>Total</th><th>Action</th></tr>
          </thead>
          <tbody id="sales-tbody">
            <tr><td colspan="7" style="text-align:center;color:var(--text3);padding:32px">Loading…</td></tr>
          </tbody>
        </table>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;padding-top:16px;border-top:1px solid var(--border);margin-top:8px">
        <span style="font-size:13px;color:var(--text3)" id="page-info"></span>
        <div class="flex gap-2">
          <button class="btn btn-ghost btn-sm" id="prev-btn" onclick="changePage(-1)">← Prev</button>
          <button class="btn btn-ghost btn-sm" id="next-btn" onclick="changePage(1)">Next →</button>
        </div>
      </div>
    </div>
  </div>

<!-- Sale Detail Modal -->
<div class="modal-overlay" id="detail-modal">
  <div class="modal" style="max-width:420px">
    <div class="modal-title">Sale Details</div>
    <div id="detail-content"></div>
    <button class="btn btn-ghost w-full" style="margin-top:16px" onclick="document.getElementById('detail-modal').classList.remove('open')">Close</button>
  </div>
</div>

<script>
let currentPage  = 0;
const PAGE_SIZE  = 10;
let allSales     = [];
let totalSales   = 0;

// ── Load today's stats ───────────────────────────────────
async function loadStats() {
  try {
    const res  = await fetch('api/reports.php?action=dashboard');
    const data = await res.json();
    if (!data.success) return;
    const rev = parseFloat(data.today.revenue || 0);
    const txn = parseInt(data.today.txns || 0);
    const avg = txn > 0 ? rev / txn : 0;
    document.getElementById('stat-revenue').textContent = 'KSh ' + rev.toLocaleString('en-KE', {minimumFractionDigits:2});
    document.getElementById('stat-txns').textContent    = txn;
    document.getElementById('stat-avg').textContent     = 'KSh ' + avg.toLocaleString('en-KE', {minimumFractionDigits:0});
  } catch(e) {}
}

// ── Load sales ───────────────────────────────────────────
async function loadSales() {
  currentPage = 0;
  fetchSales();
}

async function fetchSales() {
  const search = document.getElementById('search').value;
  const method = document.getElementById('pay-filter').value;
  const date   = document.getElementById('date-filter').value;

  const params = new URLSearchParams({
    action: 'get_all',
    limit:  PAGE_SIZE,
    offset: currentPage * PAGE_SIZE,
    method, date, search
  });

  try {
    const res  = await fetch('api/sales.php?' + params);
    const text = await res.text();
    let data;
    try { data = JSON.parse(text); }
    catch(e) {
      document.getElementById('sales-tbody').innerHTML =
        '<tr><td colspan="7" style="color:var(--danger);padding:20px;font-size:12px">' + text.substring(0,400) + '</td></tr>';
      return;
    }

    if (!data.success) { showAlert('Error: ' + data.message, 'danger'); return; }

    allSales   = data.sales;
    totalSales = data.total;

    if (!allSales.length) {
      document.getElementById('sales-tbody').innerHTML =
        '<tr><td colspan="7" style="text-align:center;color:var(--text3);padding:32px">No transactions found</td></tr>';
      document.getElementById('page-info').textContent = '';
      document.getElementById('prev-btn').disabled = true;
      document.getElementById('next-btn').disabled = true;
      return;
    }

    const methods = { cash:'badge-blue', mpesa:'badge-success', card:'badge-warning' };
    document.getElementById('sales-tbody').innerHTML = allSales.map(s => {
      const dt    = new Date(s.created_at);
      const badge = methods[s.payment_method] || 'badge-blue';
      const label = s.payment_method === 'mpesa' ? 'M-Pesa' : s.payment_method.charAt(0).toUpperCase() + s.payment_method.slice(1);
      return `<tr>
        <td class="text-mono" style="color:var(--primary);font-weight:600">#${s.id}</td>
        <td>${dt.toLocaleDateString('en-KE')} <span class="text-muted">${dt.toLocaleTimeString('en-KE',{hour:'2-digit',minute:'2-digit'})}</span></td>
        <td>${s.cashier || '—'}</td>
        <td>${s.item_count} items</td>
        <td><span class="badge ${badge}">${label}</span></td>
        <td class="text-mono" style="font-weight:600;color:var(--text)">KSh ${parseFloat(s.total_amount).toLocaleString()}</td>
        <td><button class="btn btn-ghost btn-sm" onclick="viewSale(${s.id})">View</button></td>
      </tr>`;
    }).join('');

    const start = currentPage * PAGE_SIZE;
    document.getElementById('page-info').textContent =
      `Showing ${start+1}–${Math.min(start+PAGE_SIZE, totalSales)} of ${totalSales}`;
    document.getElementById('prev-btn').disabled = currentPage === 0;
    document.getElementById('next-btn').disabled = (start + PAGE_SIZE) >= totalSales;

  } catch(e) {
    showAlert('Network error: ' + e.message, 'danger');
  }
}

function changePage(dir) {
  currentPage = Math.max(0, currentPage + dir);
  fetchSales();
}

// ── View sale detail ─────────────────────────────────────
async function viewSale(id) {
  document.getElementById('detail-content').innerHTML = '<div style="text-align:center;padding:20px;color:var(--text3)">Loading…</div>';
  document.getElementById('detail-modal').classList.add('open');

  try {
    const res  = await fetch('api/sales.php?action=get_detail&id=' + id);
    const data = await res.json();
    if (!data.success) { document.getElementById('detail-content').innerHTML = 'Error loading sale'; return; }

    const s  = data.sale;
    const dt = new Date(s.created_at);
    const methodLabel = s.payment_method === 'mpesa' ? 'M-Pesa' : s.payment_method.charAt(0).toUpperCase() + s.payment_method.slice(1);

    document.getElementById('detail-content').innerHTML = `
      <div style="background:var(--bg3);border-radius:8px;padding:16px;font-family:'DM Mono',monospace;font-size:12px">
        <div style="text-align:center;margin-bottom:12px;padding-bottom:10px;border-bottom:1px dashed var(--border)">
          <div style="font-size:15px;font-weight:700;color:var(--text)">🛒 ShopPOS</div>
          <div style="color:var(--text3)">Receipt #${s.id}</div>
          <div style="color:var(--text3)">${dt.toLocaleString('en-KE')}</div>
          <div style="color:var(--text3)">Served by: ${s.cashier || '—'}</div>
        </div>
        ${data.items.map(i => `
          <div style="display:flex;justify-content:space-between;color:var(--text2);margin-bottom:4px">
            <span>${i.product_name} x${i.quantity}</span>
            <span>KSh ${parseFloat(i.subtotal).toLocaleString()}</span>
          </div>`).join('')}
        <div style="display:flex;justify-content:space-between;color:var(--text2);margin-top:8px">
          <span>Subtotal</span><span>KSh ${parseFloat(s.total_amount).toLocaleString()}</span>
        </div>
        ${parseFloat(s.discount) > 0 ? `
        <div style="display:flex;justify-content:space-between;color:var(--warning)">
          <span>Discount</span><span>-KSh ${parseFloat(s.discount).toLocaleString()}</span>
        </div>` : ''}
        <div style="display:flex;justify-content:space-between;font-weight:700;color:var(--text);border-top:1px dashed var(--border);padding-top:8px;margin-top:6px;font-size:13px">
          <span>TOTAL</span><span>KSh ${parseFloat(s.total_amount).toLocaleString()}</span>
        </div>
        <div style="display:flex;justify-content:space-between;color:var(--text2);margin-top:6px">
          <span>Payment (${methodLabel})</span><span>KSh ${parseFloat(s.amount_paid).toLocaleString()}</span>
        </div>
        ${parseFloat(s.change_given) > 0 ? `
        <div style="display:flex;justify-content:space-between;color:var(--success)">
          <span>Change</span><span>KSh ${parseFloat(s.change_given).toLocaleString()}</span>
        </div>` : ''}
        <div style="text-align:center;color:var(--text3);margin-top:12px;border-top:1px dashed var(--border);padding-top:8px">
          Thank you for shopping with us!
        </div>
      </div>`;
  } catch(e) {
    document.getElementById('detail-content').innerHTML = 'Error: ' + e.message;
  }
}

// ── Export CSV ───────────────────────────────────────────
async function exportCSV() {
  const res  = await fetch('api/sales.php?action=get_all&limit=9999&offset=0');
  const data = await res.json();
  if (!data.success) return;

  const rows = [['Receipt#','Date','Cashier','Items','Payment','Total']];
  data.sales.forEach(s => {
    rows.push([`#${s.id}`, new Date(s.created_at).toLocaleDateString(), s.cashier||'', s.item_count, s.payment_method, s.total_amount]);
  });

  const csv = rows.map(r => r.join(',')).join('\n');
  const a   = document.createElement('a');
  a.href    = 'data:text/csv,' + encodeURIComponent(csv);
  a.download = 'sales_' + new Date().toISOString().split('T')[0] + '.csv';
  a.click();
}

// ── Alert ────────────────────────────────────────────────
function showAlert(msg, type) {
  const box = document.getElementById('alert-box');
  box.innerHTML = `<div class="alert alert-${type}">${msg}</div>`;
  setTimeout(() => box.innerHTML = '', 5000);
}

// ── Init ─────────────────────────────────────────────────
loadStats();
loadSales();
</script>
<?php include 'includes/footer.php'; ?>
