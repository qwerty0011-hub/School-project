<?php
session_start();
require_once '../includes/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ── PROCESS SALE ─────────────────────────────────────────
// Handle both JSON body and POST
$rawInput = file_get_contents('php://input');
$jsonInput = json_decode($rawInput, true);
if ($jsonInput && isset($jsonInput['action'])) {
    $action = $jsonInput['action'];
}

if ($action === 'process') {
    $input          = $jsonInput ?? [];
    $items          = $input['items']          ?? [];
    $discount       = floatval($input['discount']       ?? 0);
    $amount_paid    = floatval($input['amount_paid']    ?? 0);
    $payment_method = $input['payment_method'] ?? 'cash';
    $user_id        = $_SESSION['user_id'];

    if (empty($items)) {
        echo json_encode(['success'=>false,'message'=>'No items in cart']); exit;
    }

    $total       = 0;
    $itemDetails = [];

    foreach ($items as $item) {
        $pid  = intval($item['product_id']);
        $qty  = intval($item['quantity']);
        $stmt = $conn->prepare("SELECT id, name, price, stock_quantity FROM products WHERE id=?");
        $stmt->bind_param('i', $pid);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$product) {
            echo json_encode(['success'=>false,'message'=>"Product ID $pid not found"]); exit;
        }
        if ($product['stock_quantity'] < $qty) {
            echo json_encode(['success'=>false,'message'=>"Insufficient stock for {$product['name']}"]); exit;
        }

        $subtotal      = $product['price'] * $qty;
        $total        += $subtotal;
        $itemDetails[] = ['product_id'=>$pid,'quantity'=>$qty,'unit_price'=>$product['price'],'subtotal'=>$subtotal];
    }

    $total_after = max(0, $total - $discount);
    $change      = max(0, $amount_paid - $total_after);

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare(
            "INSERT INTO sales (user_id, total_amount, discount, amount_paid, change_given, payment_method)
             VALUES (?,?,?,?,?,?)"
        );
        $stmt->bind_param('idddds', $user_id, $total_after, $discount, $amount_paid, $change, $payment_method);
        $stmt->execute();
        $sale_id = $conn->insert_id;
        $stmt->close();

        foreach ($itemDetails as $item) {
            $stmt = $conn->prepare(
                "INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, subtotal) VALUES (?,?,?,?,?)"
            );
            $stmt->bind_param('iiidd', $sale_id, $item['product_id'], $item['quantity'], $item['unit_price'], $item['subtotal']);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id=?");
            $stmt->bind_param('ii', $item['quantity'], $item['product_id']);
            $stmt->execute();
            $stmt->close();
        }

        $conn->commit();
        echo json_encode(['success'=>true,'sale_id'=>$sale_id,'total'=>$total_after,'change'=>$change]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success'=>false,'message'=>'Transaction failed: '.$e->getMessage()]);
    }
    exit;
}

// ── GET ALL SALES ────────────────────────────────────────
if ($action === 'get_all') {
    $limit  = intval($_GET['limit']  ?? 10);
    $offset = intval($_GET['offset'] ?? 0);
    $method = $_GET['method'] ?? '';
    $date   = $_GET['date']   ?? '';
    $search = $_GET['search'] ?? '';

    $sql    = "SELECT s.*, u.name AS cashier,
                (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.id) AS item_count
               FROM sales s
               LEFT JOIN users u ON s.user_id = u.id
               WHERE 1=1";
    $params = [];
    $types  = '';

    if ($method) { $sql .= " AND s.payment_method = ?"; $params[] = $method; $types .= 's'; }
    if ($date)   { $sql .= " AND DATE(s.created_at) = ?"; $params[] = $date;   $types .= 's'; }
    if ($search) { $sql .= " AND s.id LIKE ?"; $params[] = '%'.$search.'%'; $types .= 's'; }

    // Total count
    $countSql  = str_replace("s.*, u.name AS cashier,\n                (SELECT COUNT(*) FROM sale_items WHERE sale_id = s.id) AS item_count", "COUNT(*) AS total", $sql);
    $countStmt = $conn->prepare($countSql);
    if ($types) $countStmt->bind_param($types, ...$params);
    $countStmt->execute();
    $total = $countStmt->get_result()->fetch_assoc()['total'];
    $countStmt->close();

    $sql .= " ORDER BY s.created_at DESC LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types   .= 'ii';

    $stmt = $conn->prepare($sql);
    if ($types) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    echo json_encode(['success'=>true,'sales'=>$rows,'total'=>intval($total)]);
    exit;
}

// ── GET SALE DETAIL ──────────────────────────────────────
if ($action === 'get_detail') {
    $id = intval($_GET['id'] ?? 0);

    $stmt = $conn->prepare(
        "SELECT s.*, u.name AS cashier FROM sales s LEFT JOIN users u ON s.user_id=u.id WHERE s.id=?"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $sale = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$sale) { echo json_encode(['success'=>false,'message'=>'Sale not found']); exit; }

    $stmt = $conn->prepare(
        "SELECT si.*, p.name AS product_name FROM sale_items si
         JOIN products p ON si.product_id = p.id WHERE si.sale_id = ?"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    echo json_encode(['success'=>true,'sale'=>$sale,'items'=>$items]);
    exit;
}

echo json_encode(['success'=>false,'message'=>'Unknown action']);
?>
