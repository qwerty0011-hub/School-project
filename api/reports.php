<?php
session_start();
require_once '../includes/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit;
}

$action = $_GET['action'] ?? '';
$days   = intval($_GET['days'] ?? 7);

if ($action === 'dashboard') {
    $today = $conn->query("SELECT COUNT(*) AS txns, COALESCE(SUM(total_amount),0) AS revenue FROM sales WHERE DATE(created_at)=CURDATE()")->fetch_assoc();
    $stock = $conn->query("SELECT COALESCE(SUM(stock_quantity),0) AS total_units, SUM(CASE WHEN stock_quantity<=low_stock_alert AND stock_quantity>0 THEN 1 ELSE 0 END) AS low_count FROM products")->fetch_assoc();
    $recent = $conn->query("SELECT s.id,s.total_amount,s.payment_method,s.created_at,u.name AS cashier,(SELECT COUNT(*) FROM sale_items WHERE sale_id=s.id) AS item_count FROM sales s LEFT JOIN users u ON s.user_id=u.id ORDER BY s.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
    $low = $conn->query("SELECT name,stock_quantity,low_stock_alert FROM products WHERE stock_quantity<=low_stock_alert ORDER BY stock_quantity ASC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'today'=>$today,'stock'=>$stock,'recent'=>$recent,'low'=>$low]);
    exit;
}

if ($action === 'revenue_chart') {
    $rows = $conn->query("SELECT DATE(created_at) AS day, COUNT(*) AS txns, COALESCE(SUM(total_amount),0) AS revenue FROM sales WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL $days DAY) GROUP BY DATE(created_at) ORDER BY day ASC")->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'data'=>$rows]);
    exit;
}

if ($action === 'top_products') {
    $rows = $conn->query("SELECT p.name, SUM(si.quantity) AS units_sold, SUM(si.subtotal) AS revenue FROM sale_items si JOIN products p ON si.product_id=p.id JOIN sales s ON si.sale_id=s.id WHERE s.created_at>=DATE_SUB(CURDATE(),INTERVAL $days DAY) GROUP BY p.id,p.name ORDER BY revenue DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'data'=>$rows]);
    exit;
}

if ($action === 'payment_split') {
    $rows = $conn->query("SELECT payment_method, COUNT(*) AS txns, COALESCE(SUM(total_amount),0) AS total FROM sales WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL $days DAY) GROUP BY payment_method")->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'data'=>$rows]);
    exit;
}

if ($action === 'hourly') {
    $rows = $conn->query("SELECT HOUR(created_at) AS hour, COUNT(*) AS txns, COALESCE(SUM(total_amount),0) AS revenue FROM sales WHERE DATE(created_at)=CURDATE() GROUP BY HOUR(created_at) ORDER BY hour ASC")->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true,'data'=>$rows]);
    exit;
}

echo json_encode(['success'=>false,'message'=>'Unknown action']);
?>
