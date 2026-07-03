<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();
$pageTitle  = 'Reports';
$activePage = 'reports.php';
include 'includes/layout.php';
?>
  <div class="topbar">
    <div><div class="topbar-title">Reports</div><div class="topbar-sub">Sales analytics and summaries</div></div>
    <div class="topbar-right">
      <select class="form-select" style="width:160px" id="period" onchange="loadAll()">
        <option value="7">Last 7 days</option>
        <option value="14">Last 14 days</option>
        <option value="30">Last 30 days</option>
      </select>
      <button class="btn btn-ghost" onclick="window.print()">🖨 Print</button>
    </div>
  </div>

  <div class="content">
    <div class="stats-grid">
      <div class="stat-card blue"><div class="stat-icon">💰</div><div class="stat-val" id="r-revenue">—</div><div class="stat-label">Total Revenue</div></div>
      <div class="stat-card green"><div class="stat-icon">🧾</div><div class="stat-val" id="r-txns">—</div><div class="stat-label">Total Transactions</div></div>
      <div class="stat-card amber"><div class="stat-icon">📦</div><div class="stat-val" id="r-items">—</div><div class="stat-label">Items Sold</div></div>
      <div class="stat-card red"><div class="stat-icon">🛒</div><div class="stat-val" id="r-avg">—</div><div class="stat-label">Avg. Transaction</div></div>
    </div>

    <div style="display:flex;gap:8px;margin-bottom:24px" id="tab-buttons">
      <button onclick="switchTab('revenue')"  id="tbtn-revenue"  class="tbtn active-tab">Revenue</button>
      <button onclick="switchTab('products')" id="tbtn-products" class="tbtn">Top Products</button>
      <button onclick="switchTab('payments')" id="tbtn-payments" class="tbtn">Payments</button>
      <button onclick="switchTab('hourly')"   id="tbtn-hourly"   class="tbtn">Hourly</button>
    </div>

    <div id="tab-revenue">
      <div class="grid-2">
        <div class="card"><div class="card-title mb-4">Daily Revenue (KSh)</div><canvas id="revenueChart" height="120"></canvas></div>
        <div class="card"><div class="card-title mb-4">Daily Transactions</div><canvas id="txnChart" height="120"></canvas></div>
      </div>
      <div class="card" style="margin-top:20px">
        <div class="section-title mb-4">Daily Breakdown</div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Date</th><th>Transactions</th><th>Revenue</th><th>Avg. Sale</th></tr></thead>
            <tbody id="daily-tbody"><tr><td colspan="4" style="text-align:center;color:var(--text3);padding:24px">Loading…</td></tr></tbody>
          </table>
        </div>
      </div>
    </div>

    <div id="tab-products" style="display:none">
      <div class="grid-2">
        <div class="card"><div class="card-title mb-4">Top Products by Revenue</div><canvas id="productChart" height="140"></canvas></div>
        <div class="card">
          <div class="card-title mb-4">Top Products Table</div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Rank</th><th>Product</th><th>Units Sold</th><th>Revenue</th></tr></thead>
              <tbody id="products-tbody"><tr><td colspan="4" style="text-align:center;color:var(--text3);padding:24px">Loading…</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div id="tab-payments" style="display:none">
      <div class="grid-2">
        <div class="card"><div class="card-title mb-4">Payment Method Split</div><canvas id="payChart" height="160"></canvas></div>
        <div class="card">
          <div class="card-title mb-4">Payment Summary</div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Method</th><th>Transactions</th><th>Total</th><th>Share</th></tr></thead>
              <tbody id="payments-tbody"><tr><td colspan="4" style="text-align:center;color:var(--text3);padding:24px">Loading…</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div id="tab-hourly" style="display:none">
      <div class="card">
        <div class="card-title mb-4">Sales by Hour of Day (Today)</div>
        <canvas id="hourlyChart" height="100"></canvas>
      </div>
    </div>
  </div>

