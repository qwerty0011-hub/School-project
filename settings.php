<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
requireLogin();
$pageTitle  = 'Settings';
$activePage = 'settings.php';
$user       = currentUser();
include 'includes/layout.php';
?>
  <div class="topbar">
    <div><div class="topbar-title">Settings</div><div class="topbar-sub">Manage system preferences</div></div>
  </div>
  <div class="content">
    <div id="alert-box" style="margin-bottom:16px"></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:24px">
      <button onclick="switchTab('store')"    id="tbtn-store"    class="tbtn active-tab">🏪 Store Info</button>
      <button onclick="switchTab('password')" id="tbtn-password" class="tbtn">🔒 Change Password</button>
      <?php if(isAdmin()): ?>
      <button onclick="switchTab('units')"    id="tbtn-units"    class="tbtn">📦 Units</button>
      <button onclick="switchTab('users')"    id="tbtn-users"    class="tbtn">👥 Manage Users</button>
      <?php endif; ?>
    </div>

    <!-- Store Info -->
    <div id="tab-store">
      <div class="card" style="max-width:600px">
        <div class="card-title" style="margin-bottom:20px">Store Information</div>
        <div class="form-group"><label class="form-label">Store Name</label><input class="form-input" id="store-name" value="Ken MiniMart"></div>
        <div class="form-group"><label class="form-label">Address</label><input class="form-input" id="store-address" value="Mombasa, Kenya"></div>
        <div class="form-group"><label class="form-label">Phone</label><input class="form-input" id="store-phone" value="+254 797 865 801"></div>
        <div class="form-group"><label class="form-label">Receipt Footer</label><input class="form-input" id="store-footer" value="Thank you for shopping with us!"></div>
        <div class="form-group">
          <label class="form-label">Currency</label>
          <select class="form-select" id="store-currency">
            <option value="KSh" selected>KSh — Kenyan Shilling</option>
            <option value="UGX">UGX — Ugandan Shilling</option>
            <option value="TZS">TZS — Tanzanian Shilling</option>
            <option value="USD">USD — US Dollar</option>
          </select>
        </div>
        <button class="btn btn-primary" onclick="saveStore()">Save Settings</button>
      </div>
    </div>

    <!-- Change Password -->
    <div id="tab-password" style="display:none">
      <div class="card" style="max-width:480px">
        <div class="card-title" style="margin-bottom:20px">Change Password</div>

        <?php if(!isAdmin()): ?>
        <div class="alert alert-danger" style="margin-bottom:20px;flex-direction:column;align-items:flex-start;gap:8px">
          <div style="font-weight:700;font-size:14px">🔒 Admin Access Only</div>
          <div style="font-size:13px">Only an administrator can change passwords. Please contact your admin if you need your password changed.</div>
          <button class="btn btn-warning btn-sm" style="margin-top:4px;background:var(--warning);color:#fff;border:none" onclick="notifyAdmin()">
            📨 Send Request to Admin
          </button>
        </div>
        <div style="opacity:0.4;pointer-events:none;user-select:none">
        <?php endif; ?>

        <div style="background:var(--bg3);border-radius:8px;padding:14px;margin-bottom:20px;font-size:13px;color:var(--text2)">
          Logged in as: <strong style="color:var(--text)"><?= htmlspecialchars($user['name']) ?></strong>
          <span class="badge badge-blue" style="margin-left:8px"><?= ucfirst($user['role']) ?></span>
        </div>
        <div class="form-group"><label class="form-label">Current Password</label><input class="form-input" type="password" id="current-pass" placeholder="Enter current password"></div>
        <div class="form-group"><label class="form-label">New Password</label><input class="form-input" type="password" id="new-pass" placeholder="At least 6 characters"></div>
        <div class="form-group"><label class="form-label">Confirm New Password</label><input class="form-input" type="password" id="confirm-pass" placeholder="Repeat new password"></div>
        <button class="btn btn-primary" onclick="changePassword()">Update Password</button>

        <?php if(!isAdmin()): ?>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if(isAdmin()): ?>
    <!-- ── Units ── -->
    <div id="tab-units" style="display:none">
      <div style="display:grid;grid-template-columns:320px 1fr;gap:20px;align-items:start">

        <!-- Add unit form -->
        <div class="card">
          <div class="card-title" style="margin-bottom:16px">Add New Unit</div>
          <div class="form-group">
            <label class="form-label">Unit Name</label>
            <input class="form-input" id="new-unit-name" placeholder="e.g. kg, litres, pcs, packets…" maxlength="50">
            <div style="font-size:11px;color:var(--text3);margin-top:5px">Enter a short label. It will appear after the product quantity, e.g. "Unga 2<strong>kg</strong>".</div>
          </div>
          <button class="btn btn-primary w-full" onclick="addUnit()">+ Add Unit</button>

          <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border)">
            <div style="font-size:12px;font-weight:600;color:var(--text3);margin-bottom:10px;text-transform:uppercase;letter-spacing:.5px">Common Units</div>
            <div style="display:flex;flex-wrap:wrap;gap:6px" id="quick-units">
              <?php
              $common = ['kg','g','mg','litres','ml','pcs','packets','dozen','carton','box','bundle','pair','roll','bag','tin'];
              foreach($common as $u): ?>
              <button class="btn btn-ghost btn-sm" onclick="quickAdd('<?= $u ?>')" style="font-size:11px;padding:4px 10px"><?= $u ?></button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- Units list -->
        <div class="card">
          <div class="section-header mb-4">
            <div class="section-title">All Units <span id="units-count" style="font-size:13px;color:var(--text3);font-weight:400"></span></div>
          </div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>#</th><th>Unit Name</th><th>Added On</th><th>Action</th></tr></thead>
              <tbody id="units-tbody">
                <tr><td colspan="4" style="text-align:center;color:var(--text3);padding:24px">Loading…</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- Users -->
    <div id="tab-users" style="display:none">
      <div class="card">
        <div class="section-header mb-4">
          <div class="section-title">System Users</div>
          <button class="btn btn-primary" onclick="openAddUser()">+ Add User</button>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Created</th><th>Actions</th></tr></thead>
            <tbody id="users-tbody"><tr><td colspan="6" style="text-align:center;color:var(--text3);padding:24px">Loading…</td></tr></tbody>
          </table>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>

