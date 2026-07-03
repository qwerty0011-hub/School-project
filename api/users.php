<?php
session_start();
require_once '../includes/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ── GET ALL USERS ────────────────────────────────────────
if ($action === 'get_all') {
    if ($_SESSION['user_role'] !== 'admin') { echo json_encode(['success'=>false,'message'=>'Admin only']); exit; }
    $rows = $conn->query("SELECT id, name, email, role, created_at FROM users ORDER BY created_at ASC")->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'users'=>$rows]);
    exit;
}

// ── ADD USER ─────────────────────────────────────────────
if ($action === 'add') {
    if ($_SESSION['user_role'] !== 'admin') { echo json_encode(['success'=>false,'message'=>'Admin only']); exit; }
    $name=trim($_POST['name']??''); $email=trim($_POST['email']??''); $role=$_POST['role']??'cashier'; $password=$_POST['password']??'';
    if (!$name||!$email||!$password) { echo json_encode(['success'=>false,'message'=>'Name, email and password required']); exit; }
    $hash=password_hash($password,PASSWORD_DEFAULT);
    $stmt=$conn->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)");
    $stmt->bind_param('ssss',$name,$email,$hash,$role);
    echo $stmt->execute() ? json_encode(['success'=>true,'id'=>$conn->insert_id]) : json_encode(['success'=>false,'message'=>'Email may already exist']);
    $stmt->close(); exit;
}

// ── UPDATE USER ──────────────────────────────────────────
if ($action === 'update') {
    if ($_SESSION['user_role'] !== 'admin') { echo json_encode(['success'=>false,'message'=>'Admin only']); exit; }
    $id=intval($_POST['id']??0); $name=trim($_POST['name']??''); $email=trim($_POST['email']??''); $role=$_POST['role']??'cashier'; $password=$_POST['password']??'';
    if (!$name||!$email) { echo json_encode(['success'=>false,'message'=>'Name and email required']); exit; }
    if ($password) {
        $hash=password_hash($password,PASSWORD_DEFAULT);
        $stmt=$conn->prepare("UPDATE users SET name=?,email=?,role=?,password=? WHERE id=?");
        $stmt->bind_param('ssssi',$name,$email,$role,$hash,$id);
    } else {
        $stmt=$conn->prepare("UPDATE users SET name=?,email=?,role=? WHERE id=?");
        $stmt->bind_param('sssi',$name,$email,$role,$id);
    }
    echo $stmt->execute() ? json_encode(['success'=>true]) : json_encode(['success'=>false,'message'=>$conn->error]);
    $stmt->close(); exit;
}

// ── DELETE USER ──────────────────────────────────────────
if ($action === 'delete') {
    if ($_SESSION['user_role'] !== 'admin') { echo json_encode(['success'=>false,'message'=>'Admin only']); exit; }
    $id=intval($_POST['id']??0);
    if ($id===intval($_SESSION['user_id'])) { echo json_encode(['success'=>false,'message'=>'Cannot delete your own account']); exit; }
    $stmt=$conn->prepare("DELETE FROM users WHERE id=?");
    $stmt->bind_param('i',$id);
    echo $stmt->execute() ? json_encode(['success'=>true]) : json_encode(['success'=>false,'message'=>$conn->error]);
    $stmt->close(); exit;
}

// ── CHANGE PASSWORD ──────────────────────────────────────
if ($action === 'change_password') {
    if ($_SESSION['user_role'] !== 'admin') { echo json_encode(['success'=>false,'message'=>'Only admins can change passwords']); exit; }
    $current=$_POST['current_password']??''; $new_pass=$_POST['new_password']??''; $uid=$_SESSION['user_id'];
    if (!$current||!$new_pass) { echo json_encode(['success'=>false,'message'=>'Both passwords required']); exit; }
    if (strlen($new_pass)<6)   { echo json_encode(['success'=>false,'message'=>'Password must be at least 6 characters']); exit; }
    $stmt=$conn->prepare("SELECT password FROM users WHERE id=?");
    $stmt->bind_param('i',$uid); $stmt->execute();
    $row=$stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$row||!password_verify($current,$row['password'])) { echo json_encode(['success'=>false,'message'=>'Current password is incorrect']); exit; }
    $hash=password_hash($new_pass,PASSWORD_DEFAULT);
    $stmt=$conn->prepare("UPDATE users SET password=? WHERE id=?");
    $stmt->bind_param('si',$hash,$uid);
    echo $stmt->execute() ? json_encode(['success'=>true]) : json_encode(['success'=>false,'message'=>$conn->error]);
    $stmt->close(); exit;
}

// ── NOTIFY ADMIN ─────────────────────────────────────────
if ($action === 'notify_admin') {
    $message   = trim($_POST['message'] ?? '');
    $from_name = $_SESSION['user_name'] ?? 'Unknown';
    $uid       = $_SESSION['user_id'];

    if (!$message) { echo json_encode(['success'=>false,'message'=>'No message provided']); exit; }

    $conn->query("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        from_user_id INT,
        from_name VARCHAR(100),
        message TEXT,
        is_read TINYINT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $stmt=$conn->prepare("INSERT INTO notifications (from_user_id, from_name, message) VALUES (?,?,?)");
    $stmt->bind_param('iss',$uid,$from_name,$message);
    echo $stmt->execute() ? json_encode(['success'=>true]) : json_encode(['success'=>false,'message'=>$conn->error]);
    $stmt->close(); exit;
}

// ── GET NOTIFICATIONS (admin only) ───────────────────────
if ($action === 'get_notifications') {
    if ($_SESSION['user_role'] !== 'admin') { echo json_encode(['success'=>false,'message'=>'Admin only']); exit; }

    $conn->query("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        from_user_id INT,
        from_name VARCHAR(100),
        message TEXT,
        is_read TINYINT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $rows = $conn->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'notifications'=>$rows]);
    exit;
}

// ── GET UNREAD COUNT ─────────────────────────────────────
if ($action === 'get_unread_count') {
    if ($_SESSION['user_role'] !== 'admin') { echo json_encode(['success'=>true,'count'=>0]); exit; }
    $conn->query("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        from_user_id INT,
        from_name VARCHAR(100),
        message TEXT,
        is_read TINYINT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $r   = $conn->query("SELECT COUNT(*) AS cnt FROM notifications WHERE is_read=0");
    $cnt = $r ? intval($r->fetch_assoc()['cnt']) : 0;
    echo json_encode(['success'=>true,'count'=>$cnt]);
    exit;
}

// ── MARK ONE READ ────────────────────────────────────────
if ($action === 'mark_read') {
    if ($_SESSION['user_role'] !== 'admin') { echo json_encode(['success'=>false,'message'=>'Admin only']); exit; }
    $id   = intval($_POST['id'] ?? 0);
    $conn->query("UPDATE notifications SET is_read=1 WHERE id=$id");
    $r    = $conn->query("SELECT COUNT(*) AS cnt FROM notifications WHERE is_read=0");
    $cnt  = $r ? intval($r->fetch_assoc()['cnt']) : 0;
    echo json_encode(['success'=>true,'unread_count'=>$cnt]);
    exit;
}

// ── MARK ALL READ ────────────────────────────────────────
if ($action === 'mark_all_read') {
    if ($_SESSION['user_role'] !== 'admin') { echo json_encode(['success'=>false,'message'=>'Admin only']); exit; }
    $conn->query("UPDATE notifications SET is_read=1");
    echo json_encode(['success'=>true]);
    exit;
}

echo json_encode(['success'=>false,'message'=>'Unknown action']);
?>
