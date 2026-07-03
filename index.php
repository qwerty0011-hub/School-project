<?php
session_start();
// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ShopPOS — Login</title>
<link rel="stylesheet" href="style.css">
<style>
.dots { position:absolute; inset:0; overflow:hidden; pointer-events:none; }
.dot { position:absolute; border-radius:50%; background:var(--primary-glow); animation:float 8s ease-in-out infinite; }
@keyframes float { 0%,100%{transform:translateY(0) scale(1);opacity:.4} 50%{transform:translateY(-30px) scale(1.1);opacity:.7} }
.feature-list { list-style:none; text-align:left; margin-top:36px; }
.feature-list li { display:flex; align-items:center; gap:10px; color:rgba(255,255,255,0.7); font-size:14px; margin-bottom:14px; }
.feature-list li .check { width:22px; height:22px; border-radius:50%; background:var(--success-bg); color:var(--success); display:flex; align-items:center; justify-content:center; font-size:12px; flex-shrink:0; }
.role-tabs { display:flex; gap:8px; margin-bottom:24px; }
.role-tab { flex:1; padding:8px; border-radius:8px; border:1px solid var(--border2); background:var(--bg3); color:var(--text2); font-size:13px; font-weight:600; cursor:pointer; transition:all .15s; text-align:center; }
.role-tab.active { background:var(--primary-glow); border-color:var(--primary); color:var(--primary); }
</style>
</head>
<body>
<div class="login-page">
  <div class="login-left">
    <div class="dots">
      <div class="dot" style="width:300px;height:300px;top:-80px;left:-80px;animation-delay:0s"></div>
      <div class="dot" style="width:200px;height:200px;bottom:100px;right:50px;animation-delay:3s"></div>
      <div class="dot" style="width:150px;height:150px;top:50%;left:60%;animation-delay:5s"></div>
    </div>
    <div class="login-brand">
      <div class="big-icon">🛒</div>
      <h1>ShopPOS</h1>
      <p>Retail Point of Sale System</p>
      <ul class="feature-list">
        <li><span class="check">✓</span> Real-time inventory tracking</li>
        <li><span class="check">✓</span> Fast checkout & receipt printing</li>
        <li><span class="check">✓</span> Daily & weekly sales reports</li>
        <li><span class="check">✓</span> M-Pesa & cash payment support</li>
      </ul>
    </div>
  </div>
  <div class="login-right">
    <div class="login-form">
      <div class="login-title">Welcome back 👋</div>
      <div class="login-sub">Sign in to your POS dashboard</div>

      <div id="error-msg" class="alert alert-danger" style="display:none"></div>

      <div class="role-tabs">
        <div class="role-tab active" onclick="setRole('admin',this)">Admin</div>
        <div class="role-tab"       onclick="setRole('cashier',this)">Cashier</div>
      </div>

      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input class="form-input" type="email" id="email" placeholder="admin@shoppos.com" value="chweyakennedy04@gmail.com">
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input class="form-input" type="password" id="password" placeholder="••••••••" value="">
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px">
        <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text2);cursor:pointer">
          <input type="checkbox" checked> Remember me
        </label>
      </div>
      <button class="btn btn-primary w-full btn-lg" id="login-btn" onclick="doLogin()">Sign In</button>
    </div>
  </div>
</div>

<script>
function setRole(role, el) {
  document.querySelectorAll('.role-tab').forEach(t => t.classList.remove('active'));
  el.classList.add('active');
  document.getElementById('email').value    = role === 'admin' ? 'chweyakennedy04@gmail.com' : 'cashier@shoppos.com';
  document.getElementById('password').value = role === 'admin' ? '' : 'cashier123';
}

async function doLogin() {
  const btn = document.getElementById('login-btn');
  btn.textContent = 'Signing in…'; btn.disabled = true;
  document.getElementById('error-msg').style.display = 'none';

  const body = new FormData();
  body.append('action',   'login');
  body.append('email',    document.getElementById('email').value);
  body.append('password', document.getElementById('password').value);

  try {
    const res  = await fetch('api/auth.php', { method:'POST', body });
    const data = await res.json();
    if (data.success) {
      window.location.href = 'dashboard.php';
    } else {
      document.getElementById('error-msg').textContent = data.message;
      document.getElementById('error-msg').style.display = 'flex';
      btn.textContent = 'Sign In →'; btn.disabled = false;
    }
  } catch(e) {
    document.getElementById('error-msg').textContent = 'Connection error. Is XAMPP running?';
    document.getElementById('error-msg').style.display = 'flex';
    btn.textContent = 'Sign In →'; btn.disabled = false;
  }
}

document.addEventListener('keydown', e => { if(e.key==='Enter') doLogin(); });
</script>
</body>
</html>