<!-- Add/Edit User Modal -->
<div class="modal-overlay" id="user-modal">
  <div class="modal" style="max-width:460px">
    <div class="modal-title" id="user-modal-title">Add New User</div>
    <div class="form-group"><label class="form-label">Full Name</label><input class="form-input" id="u-name" placeholder="e.g. Jane Cashier"></div>
    <div class="form-group"><label class="form-label">Email Address</label><input class="form-input" type="email" id="u-email" placeholder="jane@shoppos.com"></div>
    <div class="form-group">
      <label class="form-label">Role</label>
      <select class="form-select" id="u-role"><option value="cashier">Cashier</option><option value="admin">Admin</option></select>
    </div>
    <div class="form-group" id="u-pass-group">
      <label class="form-label">Password <span id="u-pass-hint" style="color:var(--text3);font-size:11px">(required for new users)</span></label>
      <input class="form-input" type="password" id="u-password" placeholder="At least 6 characters">
    </div>
    <div class="flex gap-2" style="margin-top:8px">
      <button class="btn btn-ghost w-full" onclick="closeUserModal()">Cancel</button>
      <button class="btn btn-primary w-full" id="u-save-btn" onclick="saveUser()">Add User</button>
    </div>
  </div>
</div>

<!-- Delete User Confirm -->
<div class="modal-overlay" id="delete-user-modal">
  <div class="modal" style="max-width:400px;text-align:center">
    <div style="font-size:36px;margin-bottom:12px">👤</div>
    <div class="modal-title">Remove User?</div>
    <p style="color:var(--text3);margin-bottom:24px;font-size:14px">Remove <strong id="delete-user-name" style="color:var(--text)"></strong>? They will no longer be able to log in.</p>
    <div class="flex gap-2">
      <button class="btn btn-ghost w-full" onclick="document.getElementById('delete-user-modal').classList.remove('open')">Cancel</button>
      <button class="btn btn-danger w-full" onclick="confirmDeleteUser()">Remove</button>
    </div>
  </div>
