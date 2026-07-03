<?php
// includes/layout.php
$user     = currentUser();
$initials = strtoupper(substr($user['name'], 0, 1));

// Count unread notifications (admin only)
$unread_count = 0;
if ($user['role'] === 'admin') {
    $conn->query("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        from_user_id INT,
        from_name VARCHAR(100),
        message TEXT,
        is_read TINYINT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $r = $conn->query("SELECT COUNT(*) AS cnt FROM notifications WHERE is_read=0");
    if ($r) $unread_count = intval($r->fetch_assoc()['cnt']);
}

$navItems = [
    ['icon'=>'⊞', 'label'=>'Dashboard',    'href'=>'dashboard.php',  'group'=>'Main'],
    ['icon'=>'⊡', 'label'=>'New Sale',      'href'=>'checkout.php',   'group'=>'Main'],
    ['icon'=>'☰', 'label'=>'Sales History', 'href'=>'sales.php',      'group'=>'Main'],
    ['icon'=>'◫', 'label'=>'Products',      'href'=>'products.php',   'group'=>'Inventory'],
    ['icon'=>'▣', 'label'=>'Inventory',     'href'=>'inventory.php',  'group'=>'Inventory'],
    ['icon'=>'◈', 'label'=>'Reports',       'href'=>'reports.php',    'group'=>'Reports'],
    ['icon'=>'⚙', 'label'=>'Settings',      'href'=>'settings.php',   'group'=>'System'],
    ['icon'=>'⏏', 'label'=>'Logout',        'href'=>'logout.php',     'group'=>'System'],
];
$groups = ['Main','Inventory','Reports','System'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ShopPOS — <?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></title>
<link rel="stylesheet" href="style.css">
<style>
.notif-bell {
  position:relative; cursor:pointer; width:36px; height:36px;
  background:var(--bg3); border:1px solid var(--border2); border-radius:8px;
  display:flex; align-items:center; justify-content:center; font-size:16px;
  transition:all .15s; flex-shrink:0;
}
.notif-bell:hover { background:var(--border2); }
.notif-count {
  position:absolute; top:-6px; right:-6px;
  background:var(--danger); color:#fff;
  font-size:10px; font-weight:700;
  min-width:18px; height:18px; border-radius:50%;
  display:flex; align-items:center; justify-content:center;
  padding:0 4px; animation:pulse 1.5s infinite;
}
@keyframes pulse { 0%,100%{transform:scale(1)} 50%{transform:scale(1.2)} }
.notif-wrapper { position:relative; }
.notif-dropdown {
  display:none; position:absolute; top:46px; right:0;
  width:340px; background:var(--bg2); border:1px solid var(--border);
  border-radius:12px; box-shadow:0 8px 32px rgba(0,0,0,0.5);
  z-index:999; overflow:hidden;
}
.notif-dropdown.open { display:block; animation:slideUp .15s ease; }
.notif-header { padding:14px 16px; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; }
.notif-header h4 { font-size:14px; font-weight:700; color:var(--text); }
.notif-clear { font-size:12px; color:var(--primary); cursor:pointer; background:none; border:none; font-family:'DM Sans',sans-serif; font-weight:600; }
.notif-clear:hover { text-decoration:underline; }
.notif-list { max-height:320px; overflow-y:auto; }
.notif-item { padding:12px 16px; border-bottom:1px solid var(--border); transition:background .1s; cursor:pointer; }
.notif-item:hover { background:var(--bg3); }
.notif-item.unread { border-left:3px solid var(--primary); background:rgba(79,142,247,0.04); }
.notif-item:last-child { border-bottom:none; }
.notif-from { font-size:13px; font-weight:600; color:var(--text); }
.notif-msg  { font-size:12px; color:var(--text2); margin-top:3px; line-height:1.5; }
.notif-time { font-size:11px; color:var(--text3); margin-top:4px; }
.notif-empty { padding:40px 16px; text-align:center; color:var(--text3); font-size:13px; }
.notif-empty .icon { font-size:28px; margin-bottom:8px; }
</style>
</head>
<body>
<aside class="sidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">P</div>
    <div><div class="logo-text">ShopPOS</div><div class="logo-sub">Retail Edition</div></div>
  </div>
  <nav class="sidebar-nav">
    <?php foreach ($groups as $group): ?>
    <div class="nav-section">
      <div class="nav-label"><?= $group ?></div>
      <?php foreach ($navItems as $item): if ($item['group'] !== $group) continue; ?>
        <a href="<?= $item['href'] ?>" class="nav-item <?= (($activePage ?? '') === $item['href']) ? 'active' : '' ?>">
          <span class="icon"><?= $item['icon'] ?></span>
          <?= $item['label'] ?>
          <?php if ($item['href'] === 'settings.php' && $unread_count > 0): ?>
          <span class="badge" style="margin-left:auto"><?= $unread_count ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar"><?= $initials ?></div>
      <div>
        <div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
        <div class="user-role"><?= ucfirst($user['role']) ?></div>
      </div>
    </div>
  </div>
</aside>
<div class="main">

<?php if ($user['role'] === 'admin'): ?>
<!-- Global notification dropdown (admin only) -->
<div class="notif-wrapper" id="notif-wrapper" style="position:fixed;top:12px;right:20px;z-index:200">
  <div class="notif-bell" onclick="toggleNotif()" title="Notifications">
    🔔
    <?php if ($unread_count > 0): ?>
    <span class="notif-count" id="notif-badge"><?= $unread_count ?></span>
    <?php else: ?>
    <span class="notif-count" id="notif-badge" style="display:none">0</span>
    <?php endif; ?>
  </div>
  <div class="notif-dropdown" id="notif-dropdown">
    <div class="notif-header">
      <h4>🔔 Notifications</h4>
      <button class="notif-clear" onclick="markAllRead()">Mark all read</button>
    </div>
    <div class="notif-list" id="notif-list">
      <div class="notif-empty"><div class="icon">🔔</div>Loading…</div>
    </div>
  </div>
</div>

<script>
let notifOpen = false;

function toggleNotif() {
  notifOpen = !notifOpen;
  document.getElementById('notif-dropdown').classList.toggle('open', notifOpen);
  if (notifOpen) loadNotifications();
}

// Close when clicking outside
document.addEventListener('click', function(e) {
  const wrapper = document.getElementById('notif-wrapper');
  if (wrapper && !wrapper.contains(e.target)) {
    notifOpen = false;
    document.getElementById('notif-dropdown').classList.remove('open');
  }
});

async function loadNotifications() {
  const res  = await fetch('api/users.php?action=get_notifications');
  const data = await res.json();
  if (!data.success) return;

  const list = document.getElementById('notif-list');
  if (!data.notifications.length) {
    list.innerHTML = '<div class="notif-empty"><div class="icon">✅</div>No notifications</div>';
    return;
  }

  list.innerHTML = data.notifications.map(n => {
    const time = timeAgo(new Date(n.created_at));
    return `<div class="notif-item ${n.is_read == 0 ? 'unread' : ''}" onclick="markRead(${n.id}, this)">
      <div class="notif-from">👤 ${n.from_name}</div>
      <div class="notif-msg">${n.message}</div>
      <div class="notif-time">${time}</div>
    </div>`;
  }).join('');

  // Update badge
  const unread = data.notifications.filter(n => n.is_read == 0).length;
  updateBadge(unread);
}

async function markRead(id, el) {
  el.classList.remove('unread');
  const body = new FormData();
  body.append('action', 'mark_read');
  body.append('id', id);
  const res  = await fetch('api/users.php', { method:'POST', body });
  const data = await res.json();
  if (data.success) updateBadge(data.unread_count);
}

async function markAllRead() {
  const body = new FormData();
  body.append('action', 'mark_all_read');
  const res  = await fetch('api/users.php', { method:'POST', body });
  const data = await res.json();
  if (data.success) {
    document.querySelectorAll('.notif-item.unread').forEach(el => el.classList.remove('unread'));
    updateBadge(0);
  }
}

function updateBadge(count) {
  const badge = document.getElementById('notif-badge');
  if (!badge) return;
  badge.textContent = count;
  badge.style.display = count > 0 ? 'flex' : 'none';
}

function timeAgo(date) {
  const diff = Math.floor((new Date() - date) / 1000);
  if (diff < 60)   return 'Just now';
  if (diff < 3600) return Math.floor(diff/60) + ' min ago';
  if (diff < 86400)return Math.floor(diff/3600) + ' hr ago';
  return date.toLocaleDateString('en-KE');
}

// Auto-refresh every 30 seconds
setInterval(async () => {
  const res  = await fetch('api/users.php?action=get_unread_count');
  const data = await res.json();
  if (data.success) updateBadge(data.count);
}, 30000);
</script>
<?php endif; ?>
