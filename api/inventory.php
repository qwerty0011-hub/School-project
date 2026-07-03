<?php
session_start();
require_once '../includes/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ── GET STOCK OVERVIEW ───────────────────────────────────
if ($action === 'get_all') {
    $filter = $_GET['filter'] ?? 'all';
    $search = '%' . ($conn->real_escape_string($_GET['search'] ?? '')) . '%';

    $sql    = "SELECT p.id, p.name, p.stock_quantity, p.low_stock_alert, c.name AS category
               FROM products p
               LEFT JOIN categories c ON p.category_id = c.id
               WHERE p.name LIKE ?";
    $params = [$search];
    $types  = 's';

    if ($filter === 'low') {
        $sql .= " AND p.stock_quantity <= p.low_stock_alert AND p.stock_quantity > 0";
    } elseif ($filter === 'out') {
        $sql .= " AND p.stock_quantity = 0";
    }

    $sql .= " ORDER BY p.stock_quantity ASC, p.name ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Summary counts (always from full table, not filtered)
    $counts = $conn->query(
        "SELECT
            COALESCE(SUM(stock_quantity), 0)  AS total_units,
            SUM(CASE WHEN stock_quantity <= low_stock_alert AND stock_quantity > 0 THEN 1 ELSE 0 END) AS low_count,
            SUM(CASE WHEN stock_quantity = 0 THEN 1 ELSE 0 END) AS out_count
         FROM products"
    )->fetch_assoc();

    echo json_encode(['success'=>true, 'products'=>$rows, 'counts'=>$counts]);
    exit;
}

// ── RESTOCK ──────────────────────────────────────────────
if ($action === 'restock') {
    if ($_SESSION['user_role'] !== 'admin') {
        echo json_encode(['success'=>false,'message'=>'Admin only']); exit;
    }

    $product_id = intval($_POST['product_id'] ?? 0);
    $qty        = intval($_POST['quantity']   ?? 0);

    if (!$product_id || $qty < 1) {
        echo json_encode(['success'=>false,'message'=>'Invalid product or quantity']); exit;
    }

    $stmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?");
    $stmt->bind_param('ii', $qty, $product_id);

    if ($stmt->execute()) {
        $s = $conn->prepare("SELECT stock_quantity FROM products WHERE id = ?");
        $s->bind_param('i', $product_id);
        $s->execute();
        $new = $s->get_result()->fetch_assoc();
        $s->close();
        echo json_encode(['success'=>true, 'new_stock'=>$new['stock_quantity']]);
    } else {
        echo json_encode(['success'=>false,'message'=>$conn->error]);
    }
    $stmt->close();
    exit;
}

echo json_encode(['success'=>false,'message'=>'Unknown action']);
?>