</div>

<!-- Delete Unit Confirm -->
<div class="modal-overlay" id="delete-unit-modal">
  <div class="modal" style="max-width:400px;text-align:center">
    <div style="font-size:36px;margin-bottom:12px">📦</div>
    <div class="modal-title">Delete Unit?</div>
    <p style="color:var(--text3);margin-bottom:8px;font-size:14px">Delete <strong id="delete-unit-name" style="color:var(--text)"></strong>?</p>
    <p style="color:var(--text3);margin-bottom:24px;font-size:13px">Products using this unit will keep their quantity number but lose the unit label.</p>
    <div class="flex gap-2">
      <button class="btn btn-ghost w-full" onclick="document.getElementById('delete-unit-modal').classList.remove('open')">Cancel</button>
      <button class="btn btn-danger w-full" onclick="confirmDeleteUnit()">Delete</button>
    </div>
  </div>
</div>

<style>
.tbtn{padding:9px 18px;border-radius:8px;font-size:13px;font-weight:600;border:1px solid var(--border2);background:var(--bg3);color:var(--text2);cursor:pointer;transition:all .15s;font-family:'DM Sans',sans-serif}
.tbtn:hover{background:var(--bg2);color:var(--text)}
.tbtn.active-tab{background:var(--primary);border-color:var(--primary);color:#fff}
</style>

<script>
let editUserId=null, deleteUserId=null, deleteUnitId=null;

function switchTab(name) {
  ['store','password','units','users'].forEach(t=>{
    const el=document.getElementById('tab-'+t), btn=document.getElementById('tbtn-'+t);
    if(el)  el.style.display  = t===name ? 'block' : 'none';
    if(btn) btn.classList.toggle('active-tab', t===name);
  });
  if(name==='users') loadUsers();
  if(name==='units') loadUnits();
}

// ── Store ────────────────────────────────────────────────
function saveStore() {
  localStorage.setItem('shoppos_store', JSON.stringify({
    name:     document.getElementById('store-name').value,
    address:  document.getElementById('store-address').value,
    phone:    document.getElementById('store-phone').value,
    footer:   document.getElementById('store-footer').value,
    currency: document.getElementById('store-currency').value
  }));
  showAlert('✓ Store settings saved!', 'success');
}
function loadStore() {
  const s = JSON.parse(localStorage.getItem('shoppos_store') || '{}');
  if(s.name)     document.getElementById('store-name').value     = s.name;
  if(s.address)  document.getElementById('store-address').value  = s.address;
  if(s.phone)    document.getElementById('store-phone').value    = s.phone;
  if(s.footer)   document.getElementById('store-footer').value   = s.footer;
  if(s.currency) document.getElementById('store-currency').value = s.currency;
}

// ── Password ─────────────────────────────────────────────
async function notifyAdmin() {
  const btn = event.target;
  btn.disabled = true; btn.textContent = 'Sending…';
  const body = new FormData();
  body.append('action',  'notify_admin');
  body.append('message', '<?= htmlspecialchars($user['name']) ?> (<?= $user['role'] ?>) attempted to change their password and is requesting admin assistance.');
  const res  = await fetch('api/users.php', { method:'POST', body });
  const data = await res.json();
  if(data.success) { btn.textContent='✓ Request Sent!'; btn.style.background='var(--success)'; showAlert('✓ Your request has been sent to the admin.','success'); }
  else { btn.disabled=false; btn.textContent='📨 Send Request to Admin'; showAlert('Failed: '+data.message,'danger'); }
}

async function changePassword() {
  const current = document.getElementById('current-pass').value;
  const newPass = document.getElementById('new-pass').value;
  const confirm = document.getElementById('confirm-pass').value;
  if(!current||!newPass||!confirm) { showAlert('All fields are required','danger'); return; }
  if(newPass.length<6) { showAlert('New password must be at least 6 characters','danger'); return; }
  if(newPass!==confirm) { showAlert('Passwords do not match','danger'); return; }
  const body=new FormData();
  body.append('action','change_password');
  body.append('current_password',current);
  body.append('new_password',newPass);
  const res=await fetch('api/users.php',{method:'POST',body});
  const data=await res.json();
  if(data.success){
    showAlert('✓ Password changed successfully!','success');
    ['current-pass','new-pass','confirm-pass'].forEach(id=>document.getElementById(id).value='');
  } else { showAlert('Error: '+data.message,'danger'); }
}

// ── Units ────────────────────────────────────────────────
async function loadUnits() {
  const res  = await fetch('api/units.php?action=get_all');
  const data = await res.json();
  if(!data.success) { showAlert('Failed to load units','danger'); return; }

  document.getElementById('units-count').textContent = `(${data.units.length})`;

  if(!data.units.length) {
    document.getElementById('units-tbody').innerHTML =
      '<tr><td colspan="4" style="text-align:center;color:var(--text3);padding:24px">No units yet. Add one on the left.</td></tr>';
    return;
  }

  document.getElementById('units-tbody').innerHTML = data.units.map((u,i) => `
    <tr>
      <td class="text-mono text-sm">${i+1}</td>
      <td><span style="font-weight:600;color:var(--primary);font-family:'DM Mono',monospace;font-size:15px">${u.name}</span></td>
      <td class="text-muted text-sm">${new Date(u.created_at).toLocaleDateString('en-KE')}</td>
      <td><button class="btn btn-danger btn-sm" onclick="deleteUnit(${u.id},'${u.name.replace(/'/g,"\\'")}')">Delete</button></td>
    </tr>`).join('');
}

async function addUnit(name = null) {
  const unitName = name || document.getElementById('new-unit-name').value.trim();
  if(!unitName) { showAlert('Enter a unit name','danger'); return; }

  const body = new FormData();
  body.append('action', 'add');
  body.append('name', unitName);

  const res  = await fetch('api/units.php', { method:'POST', body });
  const data = await res.json();

  if(data.success) {
    document.getElementById('new-unit-name').value = '';
    showAlert(`✓ Unit "${unitName}" added!`, 'success');
    loadUnits();
  } else {
    showAlert('Error: ' + data.message, 'danger');
  }
}

function quickAdd(name) { addUnit(name); }

function deleteUnit(id, name) {
  deleteUnitId = id;
  document.getElementById('delete-unit-name').textContent = name;
  document.getElementById('delete-unit-modal').classList.add('open');
}

async function confirmDeleteUnit() {
  const body = new FormData();
  body.append('action', 'delete');
  body.append('id', deleteUnitId);
  const res  = await fetch('api/units.php', { method:'POST', body });
  const data = await res.json();
  document.getElementById('delete-unit-modal').classList.remove('open');
  if(data.success) { showAlert('✓ Unit deleted','success'); loadUnits(); }
  else { showAlert('Error: '+data.message,'danger'); }
}

// Allow Enter key on unit input
document.addEventListener('DOMContentLoaded', () => {
  const inp = document.getElementById('new-unit-name');
  if(inp) inp.addEventListener('keydown', e => { if(e.key==='Enter') addUnit(); });
});

// ── Users ────────────────────────────────────────────────
async function loadUsers() {
  const res=await fetch('api/users.php?action=get_all');
  const text=await res.text();
  let data;
  try{data=JSON.parse(text);}catch(e){
    document.getElementById('users-tbody').innerHTML='<tr><td colspan="6" style="color:var(--danger);padding:16px;font-size:12px">'+text.substring(0,300)+'</td></tr>';return;
  }
  if(!data.success){showAlert('Error: '+data.message,'danger');return;}
  const me=<?= $_SESSION['user_id'] ?? 0 ?>;
  document.getElementById('users-tbody').innerHTML=data.users.map((u,i)=>`
    <tr>
      <td class="text-mono text-sm">${i+1}</td>
      <td style="font-weight:600;color:var(--text)">${u.name}</td>
      <td style="color:var(--text2)">${u.email}</td>
      <td><span class="badge ${u.role==='admin'?'badge-warning':'badge-blue'}">${u.role.charAt(0).toUpperCase()+u.role.slice(1)}</span></td>
      <td class="text-muted text-sm">${new Date(u.created_at).toLocaleDateString('en-KE')}</td>
      <td><div class="flex gap-2">
        <button class="btn btn-ghost btn-sm" onclick="editUser(${u.id},\`${u.name}\`,\`${u.email}\`,\`${u.role}\`)">Edit</button>
        ${u.id!=me?`<button class="btn btn-danger btn-sm" onclick="deleteUser(${u.id},\`${u.name}\`)">Remove</button>`:'<span class="text-sm text-muted">You</span>'}
      </div></td>
    </tr>`).join('');
}

function openAddUser(){
  editUserId=null;
  document.getElementById('user-modal-title').textContent='Add New User';
  document.getElementById('u-save-btn').textContent='Add User';
  document.getElementById('u-name').value='';
  document.getElementById('u-email').value='';
  document.getElementById('u-role').value='cashier';
  document.getElementById('u-password').value='';
  document.getElementById('u-pass-hint').textContent='(required for new users)';
  document.getElementById('user-modal').classList.add('open');
}
function editUser(id,name,email,role){
  editUserId=id;
  document.getElementById('user-modal-title').textContent='Edit User';
  document.getElementById('u-save-btn').textContent='Update User';
  document.getElementById('u-name').value=name;
  document.getElementById('u-email').value=email;
  document.getElementById('u-role').value=role;
  document.getElementById('u-password').value='';
  document.getElementById('u-pass-hint').textContent='(leave blank to keep current)';
  document.getElementById('user-modal').classList.add('open');
}
function closeUserModal(){document.getElementById('user-modal').classList.remove('open');}

async function saveUser(){
  const name=document.getElementById('u-name').value.trim();
  const email=document.getElementById('u-email').value.trim();
  const role=document.getElementById('u-role').value;
  const password=document.getElementById('u-password').value;
  if(!name||!email){showAlert('Name and email are required','danger');return;}
  if(!editUserId&&!password){showAlert('Password is required for new users','danger');return;}
  if(password&&password.length<6){showAlert('Password must be at least 6 characters','danger');return;}
  const body=new FormData();
  body.append('action',editUserId?'update':'add');
  if(editUserId) body.append('id',editUserId);
  body.append('name',name);body.append('email',email);body.append('role',role);
  if(password) body.append('password',password);
  const btn=document.getElementById('u-save-btn');
  btn.disabled=true;btn.textContent='Saving…';
  const res=await fetch('api/users.php',{method:'POST',body});
  const data=await res.json();
  btn.disabled=false;btn.textContent=editUserId?'Update User':'Add User';
  if(data.success){closeUserModal();showAlert(editUserId?'✓ User updated':'✓ User added','success');loadUsers();}
  else{showAlert('Error: '+data.message,'danger');}
}

function deleteUser(id,name){
  deleteUserId=id;
  document.getElementById('delete-user-name').textContent=name;
  document.getElementById('delete-user-modal').classList.add('open');
}
async function confirmDeleteUser(){
  const body=new FormData();
  body.append('action','delete');body.append('id',deleteUserId);
  const res=await fetch('api/users.php',{method:'POST',body});
  const data=await res.json();
  document.getElementById('delete-user-modal').classList.remove('open');
  if(data.success){showAlert('✓ User removed','success');loadUsers();}
  else{showAlert('Error: '+data.message,'danger');}
}

function showAlert(msg,type){
  const box=document.getElementById('alert-box');
  box.innerHTML=`<div class="alert alert-${type}">${msg}</div>`;
  setTimeout(()=>box.innerHTML='',4000);
}

loadStore();
</script>
<?php include 'includes/footer.php'; ?>
