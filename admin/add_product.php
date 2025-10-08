<?php
// admin/add_product.php - accept POST to create a new product and save image
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') { echo json_encode(['success'=>false,'error'=>'Unauthorized']); exit; }

$file = __DIR__ . '/../users/data/products.json';
$raw = file_exists($file) ? file_get_contents($file) : '{}';
$arr = json_decode($raw, true);
if (!is_array($arr)) $arr = [];

$title = trim($_POST['title'] ?? '');
$category = trim($_POST['category'] ?? '');
$barcode = trim($_POST['barcode'] ?? '');
$price = isset($_POST['price']) ? (float)$_POST['price'] : 0.0;
$stock = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;
$min_stock = isset($_POST['min_stock']) ? (int)$_POST['min_stock'] : 5;

// generate a filename key for the product (slugified title + timestamp)
$keyBase = $title ? preg_replace('/[^a-z0-9]+/i','_', strtolower($title)) : 'product';
$key = $keyBase . '_' . time();

$product = [ 'title'=>$title, 'category'=>$category, 'barcode'=>$barcode, 'price'=>$price, 'stock'=>$stock, 'min_stock'=>$min_stock ];

// handle optional image upload
if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $uploadsDir = __DIR__ . '/../assets/images/'; if (!is_dir($uploadsDir)) mkdir($uploadsDir,0755,true);
    $tmp = $_FILES['image']['tmp_name']; $orig = basename($_FILES['image']['name']);
    $ext = pathinfo($orig, PATHINFO_EXTENSION);
    $safe = preg_replace('/[^a-zA-Z0-9-_\.]/','_', pathinfo($orig, PATHINFO_FILENAME));
    $newName = $safe . '_' . time() . ($ext ? '.' . $ext : '');
    $dest = $uploadsDir . $newName;
    if (move_uploaded_file($tmp, $dest)) { $product['filename'] = $newName; }
}

$arr[$key] = $product;
$ok = file_put_contents($file, json_encode($arr, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
if ($ok === false) echo json_encode(['success'=>false,'error'=>'Failed to write products file']);
else echo json_encode(['success'=>true,'product'=>$product]);

?>
