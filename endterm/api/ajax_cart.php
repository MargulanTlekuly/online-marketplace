<?php
// api/ajax_cart.php — Asynchronous shopping cart operations returning JSON
$is_api = true;
require_once '../config/db_connect.php';
require_once '../includes/session_auth.php';

requireLoginJson();

$input      = getInput();
$action     = $input['action'] ?? 'add';
$product_id = (int)($input['product_id'] ?? 0);
$quantity   = max(1, (int)($input['quantity'] ?? 1));
$user_id    = currentUserId();

if ($product_id <= 0 && $action !== 'clear') {
    jsonResponse(['success' => false, 'message' => 'Invalid product ID'], 400);
}

if ($action === 'add' || $action === 'update') {
    $stmt = $pdo->prepare('SELECT stock, name FROM products WHERE id = ?');
    $stmt->execute([$product_id]);
    $prod = $stmt->fetch();
    if (!$prod) {
        jsonResponse(['success' => false, 'message' => 'Product not found'], 404);
    }
    if ($prod['stock'] < $quantity) {
        jsonResponse(['success' => false, 'message' => 'Only ' . $prod['stock'] . ' items left in stock'], 400);
    }

    if ($action === 'add') {
        $stmt = $pdo->prepare(
            'INSERT INTO cart_items (user_id, product_id, quantity)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + VALUES(quantity), ?)'
        );
        $stmt->execute([$user_id, $product_id, $quantity, $prod['stock']]);
        $msg = '"' . $prod['name'] . '" added to cart!';
    } else {
        $stmt = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$quantity, $user_id, $product_id]);
        $msg = 'Cart quantity updated';
    }
} elseif ($action === 'remove') {
    $stmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?');
    $stmt->execute([$user_id, $product_id]);
    $msg = 'Item removed from cart';
} else {
    jsonResponse(['success' => false, 'message' => 'Unknown action'], 400);
}

$stmt = $pdo->prepare(
    'SELECT COALESCE(SUM(c.quantity), 0) AS total_count,
            COALESCE(SUM(c.quantity * p.price), 0) AS subtotal
     FROM cart_items c
     JOIN products p ON p.id = c.product_id
     WHERE c.user_id = ?'
);
$stmt->execute([$user_id]);
$totals = $stmt->fetch();

jsonResponse([
    'success'    => true,
    'message'    => $msg,
    'cart_count' => (int)$totals['total_count'],
    'subtotal'   => round((float)$totals['subtotal'], 2)
]);