<style>
.tbtn { padding:8px 20px;border-radius:8px;font-size:13px;font-weight:600;border:1px solid var(--border2);background:var(--bg3);color:var(--text2);cursor:pointer;transition:all .15s;font-family:'DM Sans',sans-serif; }
.tbtn:hover { background:var(--bg2);color:var(--text); }
.tbtn.active-tab { background:var(--primary);border-color:var(--primary);color:#fff; }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
let charts = {};
const COLORS = { cash:'#4f8ef7', mpesa:'#22c55e', card:'#f59e0b' };
const LABELS = { cash:'Cash', mpesa:'M-Pesa', card:'Card' };

function days() { return document.getElementById('period').value; }

function destroyChart(id) {
  if (charts[id]) { charts[id].destroy(); delete charts[id]; }
}

function switchTab(name) {
  ['revenue','products','payments','hourly'].forEach(t => {
    document.getElementById('tab-' + t).style.display      = t === name ? 'block' : 'none';
    document.getElementById('tbtn-' + t).classList.toggle('active-tab', t === name);
  });
}

async function loadAll() {
  loadRevenue();
  loadProducts();
  loadPayments();
  loadHourly();
}

// ── Revenue ──────────────────────────────────────────────
async function loadRevenue() {
  try {
    const res  = await fetch('api/reports.php?action=revenue_chart&days=' + days());
    const data = await res.json();
    if (!data.success) return;

    // Summary
    const totalRev  = data.data.reduce((a,d) => a + parseFloat(d.revenue||0), 0);
    const totalTxns = data.data.reduce((a,d) => a + parseInt(d.txns||0), 0);
    const avg       = totalTxns > 0 ? totalRev / totalTxns : 0;
    document.getElementById('r-revenue').textContent = 'KSh ' + totalRev.toLocaleString('en-KE',{minimumFractionDigits:0});
    document.getElementById('r-txns').textContent    = totalTxns.toLocaleString();
    document.getElementById('r-avg').textContent     = 'KSh ' + Math.round(avg).toLocaleString();

    const labels   = data.data.map(d => new Date(d.day+'T00:00:00').toLocaleDateString('en-KE',{weekday:'short',month:'short',day:'numeric'}));
    const revenues = data.data.map(d => parseFloat(d.revenue||0));
    const txns     = data.data.map(d => parseInt(d.txns||0));

    // Table
    document.getElementById('daily-tbody').innerHTML = data.data.length
      ? data.data.slice().reverse().map(d => {
          const avg2 = parseInt(d.txns) > 0 ? parseFloat(d.revenue)/parseInt(d.txns) : 0;
          return `<tr>
            <td>${new Date(d.day+'T00:00:00').toLocaleDateString('en-KE',{weekday:'short',month:'short',day:'numeric'})}</td>
            <td>${d.txns}</td>
            <td class="text-mono">KSh ${parseFloat(d.revenue).toLocaleString()}</td>
            <td class="text-mono">KSh ${Math.round(avg2).toLocaleString()}</td>
          </tr>`;
        }).join('')
      : '<tr><td colspan="4" style="text-align:center;color:var(--text3);padding:24px">No sales in this period</td></tr>';

    destroyChart('revenueChart');
    destroyChart('txnChart');

    charts['revenueChart'] = new Chart(document.getElementById('revenueChart').getContext('2d'), {
      type:'bar',
      data:{labels, datasets:[{label:'Revenue',data:revenues,backgroundColor:'rgba(79,142,247,0.7)',borderRadius:6,borderSkipped:false}]},
      options:{responsive:true,plugins:{legend:{display:false}},scales:{
        x:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#64748b',font:{family:'DM Sans',size:11}}},
        y:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#64748b',font:{family:'DM Sans',size:11},callback:v=>'KSh '+v.toLocaleString()}}
      }}
    });

    charts['txnChart'] = new Chart(document.getElementById('txnChart').getContext('2d'), {
      type:'line',
      data:{labels, datasets:[{label:'Transactions',data:txns,borderColor:'#22c55e',backgroundColor:'rgba(34,197,94,0.1)',tension:0.4,fill:true,pointBackgroundColor:'#22c55e',pointRadius:4}]},
      options:{responsive:true,plugins:{legend:{display:false}},scales:{
        x:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#64748b',font:{family:'DM Sans',size:11}}},
        y:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#64748b',font:{family:'DM Sans',size:11},stepSize:1}}
      }}
    });
  } catch(e) { console.error('Revenue error:', e); }
}

// ── Top products ─────────────────────────────────────────
async function loadProducts() {
  try {
    const res  = await fetch('api/reports.php?action=top_products&days=' + days());
    const data = await res.json();
    if (!data.success) return;

    // Items sold total
    const totalItems = data.data.reduce((a,d) => a + parseInt(d.units_sold||0), 0);
    document.getElementById('r-items').textContent = totalItems.toLocaleString();

    const ranks = ['🥇','🥈','🥉'];
    document.getElementById('products-tbody').innerHTML = data.data.length
      ? data.data.map((p,i) => `<tr>
          <td style="font-size:18px">${ranks[i]||(i+1)}</td>
          <td style="font-weight:600;color:var(--text)">${p.name}</td>
          <td>${parseInt(p.units_sold).toLocaleString()}</td>
          <td class="text-mono">KSh ${parseFloat(p.revenue).toLocaleString()}</td>
        </tr>`).join('')
      : '<tr><td colspan="4" style="text-align:center;color:var(--text3);padding:24px">No sales in this period</td></tr>';

    destroyChart('productChart');
    if (data.data.length) {
      charts['productChart'] = new Chart(document.getElementById('productChart').getContext('2d'), {
        type:'bar',
        data:{
          labels: data.data.map(p => p.name.length>16 ? p.name.substring(0,16)+'…' : p.name),
          datasets:[{label:'Revenue',data:data.data.map(p=>parseFloat(p.revenue)),
            backgroundColor:['#4f8ef7','#22c55e','#f59e0b','#a855f7','#64748b'],
            borderRadius:6,borderSkipped:false}]
        },
        options:{responsive:true,indexAxis:'y',plugins:{legend:{display:false}},scales:{
          x:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#64748b',font:{family:'DM Sans',size:11},callback:v=>'KSh '+v.toLocaleString()}},
          y:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#64748b',font:{family:'DM Sans',size:11}}}
        }}
      });
    }
  } catch(e) { console.error('Products error:', e); }
}

// ── Payment split ────────────────────────────────────────
async function loadPayments() {
  try {
    const res  = await fetch('api/reports.php?action=payment_split&days=' + days());
    const data = await res.json();
    if (!data.success) return;

    const total = data.data.reduce((a,d) => a + parseInt(d.txns||0), 0);

    document.getElementById('payments-tbody').innerHTML = data.data.length
      ? data.data.map(d => {
          const share = total > 0 ? Math.round((parseInt(d.txns)/total)*100) : 0;
          const col   = COLORS[d.payment_method] || '#64748b';
          return `<tr>
            <td><span class="badge" style="background:${col}22;color:${col}">${LABELS[d.payment_method]||d.payment_method}</span></td>
            <td>${parseInt(d.txns).toLocaleString()}</td>
            <td class="text-mono">KSh ${parseFloat(d.total).toLocaleString()}</td>
            <td>
              <div style="display:flex;align-items:center;gap:8px">
                <div style="height:6px;width:${Math.min(share,100)}px;background:${col};border-radius:4px"></div>
                <span class="text-sm text-muted">${share}%</span>
              </div>
            </td>
          </tr>`;
        }).join('')
      : '<tr><td colspan="4" style="text-align:center;color:var(--text3);padding:24px">No sales in this period</td></tr>';

    destroyChart('payChart');
    if (data.data.length) {
      charts['payChart'] = new Chart(document.getElementById('payChart').getContext('2d'), {
        type:'doughnut',
        data:{
          labels: data.data.map(d => LABELS[d.payment_method]||d.payment_method),
          datasets:[{data:data.data.map(d=>parseInt(d.txns)),
            backgroundColor:data.data.map(d=>COLORS[d.payment_method]||'#64748b'),
            borderWidth:0,hoverOffset:4}]
        },
        options:{responsive:true,cutout:'65%',
          plugins:{legend:{position:'bottom',labels:{color:'#94a3b8',font:{family:'DM Sans',size:12},padding:16}}}}
      });
    }
  } catch(e) { console.error('Payments error:', e); }
}

// ── Hourly ───────────────────────────────────────────────
async function loadHourly() {
  try {
    const res  = await fetch('api/reports.php?action=hourly');
    const data = await res.json();
    if (!data.success) return;

    const hourlyData = Array(24).fill(0);
    data.data.forEach(d => { hourlyData[parseInt(d.hour)] = parseInt(d.txns||0); });

    destroyChart('hourlyChart');
    charts['hourlyChart'] = new Chart(document.getElementById('hourlyChart').getContext('2d'), {
      type:'bar',
      data:{
        labels: Array.from({length:24},(_,i)=>`${i}:00`),
        datasets:[{label:'Transactions',data:hourlyData,
          backgroundColor:hourlyData.map(v=>v>5?'#4f8ef7':v>2?'rgba(79,142,247,0.6)':'rgba(79,142,247,0.3)'),
          borderRadius:4,borderSkipped:false}]
      },
      options:{responsive:true,plugins:{legend:{display:false}},scales:{
        x:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#64748b',font:{family:'DM Sans',size:11}}},
        y:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#64748b',font:{family:'DM Sans',size:11},stepSize:1}}
      }}
    });
  } catch(e) { console.error('Hourly error:', e); }
}

loadAll();
</script>
<?php include 'includes/footer.php'; ?>
