<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();
$pageTitle  = 'Dashboard';
$activePage = 'dashboard.php';
include 'includes/layout.php';
?>
  <div class="topbar">
    <div>
      <div class="topbar-title">Dashboard</div>
      <div class="topbar-sub"><?= date('l, F j, Y') ?></div>
    </div>
    <div class="topbar-right">
      <span class="badge badge-success">● Live</span>
      <a href="checkout.php" class="btn btn-primary btn-sm">+ New Sale</a>
    </div>
  </div>

  <div class="content">
    <!-- Stats filled by JS -->
    <div class="stats-grid" id="stats-grid">
      <div class="stat-card blue"><div class="stat-icon">💰</div><div class="stat-val">—</div><div class="stat-label">Today's Revenue</div></div>
      <div class="stat-card green"><div class="stat-icon">🧾</div><div class="stat-val">—</div><div class="stat-label">Transactions Today</div></div>
      <div class="stat-card amber"><div class="stat-icon">📦</div><div class="stat-val">—</div><div class="stat-label">Items in Stock</div></div>
      <div class="stat-card red"><div class="stat-icon">⚠️</div><div class="stat-val">—</div><div class="stat-label">Low Stock Items</div></div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 320px;gap:20px">
      <div style="display:flex;flex-direction:column;gap:20px">
        <div class="card">
          <div class="section-header mb-4">
            <div><div class="card-title">Weekly Revenue</div><div class="card-sub">Last 7 days</div></div>
          </div>
          <canvas id="revenueChart" height="90"></canvas>
        </div>
        <div class="card">
          <div class="section-header mb-4">
            <div class="section-title">Recent Transactions</div>
            <a href="sales.php" class="btn btn-ghost btn-sm">View All</a>
          </div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>#</th><th>Time</th><th>Items</th><th>Payment</th><th>Total</th></tr></thead>
              <tbody id="recent-tbody"><tr><td colspan="5" style="text-align:center;color:var(--text3)">Loading…</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <div style="display:flex;flex-direction:column;gap:20px">
        <div class="card">
          <div class="card-title mb-4">Quick Actions</div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <a href="checkout.php"  style="display:block;background:var(--bg3);border:1px solid var(--border);border-radius:10px;padding:16px;text-align:center;text-decoration:none;transition:all .15s" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='var(--border)'">
              <div style="font-size:22px;margin-bottom:6px">⊡</div><div style="font-size:12px;font-weight:600;color:var(--text2)">New Sale</div></a>
            <a href="products.php"  style="display:block;background:var(--bg3);border:1px solid var(--border);border-radius:10px;padding:16px;text-align:center;text-decoration:none;transition:all .15s" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='var(--border)'">
              <div style="font-size:22px;margin-bottom:6px">➕</div><div style="font-size:12px;font-weight:600;color:var(--text2)">Add Product</div></a>
            <a href="reports.php"   style="display:block;background:var(--bg3);border:1px solid var(--border);border-radius:10px;padding:16px;text-align:center;text-decoration:none;transition:all .15s" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='var(--border)'">
              <div style="font-size:22px;margin-bottom:6px">📊</div><div style="font-size:12px;font-weight:600;color:var(--text2)">Reports</div></a>
            <a href="inventory.php" style="display:block;background:var(--bg3);border:1px solid var(--border);border-radius:10px;padding:16px;text-align:center;text-decoration:none;transition:all .15s" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='var(--border)'">
              <div style="font-size:22px;margin-bottom:6px">📋</div><div style="font-size:12px;font-weight:600;color:var(--text2)">Inventory</div></a>
          </div>
        </div>
        <div class="card">
          <div class="section-header mb-4">
            <div class="section-title">⚠ Low Stock</div>
            <a href="inventory.php" class="btn btn-ghost btn-sm">Manage</a>
          </div>
          <div id="low-stock-list"><div style="color:var(--text3);font-size:13px">Loading…</div></div>
        </div>
      </div>
    </div>
  </div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
let chart;

async function loadDashboard() {
  const res  = await fetch('api/reports.php?action=dashboard');
  const data = await res.json();
  if (!data.success) return;

  const { today, stock, recent, low } = data;

  // Stats
  const cards = document.querySelectorAll('.stat-card .stat-val');
  cards[0].textContent = 'KSh ' + parseFloat(today.revenue).toLocaleString('en-KE', {minimumFractionDigits:2});
  cards[1].textContent = today.txns;
  cards[2].textContent = parseInt(stock.total_units).toLocaleString();
  cards[3].textContent = stock.low_count;

  // Recent sales
  const methods = { cash:'badge-blue', mpesa:'badge-success', card:'badge-warning' };
  document.getElementById('recent-tbody').innerHTML = recent.length
    ? recent.map(s => `<tr>
        <td class="text-mono" style="color:var(--primary)">#${s.id}</td>
        <td>${new Date(s.created_at).toLocaleTimeString('en-KE',{hour:'2-digit',minute:'2-digit'})}</td>
        <td>${s.item_count} items</td>
        <td><span class="badge ${methods[s.payment_method] || 'badge-blue'}">${s.payment_method}</span></td>
        <td class="text-mono">KSh ${parseFloat(s.total_amount).toLocaleString()}</td>
      </tr>`).join('')
    : '<tr><td colspan="5" style="text-align:center;color:var(--text3)">No sales today yet</td></tr>';

  // Low stock
  document.getElementById('low-stock-list').innerHTML = low.length
    ? low.map(p => {
        const pct = Math.min(100, (p.stock_quantity / (p.low_stock_alert*5))*100);
        const col = p.stock_quantity === 0 ? '#ef4444' : '#f59e0b';
        return `<div style="padding:8px 0;border-bottom:1px solid var(--border)">
          <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px">
            <span style="color:var(--text)">${p.name}</span>
            <span style="color:${col};font-weight:700">${p.stock_quantity} left</span>
          </div>
          <div style="height:5px;background:var(--bg3);border-radius:10px">
            <div style="height:5px;width:${pct}%;background:${col};border-radius:10px"></div>
          </div></div>`;
      }).join('')
    : '<div style="color:var(--success);font-size:13px">✓ All stock levels OK</div>';
}

async function loadChart() {
  const res  = await fetch('api/reports.php?action=revenue_chart&days=7');
  const data = await res.json();
  if (!data.success) return;

  const labels   = data.data.map(d => new Date(d.day).toLocaleDateString('en-KE',{weekday:'short'}));
  const revenues = data.data.map(d => parseFloat(d.revenue));

  const ctx = document.getElementById('revenueChart').getContext('2d');
  new Chart(ctx, {
    type:'bar',
    data:{ labels, datasets:[{ label:'Revenue (KSh)', data:revenues, backgroundColor:'rgba(79,142,247,0.7)', borderRadius:6, borderSkipped:false }]},
    options:{ responsive:true, plugins:{legend:{display:false}},
      scales:{
        x:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#64748b',font:{family:'DM Sans'}}},
        y:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#64748b',font:{family:'DM Sans'},callback:v=>'KSh '+v.toLocaleString()}}
      }}
  });
}

loadDashboard();
loadChart();
</script>
<?php include 'includes/footer.php'; ?>
