<?php
ob_start();
require_once __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) { echo json_encode(['success'=>false,'message'=>'Not authenticated']); exit; }
require_once __DIR__ . '/db_connect.php';

$userId = (int)$_SESSION['user_id'];

// CSRF
if (!csrf_validate($_POST['csrf_token'] ?? '')) { echo json_encode(['success'=>false,'message'=>'Invalid request.']); exit; }

try {
    // this will open the cart
    $stmt = $pdo->prepare("SELECT id FROM carts WHERE user_id = ? AND status='open' LIMIT 1");
    $stmt->execute([$userId]);
    $cartId = $stmt->fetchColumn();

    if (!$cartId) {
        echo json_encode(['success'=>false,'message'=>'No open cart found']); exit;
    }

    // Parse selected product ids for partial checkout (optional)
    $selected = $_POST['product_ids'] ?? [];
    if (is_string($selected)) { $selected = [$selected]; }
    $selected = array_values(array_filter(array_map('intval', (array)$selected)));

    // Build WHERE filter
    $where = '';
    $params = [$cartId];
    if (!empty($selected)) {
        // Create IN clause placeholders
        $in = implode(',', array_fill(0, count($selected), '?'));
        $where = " AND ci.product_id IN ($in)";
        $params = array_merge($params, $selected);
    }

    // get the targeted cart items with current stock
    $sql = "
        SELECT ci.product_id, ci.quantity, p.stock, p.name
        FROM cart_items ci
        JOIN products p ON p.id = ci.product_id
        WHERE ci.cart_id = ? $where
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();

    if (empty($items)) {
        echo json_encode(['success'=>false,'message'=>'Cart is empty']); exit;
    }

    // check how many stock are available
    $insufficient = [];
    foreach ($items as $item) {
        if ($item['stock'] < $item['quantity']) {
            $insufficient[] = $item['name'] . ' (available: ' . $item['stock'] . ', requested: ' . $item['quantity'] . ')';
        }
    }

    if (!empty($insufficient)) {
        ob_end_clean();
        echo json_encode(['success'=>false,'message'=>'Insufficient stock for: ' . implode(', ', $insufficient)]);
        exit;
    }

    // this will start the transaction
    $pdo->beginTransaction();

    // reduce the stock for each product assigned by the user
    $updateStmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
    foreach ($items as $item) {
        $updateStmt->execute([$item['quantity'], $item['product_id']]);
    }

    // remove only the checked-out items from the cart (partial checkout)
    if (!empty($selected)) {
        $in = implode(',', array_fill(0, count($selected), '?'));
        $delParams = array_merge([$cartId], $selected);
        $del = $pdo->prepare("DELETE FROM cart_items WHERE cart_id=? AND product_id IN ($in)");
        $del->execute($delParams);
    } else {
        // If no filter provided, remove all items (full checkout)
        $del = $pdo->prepare("DELETE FROM cart_items WHERE cart_id=?");
        $del->execute([$cartId]);
    }

    // this will commit the transaction
    $pdo->commit();

    ob_end_clean();
    echo json_encode(['success'=>true,'message'=>'Checkout successful','removed_count'=>count($items)]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    ob_end_clean();
    $message = 'Database error: ' . $e->getMessage();
    echo json_encode(['success'=>false,'message'=>$message]);
}
?>