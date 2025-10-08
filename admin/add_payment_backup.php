<?php
// admin/add_payment.php - record a payment from admin (admin-only)
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('HTTP/1.1 403 Forbidden'); echo json_encode(['success'=>false,'error'=>'unauthorized']); exit;
}
header('Content-Type: application/json');

$orderId = $_POST['order_id'] ?? '';
$amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
$method = $_POST['method'] ?? 'COD';
$ref = $_POST['ref'] ?? '';
$paymentType = $_POST['payment_type'] ?? 'manual';
$recordedBy = $_POST['recorded_by'] ?? ($_SESSION['user_id'] ?? '');

if (!$orderId || $amount <= 0){ echo json_encode(['success'=>false,'error'=>'missing parameters or invalid amount']); exit; }

// load orders
$ordersFile = __DIR__ . '/../users/data/orders.json';
$orders = [];
if (file_exists($ordersFile)){
    $raw = file_get_contents($ordersFile);
    $arr = json_decode($raw, true);
    if (is_array($arr)) $orders = $arr;
}
$order = null; $orderIndex = null;
foreach ($orders as $i => $o){ if (!empty($o['id']) && $o['id'] === $orderId){ $order = $o; $orderIndex = $i; break; } }
if (!$order){ echo json_encode(['success'=>false,'error'=>'order not found']); exit; }

$total = floatval($order['total'] ?? 0);

// compute received so far
$paymentsFile = __DIR__ . '/../users/data/payments.json';
$received = 0; $payments = [];
if (file_exists($paymentsFile)){
    $payments = json_decode(file_get_contents($paymentsFile), true) ?: [];
    foreach ($payments as $p){ if (!empty($p['order_id']) && $p['order_id'] === $orderId && in_array(($p['status'] ?? ''), ['received','paid','pending'])){ $received += floatval($p['amount'] ?? 0); } }
}

$remaining = max(0, $total - $received);
// optional: enforce not recording more than remaining, but we'll allow and mark overpayment
// helper: safe random hex generator
function _safe_rand_hex($bytes){
    if (function_exists('random_bytes')){
        return bin2hex(random_bytes($bytes));
    }
    if (function_exists('openssl_random_pseudo_bytes')){
        return bin2hex(openssl_random_pseudo_bytes($bytes));
    }
    // fallback
    return substr(bin2hex(uniqid('', true)), 0, $bytes*2);
}

// handle proof upload
$proofPath = '';
if (!empty($_FILES['proof']) && $_FILES['proof']['error'] === UPLOAD_ERR_OK){
    $up = $_FILES['proof'];
    $ext = pathinfo($up['name'], PATHINFO_EXTENSION);
    $fn = 'proof_' . time() . '_' . _safe_rand_hex(6) . '.' . $ext;
    $destDir = __DIR__ . '/../assets/images/proofs/';
    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
    $dst = $destDir . $fn;
    if (move_uploaded_file($up['tmp_name'], $dst)){
        $proofPath = 'proofs/' . $fn;
    }
}

// build payment record
$pay = [
    'id' => 'pay_' . time() . '_' . _safe_rand_hex(4),
    'order_id' => $orderId,
    'user_email' => $order['email'] ?? ($order['user_email'] ?? ''),
    'amount' => $amount,
    'type' => $paymentType,
    'method' => $method,
    'status' => 'received',
    'ref' => $ref,
    'proof' => $proofPath,
    'recorded_by' => $recordedBy,
    'placed_at' => date('Y-m-d H:i:s')
];

$payments[] = $pay;
// write payments file
$tmp = $paymentsFile . '.tmp';
if (file_put_contents($tmp, json_encode($payments, JSON_PRETTY_PRINT)) === false || !rename($tmp, $paymentsFile)){
    echo json_encode(['success'=>false,'error'=>'failed to save payment']); exit;
}

// recompute received and update order status
$received += $amount;
$newStatus = $orders[$orderIndex]['status'] ?? 'pending';
if ($received <= 0){
    // nothing
} elseif ($received < $total){
    $newStatus = 'partially_paid';
} else {
    $newStatus = 'paid';
}
$orders[$orderIndex]['status'] = $newStatus;
// persist orders
$tmp2 = $ordersFile . '.tmp';
if (file_put_contents($tmp2, json_encode($orders, JSON_PRETTY_PRINT)) !== false) rename($tmp2, $ordersFile);

echo json_encode(['success'=>true,'payment'=>$pay,'new_order_status'=>$newStatus,'total_received'=>$received]);

?>
