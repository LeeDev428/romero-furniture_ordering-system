<?php
// admin/save_product.php - Handle product creation and updates in database
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit;
}

require_once __DIR__ . '/../config/database.php';

$response = ['success' => false];

try {
    $id = isset($_POST['id']) ? intval($_POST['id']) : null;
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'Furniture');
    $price = floatval($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $stock = intval($_POST['stock'] ?? 0);
    $min_stock = intval($_POST['min_stock'] ?? 5);
    $barcode = trim($_POST['barcode'] ?? '');
    $status = $_POST['status'] ?? 'active';
    
    // Handle image upload
    $filename = '';
    if (!empty($_FILES['image']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
        $tmp = $_FILES['image']['tmp_name'];
        $orig = basename($_FILES['image']['name']);
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        
        // Validate image type
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($ext, $allowed)) {
            throw new Exception('Invalid image type. Allowed: ' . implode(', ', $allowed));
        }
        
        // Generate safe filename
        $safe = preg_replace('/[^a-zA-Z0-9-_]/', '_', pathinfo($orig, PATHINFO_FILENAME));
        $filename = $safe . '_' . time() . '.' . $ext;
        
        $destDir = __DIR__ . '/../assets/images/';
        if (!is_dir($destDir)) mkdir($destDir, 0755, true);
        
        $dest = $destDir . $filename;
        if (!move_uploaded_file($tmp, $dest)) {
            throw new Exception('Failed to upload image');
        }
    }
    
    // Validation
    if (empty($title)) {
        throw new Exception('Product title is required');
    }
    if ($price < 0) {
        throw new Exception('Price cannot be negative');
    }
    if ($stock < 0) {
        throw new Exception('Stock cannot be negative');
    }
    
    if ($id) {
        // Update existing product
        $sql = "UPDATE products SET title = ?, category = ?, price = ?, 
                description = ?, stock = ?, min_stock = ?, 
                barcode = ?, status = ?";
        
        $params = [$title, $category, $price, $description, $stock, $min_stock, $barcode, $status];
        
        if ($filename) {
            $sql .= ", filename = ?";
            $params[] = $filename;
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $id;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $response['message'] = 'Product updated successfully';
    } else {
        // Create new product
        $sql = "INSERT INTO products (title, category, price, description, stock, min_stock, barcode, status, filename) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$title, $category, $price, $description, $stock, $min_stock, $barcode, $status, $filename]);
        
        $id = $pdo->lastInsertId();
        $response['message'] = 'Product created successfully';
    }
    
    $response['success'] = true;
    $response['product_id'] = $id;
    
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
?>