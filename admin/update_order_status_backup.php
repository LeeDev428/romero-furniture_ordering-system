<?php
// admin/update_order_status.php - update status of an order (admin-only)
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('HTTP/1.1 403 Forbidden'); echo json_encode(['success'=>false,'error'=>'unauthorized']); exit;
}

header('Content-Type: application/json');

$ordersFile = __DIR__ . '/../users/data/orders.json';
if (!file_exists($ordersFile)) {
    echo json_encode(['success'=>false,'error'=>'orders file missing']); exit;
}

$id = $_POST['id'] ?? '';
$new = $_POST['status'] ?? '';
if (!$id || !$new) {
    echo json_encode(['success'=>false,'error'=>'missing parameters']); exit;
}

$raw = file_get_contents($ordersFile);
$arr = json_decode($raw, true);
if (!is_array($arr)) $arr = [];

$found = false;
foreach ($arr as &$o) {
    if (($o['id'] ?? '') === $id) {
        $o['status'] = $new;
        $found = true; break;
    }
}
unset($o);

if (!$found) { echo json_encode(['success'=>false,'error'=>'order not found']); exit; }

$tmp = $ordersFile . '.tmp';
if (file_put_contents($tmp, json_encode($arr, JSON_PRETTY_PRINT)) !== false && rename($tmp, $ordersFile)) {
    // if order accepted, mark related payments as received
    if ($new === 'accepted'){
        $paymentsFile = __DIR__ . '/../users/data/payments.json';
        if (file_exists($paymentsFile)){
            $pr = json_decode(file_get_contents($paymentsFile), true) ?: [];
            $changed = false;
            foreach ($pr as &$pay){
                if (!empty($pay['order_id']) && $pay['order_id'] === $id){
                    $pay['status'] = 'received';
                    $changed = true;
                }
            }
            unset($pay);
            if ($changed){
                $tmp2 = $paymentsFile . '.tmp';
                if (file_put_contents($tmp2, json_encode($pr, JSON_PRETTY_PRINT)) !== false) rename($tmp2, $paymentsFile);
            }
        }
    }
    echo json_encode(['success'=>true,'id'=>$id,'status'=>$new]);
} else {
    echo json_encode(['success'=>false,'error'=>'write failed']);
}

?>
