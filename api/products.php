<?php
session_start();
require_once '../includes/auth.php';
require_once '../includes/db.php';
header('Content-Type: application/json');

requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ── GET: products for sale (POS screen) ─────────────────
if ($method === 'GET' && $action === 'get_for_sale') {
    $sql = "SELECT p.id, p.name, p.price, p.stock_quantity, p.barcode,
                   c.name AS category,
                   u.name AS unit_name, p.unit_qty,
                   CASE WHEN p.unit_qty IS NOT NULL AND u.name IS NOT NULL
                        THEN CONCAT(p.name, ' ', TRIM(TRAILING '0' FROM TRIM(TRAILING '.' FROM p.unit_qty)), u.name)
                        ELSE p.name
                   END AS display_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN units u ON p.unit_id = u.id
            WHERE p.stock_quantity > 0
            ORDER BY c.name, p.name";
    $result   = $conn->query($sql);
    $products = $result->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'products'=>$products]);
    exit;
}

// ── GET: all products (management) ──────────────────────
if ($method === 'GET' && $action === 'get_all') {
    $search       = '%' . ($q = trim($_GET['search'] ?? '')) . '%';
    $category     = trim($_GET['category'] ?? '');
    $stock_filter = trim($_GET['stock_filter'] ?? '');

    $where   = ['1=1'];
    $params  = [];
    $types   = '';

    if ($q) { $where[] = 'p.name LIKE ?'; $params[] = $search; $types .= 's'; }
    if ($category) { $where[] = 'c.name = ?'; $params[] = $category; $types .= 's'; }
    if ($stock_filter === 'low')  $where[] = 'p.stock_quantity <= p.low_stock_alert AND p.stock_quantity > 0';
    if ($stock_filter === 'out')  $where[] = 'p.stock_quantity = 0';

    $sql = "SELECT p.*, c.name AS category_name,
                   u.name AS unit_name,
                   CASE WHEN p.unit_qty IS NOT NULL AND u.name IS NOT NULL
                        THEN CONCAT(p.name, ' ', TRIM(TRAILING '0' FROM TRIM(TRAILING '.' FROM p.unit_qty)), u.name)
                        ELSE p.name
                   END AS display_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN units u ON p.unit_id = u.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY c.name, p.name";

    if ($params) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } else {
        $products = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    echo json_encode(['success'=>true,'products'=>$products]);
    exit;
}

// ── POST: add product ────────────────────────────────────
if ($method === 'POST' && $action === 'add') {
    requireAdmin();

    $name            = trim($_POST['name']            ?? '');
    $category_id     = intval($_POST['category_id']   ?? 0);
    $price           = floatval($_POST['price']        ?? 0);
    $stock_quantity  = intval($_POST['stock_quantity'] ?? 0);
    $barcode         = trim($_POST['barcode']          ?? '') ?: null;
    $low_stock_alert = intval($_POST['low_stock_alert']?? 5);
    $unit_id         = intval($_POST['unit_id']        ?? 0) ?: null;
    $unit_qty        = $unit_id ? floatval($_POST['unit_qty'] ?? 0) : null;

    if (!$name)  { echo json_encode(['success'=>false,'message'=>'Product name required']); exit; }
    if (!$price) { echo json_encode(['success'=>false,'message'=>'Price required']); exit; }

    $stmt = $conn->prepare(
        "INSERT INTO products (category_id,name,barcode,price,stock_quantity,low_stock_alert,unit_id,unit_qty)
         VALUES (?,?,?,?,?,?,?,?)"
    );
    $stmt->bind_param('issdiiid', $category_id,$name,$barcode,$price,$stock_quantity,$low_stock_alert,$unit_id,$unit_qty);

    if ($stmt->execute()) {
        echo json_encode(['success'=>true,'id'=>$conn->insert_id]);
    } else {
        echo json_encode(['success'=>false,'message'=>$conn->error]);
    }
    $stmt->close();
    exit;
}

// ── POST: update product ─────────────────────────────────
if ($method === 'POST' && $action === 'update') {
    requireAdmin();

    $id              = intval($_POST['id']             ?? 0);
    $name            = trim($_POST['name']             ?? '');
    $category_id     = intval($_POST['category_id']    ?? 0);
    $price           = floatval($_POST['price']        ?? 0);
    $stock_quantity  = intval($_POST['stock_quantity'] ?? 0);
    $barcode         = trim($_POST['barcode']          ?? '') ?: null;
    $low_stock_alert = intval($_POST['low_stock_alert']?? 5);
    $unit_id         = intval($_POST['unit_id']        ?? 0) ?: null;
    $unit_qty        = $unit_id ? floatval($_POST['unit_qty'] ?? 0) : null;

    if (!$id || !$name) { echo json_encode(['success'=>false,'message'=>'Missing fields']); exit; }

    $stmt = $conn->prepare(
        "UPDATE products SET category_id=?,name=?,barcode=?,price=?,stock_quantity=?,
         low_stock_alert=?,unit_id=?,unit_qty=? WHERE id=?"
    );
    $stmt->bind_param('issdiiidi', $category_id,$name,$barcode,$price,$stock_quantity,$low_stock_alert,$unit_id,$unit_qty,$id);

    if ($stmt->execute()) {
        echo json_encode(['success'=>true]);
    } else {
        echo json_encode(['success'=>false,'message'=>$conn->error]);
    }
    $stmt->close();
    exit;
}

// ── POST: delete product ─────────────────────────────────
if ($method === 'POST' && $action === 'delete') {
    requireAdmin();
    $id = intval($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success'=>false,'message'=>'Invalid ID']); exit; }

    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) {
        echo json_encode(['success'=>true]);
    } else {
        echo json_encode(['success'=>false,'message'=>$conn->error]);
    }
    $stmt->close();
    exit;
}

echo json_encode(['success'=>false,'message'=>'Unknown action']);
?>
