<?php
// admin/update_custom_status.php - update status for custom requests
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(['success'=>false,'error'=>'unauthorized']); exit;
}

$id = $_POST['id'] ?? null;
$status = $_POST['status'] ?? null;
$price = isset($_POST['price']) ? trim($_POST['price']) : null;
$note = isset($_POST['note']) ? trim($_POST['note']) : null;
if (!$id || !$status) { echo json_encode(['success'=>false,'error'=>'missing parameters']); exit; }

$file = __DIR__ . '/../users/data/custom_requests.json';
if (!file_exists($file)) { echo json_encode(['success'=>false,'error'=>'no requests file']); exit; }

$raw = file_get_contents($file);
$arr = json_decode($raw, true) ?: [];
$found = false;
foreach ($arr as &$r) {
    if (($r['id'] ?? '') === $id) {
        $r['status'] = $status;
        // store admin-provided fields when approving
        if ($status === 'approved') {
            if ($price !== null && $price !== '') $r['price'] = floatval(str_replace(',', '', $price));
            if ($note !== null) $r['admin_note'] = $note;
        }
        $r['updated_at'] = date('c');
        $found = true; break;
    }
}
if ($found) {
    file_put_contents($file, json_encode($arr, JSON_PRETTY_PRINT));
    echo json_encode(['success'=>true]);
} else {
    echo json_encode(['success'=>false,'error'=>'not found']);
}

?>
