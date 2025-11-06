<?php
require_once __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Not authenticated']);
    exit;
}

if (!isset($_POST['product_id'])) {
    echo json_encode(['success'=>false,'message'=>'Missing product_id']);
    exit;
}

// CSRF
if (!csrf_validate($_POST['csrf_token'] ?? '')) { echo json_encode(['success'=>false,'message'=>'Invalid request.']); exit; }

require_once __DIR__ . '/db_connect.php';

$userId = (int)$_SESSION['user_id'];
$productId = (int)$_POST['product_id'];
$qty = isset($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 1;

try {
    // get or create open cart
    $stmt = $pdo->prepare("SELECT id FROM carts WHERE user_id = ? AND status = 'open' LIMIT 1");
    $stmt->execute([$userId]);
    $cartId = $stmt->fetchColumn();
    
    if (!$cartId) {
        $stmt = $pdo->prepare("INSERT INTO carts (user_id, status) VALUES (?, 'open')");
        $stmt->execute([$userId]);
        $cartId = $pdo->lastInsertId();
    }

    // read product price and stock
    $stmt = $pdo->prepare("SELECT price, stock FROM products WHERE id = ? LIMIT 1");
    $stmt->execute([$productId]);
    $prod = $stmt->fetch();
    $unitPrice = $prod ? $prod['price'] : null;
    $stock = $prod ? (int)$prod['stock'] : 0;
    
    if ($unitPrice === null) {
        echo json_encode(['success'=>false,'message'=>'Product not found']);
        exit;
    }

    if ($stock <= 0) { echo json_encode(['success'=>false,'message'=>'Out of stock']); exit; }

    // check current quantity in cart
    $stmt = $pdo->prepare("SELECT quantity FROM cart_items WHERE cart_id=? AND product_id=?");
    $stmt->execute([$cartId, $productId]);
    $currentQty = (int)$stmt->fetchColumn();
    $newQty = min($stock, $currentQty + $qty);

    // upsert cart item with capped quantity
    if ($currentQty > 0) {
        $stmt = $pdo->prepare("UPDATE cart_items SET quantity=?, unit_price=? WHERE cart_id=? AND product_id=?");
        $success = $stmt->execute([$newQty, $unitPrice, $cartId, $productId]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO cart_items (cart_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)");
        $success = $stmt->execute([$cartId, $productId, min($qty, $stock), $unitPrice]);
    }
    
    if ($success) {
        echo json_encode(['success'=>true]);
    } else {
        echo json_encode(['success'=>false,'message'=>'DB error']);
    }
    
} catch (PDOException $e) {
    error_log('Cart add error: ' . $e->getMessage());
    echo json_encode(['success'=>false,'message'=>'Server error']);
}
?>


