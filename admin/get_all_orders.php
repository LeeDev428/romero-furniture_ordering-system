<?php
// Get all orders for testing
session_start();
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../config/database.php';
    
    $stmt = $pdo->query("SELECT id, user_id, fullname, total_amount, amount_paid, status, created_at 
                         FROM orders 
                         ORDER BY created_at DESC 
                         LIMIT 20");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'orders' => $orders,
        'count' => count($orders)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
