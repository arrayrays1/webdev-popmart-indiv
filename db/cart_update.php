<?php
require_once __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false,'message'=>'Not authenticated']); exit; }
require_once __DIR__ . '/db_connect.php';

// CSRF
if (!csrf_validate($_POST['csrf_token'] ?? '')) { echo json_encode(['success'=>false,'message'=>'Invalid request.']); exit; }

$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$quantity = isset($_POST['quantity']) ? max(0,(int)$_POST['quantity']) : 1;
$userId = (int)$_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("SELECT id FROM carts WHERE user_id = ? AND status='open' LIMIT 1");
    $stmt->execute([$userId]);
    $cartId = $stmt->fetchColumn();
    
    if (!$cartId) { 
        echo json_encode(['success'=>false,'message'=>'Cart not found']); 
        exit; 
    }

    if ($quantity === 0) {
        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE cart_id=? AND product_id=?");
        $ok = $stmt->execute([$cartId, $productId]);
        echo json_encode(['success'=>$ok]);
        exit;
    }

    // cap by stock
    $stmt = $pdo->prepare("SELECT stock FROM products WHERE id=?");
    $stmt->execute([$productId]);
    $stock = (int)$stmt->fetchColumn();
    if ($stock <= 0) { echo json_encode(['success'=>false,'message'=>'Out of stock']); exit; }
    $newQty = min($stock, $quantity);

    $stmt = $pdo->prepare("UPDATE cart_items SET quantity=? WHERE cart_id=? AND product_id=?");
    $ok = $stmt->execute([$newQty, $cartId, $productId]);
    echo json_encode(['success'=>$ok]);
    
} catch (PDOException $e) {
    error_log('Cart update error: ' . $e->getMessage());
    echo json_encode(['success'=>false,'message'=>'Server error']);
}
?>


