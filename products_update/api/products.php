<?php
session_start();
require_once '../includes/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ── GET ALL ──────────────────────────────────────────────
if ($action === 'get_all') {
    $search       = '%' . ($conn->real_escape_string($_GET['search'] ?? '')) . '%';
    $cat          = $_GET['category']     ?? '';
    $stock_filter = $_GET['stock_filter'] ?? '';

    $sql    = "SELECT p.*, c.name AS category_name
               FROM products p
               LEFT JOIN categories c ON p.category_id = c.id
               WHERE p.name LIKE ?";
    $params = [$search];
    $types  = 's';

    if ($cat) {
        $sql    .= " AND c.name = ?";
        $params[] = $cat;
        $types   .= 's';
    }
    if ($stock_filter === 'low') {
        $sql .= " AND p.stock_quantity <= p.low_stock_alert AND p.stock_quantity > 0";
    } elseif ($stock_filter === 'out') {
        $sql .= " AND p.stock_quantity = 0";
    }

    $sql .= " ORDER BY c.name, p.name ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    echo json_encode(['success'=>true,'products'=>$rows]);
    exit;
}

// ── GET FOR SALE (in-stock only) ─────────────────────────
if ($action === 'get_for_sale') {
    $stmt = $conn->prepare(
        "SELECT p.id, p.name, p.price, p.stock_quantity, c.name AS category
         FROM products p
         LEFT JOIN categories c ON p.category_id = c.id
         WHERE p.stock_quantity > 0
         ORDER BY c.name, p.name"
    );
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    echo json_encode(['success'=>true,'products'=>$rows]);
    exit;
}

// ── ADD ──────────────────────────────────────────────────
if ($action === 'add') {
    if ($_SESSION['user_role'] !== 'admin') {
        echo json_encode(['success'=>false,'message'=>'Admin only']); exit;
    }
    $name    = trim($_POST['name']           ?? '');
    $cat_id  = intval($_POST['category_id']  ?? 0);
    $price   = floatval($_POST['price']      ?? 0);
    $stock   = intval($_POST['stock_quantity']  ?? 0);
    $barcode = trim($_POST['barcode']        ?? '') ?: null;
    $alert   = intval($_POST['low_stock_alert'] ?? 5);

    if (!$name || !$price || !$cat_id) {
        echo json_encode(['success'=>false,'message'=>'Name, price and category are required']); exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO products (category_id, name, barcode, price, stock_quantity, low_stock_alert)
         VALUES (?,?,?,?,?,?)"
    );
    $stmt->bind_param('issdii', $cat_id, $name, $barcode, $price, $stock, $alert);
    if ($stmt->execute()) {
        echo json_encode(['success'=>true,'id'=>$conn->insert_id]);
    } else {
        echo json_encode(['success'=>false,'message'=>$conn->error]);
    }
    $stmt->close();
    exit;
}

// ── UPDATE ───────────────────────────────────────────────
if ($action === 'update') {
    if ($_SESSION['user_role'] !== 'admin') {
        echo json_encode(['success'=>false,'message'=>'Admin only']); exit;
    }
    $id      = intval($_POST['id']              ?? 0);
    $name    = trim($_POST['name']              ?? '');
    $cat_id  = intval($_POST['category_id']     ?? 0);
    $price   = floatval($_POST['price']         ?? 0);
    $stock   = intval($_POST['stock_quantity']  ?? 0);
    $barcode = trim($_POST['barcode']           ?? '') ?: null;
    $alert   = intval($_POST['low_stock_alert'] ?? 5);

    $stmt = $conn->prepare(
        "UPDATE products SET category_id=?, name=?, barcode=?, price=?, stock_quantity=?, low_stock_alert=?
         WHERE id=?"
    );
    $stmt->bind_param('issdiii', $cat_id, $name, $barcode, $price, $stock, $alert, $id);
    if ($stmt->execute()) {
        echo json_encode(['success'=>true]);
    } else {
        echo json_encode(['success'=>false,'message'=>$conn->error]);
    }
    $stmt->close();
    exit;
}

// ── DELETE ───────────────────────────────────────────────
if ($action === 'delete') {
    if ($_SESSION['user_role'] !== 'admin') {
        echo json_encode(['success'=>false,'message'=>'Admin only']); exit;
    }
    $id   = intval($_POST['id'] ?? 0);
    $stmt = $conn->prepare("DELETE FROM products WHERE id=?");
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) {
        echo json_encode(['success'=>true]);
    } else {
        echo json_encode(['success'=>false,'message'=>'Cannot delete — product may be linked to existing sales']);
    }
    $stmt->close();
    exit;
}

echo json_encode(['success'=>false,'message'=>'Unknown action']);
?>
