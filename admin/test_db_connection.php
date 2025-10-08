<?php
// Test database connection
session_start();
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../config/database.php';
    
    // Count orders
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM orders");
    $orders_count = $stmt->fetch()['count'];
    
    // Count products
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
    $products_count = $stmt->fetch()['count'];
    
    echo json_encode([
        'success' => true,
        'message' => 'Database connected successfully',
        'database' => 'romero_furniture',
        'orders_count' => $orders_count,
        'products_count' => $products_count
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
