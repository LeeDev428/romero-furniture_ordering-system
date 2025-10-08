<?php
// admin/delete_product.php - remove product entry and its image
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(['success'=>false,'error'=>'Unauthorized']); exit;
}

$file = __DIR__ . '/../users/data/products.json';
if (!file_exists($file)) { echo json_encode(['success'=>false,'error'=>'Products file missing']); exit; }

$name = isset($_POST['filename']) ? basename($_POST['filename']) : '';
if (!$name) { echo json_encode(['success'=>false,'error'=>'Missing filename']); exit; }

$raw = file_get_contents($file);
$arr = json_decode($raw, true);
if (!is_array($arr) || !isset($arr[$name])) { echo json_encode(['success'=>false,'error'=>'Product not found']); exit; }

$uploadsDir = __DIR__ . '/../assets/images/';
$old = isset($arr[$name]['filename']) ? $arr[$name]['filename'] : '';
if ($old) {
    $oldPath = $uploadsDir . $old;
    if (file_exists($oldPath)) @unlink($oldPath);
}

unset($arr[$name]);
$ok = file_put_contents($file, json_encode($arr, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
if ($ok === false) { echo json_encode(['success'=>false,'error'=>'Failed to write file']); }
else { echo json_encode(['success'=>true]); }

?>
