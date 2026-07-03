<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/db.php';
header('Content-Type: application/json');

requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ── GET: list all units ──────────────────────────────────
if ($method === 'GET' && $action === 'get_all') {
    $result = $conn->query("SELECT * FROM units ORDER BY name ASC");
    $units  = $result->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success' => true, 'units' => $units]);
    exit;
}

// ── POST: add unit (admin only) ──────────────────────────
if ($method === 'POST' && $action === 'add') {
    requireAdmin();
    $name = trim($_POST['name'] ?? '');
    if (!$name) { echo json_encode(['success'=>false,'message'=>'Unit name is required']); exit; }

    $stmt = $conn->prepare("INSERT INTO units (name) VALUES (?)");
    $stmt->bind_param('s', $name);
    if ($stmt->execute()) {
        echo json_encode(['success'=>true, 'id'=>$conn->insert_id]);
    } else {
        $err = $conn->error;
        echo json_encode(['success'=>false,'message'=> strpos($err,'Duplicate')!==false ? "Unit '$name' already exists" : $err]);
    }
    $stmt->close();
    exit;
}

// ── POST: delete unit (admin only) ──────────────────────
if ($method === 'POST' && $action === 'delete') {
    requireAdmin();
    $id = intval($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success'=>false,'message'=>'Invalid ID']); exit; }

    $stmt = $conn->prepare("DELETE FROM units WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    echo json_encode(['success'=>true]);
    $stmt->close();
    exit;
}

echo json_encode(['success'=>false,'message'=>'Unknown action']);
?>
