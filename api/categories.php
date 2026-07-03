<?php
// api/categories.php
session_start();
require_once '../includes/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'get_all') {
    $rows = $conn->query("SELECT * FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'categories'=>$rows]);
    exit;
}

if ($action === 'add') {
    if ($_SESSION['user_role'] !== 'admin') {
        echo json_encode(['success'=>false,'message'=>'Admin only']); exit;
    }
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    if (!$name) { echo json_encode(['success'=>false,'message'=>'Name required']); exit; }
    $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?,?)");
    $stmt->bind_param('ss', $name, $desc);
    if ($stmt->execute()) {
        echo json_encode(['success'=>true,'id'=>$conn->insert_id]);
    } else {
        echo json_encode(['success'=>false,'message'=>'Category may already exist']);
    }
    $stmt->close();
    exit;
}

echo json_encode(['success'=>false,'message'=>'Unknown action']);
?>
