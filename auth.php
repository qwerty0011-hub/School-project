<?php
session_start();
require_once '../includes/db.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

if ($action === 'login') {
    $email    = trim($_POST['email']    ?? '');n
    $password =      $_POST['password'] ?? '';

    if (!$email || !$password) {
        echo json_encode(['success'=>false,'message'=>'Email and password are required']);
        exit;
    }

    $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        echo json_encode(['success'=>false,'message'=>'Invalid email or password']);
        exit;
    }

    if (!password_verify($password, $user['password'])) {
        echo json_encode(['success'=>false,'message'=>'Invalid email or password']);
        exit;
    }

    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_role'] = $user['role'];

    echo json_encode(['success'=>true,'role'=>$user['role'],'name'=>$user['name']]);
    exit;
}

if ($action === 'logout') {
    session_destroy();
    echo json_encode(['success'=>true]);
    exit;
}

echo json_encode(['success'=>false,'message'=>'Unknown action']);
?>
