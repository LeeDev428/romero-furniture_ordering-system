<?php
// admin/save_product.php - SIMPLE CRUD for products
session_start();
header('Content-Type: application/json');

// Check admin auth
if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

require_once __DIR__ . '/../config/database.php';

$action = $_POST['action'] ?? '';

try {
    // READ - Get single product
    if ($action === 'get') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        die(json_encode([
            'success' => !!$product,
            'product' => $product,
            'message' => $product ? 'Product found' : 'Product not found'
        ]));
    }
    
    // DELETE
    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        
        // Get filename first
        $stmt = $pdo->prepare("SELECT filename FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Delete from database
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
        
        // Delete image file if exists
        if ($product && $product['filename']) {
            $file = __DIR__ . '/../assets/images/' . $product['filename'];
            if (file_exists($file)) @unlink($file);
        }
        
        die(json_encode(['success' => true, 'message' => 'Product deleted successfully']));
    }
    
    // CREATE or UPDATE
    $id = isset($_POST['product_id']) && !empty($_POST['product_id']) ? intval($_POST['product_id']) : null;
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'Furniture');
    $price = floatval($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $stock = intval($_POST['stock'] ?? 0);
    $min_stock = intval($_POST['min_stock'] ?? 5);
    $barcode = trim($_POST['barcode'] ?? '');
    $status = $_POST['status'] ?? 'active';
    
    // Validation
    if (empty($title)) throw new Exception('Product name is required');
    if ($price < 0) throw new Exception('Price cannot be negative');
    if ($stock < 0) throw new Exception('Stock cannot be negative');
    
    // Handle image upload
    $filename = '';
    if (!empty($_FILES['product_image']['tmp_name'])) {
        $ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($ext, $allowed)) {
            throw new Exception('Invalid image type');
        }
        
        $filename = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
        $dest = __DIR__ . '/../assets/images/' . $filename;
        
        if (!move_uploaded_file($_FILES['product_image']['tmp_name'], $dest)) {
            throw new Exception('Failed to upload image');
        }
    }
    
    if ($id) {
        // UPDATE existing product
        if ($filename) {
            // Update with new image
            $sql = "UPDATE products SET title=?, category=?, price=?, description=?, stock=?, min_stock=?, barcode=?, status=?, filename=?, updated_at=NOW() WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $category, $price, $description, $stock, $min_stock, $barcode, $status, $filename, $id]);
        } else {
            // Update without changing image
            $sql = "UPDATE products SET title=?, category=?, price=?, description=?, stock=?, min_stock=?, barcode=?, status=?, updated_at=NOW() WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $category, $price, $description, $stock, $min_stock, $barcode, $status, $id]);
        }
        
        $message = 'Product updated successfully!';
    } else {
        // CREATE new product
        $sql = "INSERT INTO products (title, category, price, description, stock, min_stock, barcode, status, filename, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$title, $category, $price, $description, $stock, $min_stock, $barcode, $status, $filename]);
        
        $id = $pdo->lastInsertId();
        $message = 'Product created successfully!';
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'product_id' => $id
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
