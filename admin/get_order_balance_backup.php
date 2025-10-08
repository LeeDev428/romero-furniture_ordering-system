<?php
// admin/get_order_balance.php - return order total and remaining balance (admin-only)
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('HTTP/1.1 403 Forbidden'); echo json_encode(['success'=>false,'error'=>'unauthorized']); exit;
}
header('Content-Type: application/json');
$orderId = $_POST['order_id'] ?? '';
if (!$orderId) { echo json_encode(['success'=>false,'error'=>'missing order_id']); exit; }

$ordersFile = __DIR__ . '/../users/data/orders.json';
$orders = [];
if (file_exists($ordersFile)){
    $raw = file_get_contents($ordersFile);
    $arr = json_decode($raw, true);
    if (is_array($arr)) $orders = $arr;
}
$order = null;
foreach ($orders as $o){ if (!empty($o['id']) && $o['id'] === $orderId){ $order = $o; break; } }
if (!$order){ echo json_encode(['success'=>false,'error'=>'order not found']); exit; }

$total = floatval($order['total'] ?? 0);

// sum payments for this order
$paymentsFile = __DIR__ . '/../users/data/payments.json';
$received = 0;
if (file_exists($paymentsFile)){
    $pr = json_decode(file_get_contents($paymentsFile), true) ?: [];
    foreach ($pr as $p){ if (!empty($p['order_id']) && $p['order_id'] === $orderId && in_array(($p['status'] ?? ''), ['received','pending','paid'])){ $received += floatval($p['amount'] ?? 0); } }
}
$remaining = max(0, $total - $received);

echo json_encode(['success'=>true,'order_id'=>$orderId,'total'=>$total,'remaining'=>$remaining,'formatted_total'=>'₱'.number_format($total,2),'formatted_remaining'=>'₱'.number_format($remaining,2)]);

?>
