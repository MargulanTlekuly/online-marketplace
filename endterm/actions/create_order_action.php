<?php
// actions/create_order_action.php — Place order using ACID SQL Transaction
require_once '../config/db_connect.php';
require_once '../includes/session_auth.php';
require_once '../includes/validators.php';

requireLogin('../login.php');
requirePost('../checkout.php');

$full_name       = trim($_POST['full_name'] ?? '');
$phone           = trim($_POST['phone'] ?? '');
$city            = trim($_POST['city'] ?? '');
$address         = trim($_POST['address'] ?? '');
$delivery_method = $_POST['delivery_method'] ?? '';
$payment_method  = $_POST['payment_method'] ?? '';
$card_number     = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
$comment         = trim($_POST['comment'] ?? '');

$errors = [];
validateNameField($errors, 'full_name', $full_name, 'Full Name');
validatePhoneField($errors, $phone, true);

if (mb_strlen($city) < 2) $errors['city'] = 'City is required';
if (mb_strlen($address) < 5) $errors['address'] = 'Full street address is required';
if (!in_array($delivery_method, ['courier', 'pickup'], true)) $errors['delivery_method'] = 'Please select a delivery method';
if (!in_array($payment_method, ['card', 'cash'], true)) $errors['payment_method'] = 'Please select a payment method';
if ($payment_method === 'card' && !preg_match('/^[0-9]{16}$/', $card_number)) {
    $errors['card_number'] = 'Please enter a valid 16-digit card number';
}

if (!empty($errors)) {
    redirectWithErrors('../checkout.php', $errors, $_POST);
}

$user_id = currentUserId();

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        'SELECT c.product_id, c.quantity, p.name, p.price, p.stock
         FROM cart_items c
         JOIN products p ON p.id = c.product_id
         WHERE c.user_id = ? FOR UPDATE'
    );
    $stmt->execute([$user_id]);
    $items = $stmt->fetchAll();

    if (empty($items)) {
        throw new RuntimeException('Your cart is empty! Please add products first.');
    }

    $subtotal = 0;
    foreach ($items as $item) {
        if ($item['stock'] < $item['quantity']) {
            throw new RuntimeException('Not enough stock for "' . $item['name'] . '" (Available: ' . $item['stock'] . ')');
        }
        $subtotal += $item['price'] * $item['quantity'];
    }

    $delivery_fee = ($delivery_method === 'courier') ? 5.00 : 0.00;
    $total_amount = $subtotal + $delivery_fee;

    $stmt = $pdo->prepare(
        'INSERT INTO shipping_addresses (user_id, full_name, phone, city, address_line)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$user_id, $full_name, $phone, $city, $address]);
    $address_id = (int)$pdo->lastInsertId();

    $stmt = $pdo->prepare(
        'INSERT INTO orders (user_id, shipping_address_id, status, total_amount, comment)
         VALUES (?, ?, "pending", ?, ?)'
    );
    $stmt->execute([$user_id, $address_id, $total_amount, $comment !== '' ? $comment : null]);
    $order_id = (int)$pdo->lastInsertId();

    $insItem  = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
    $updStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');

    foreach ($items as $item) {
        $insItem->execute([$order_id, $item['product_id'], $item['quantity'], $item['price']]);
        $updStock->execute([$item['quantity'], $item['product_id']]);
    }

    $pay_status = ($payment_method === 'card') ? 'paid' : 'pending';
    $paid_at    = ($payment_method === 'card') ? date('Y-m-d H:i:s') : null;
    $stmt = $pdo->prepare('INSERT INTO payments (order_id, method, amount, status, paid_at) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$order_id, $payment_method, $total_amount, $pay_status, $paid_at]);

    $stmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?');
    $stmt->execute([$user_id]);

    $pdo->commit();
    setFlash('success', 'Order #' . $order_id . ' placed successfully!');
    redirectTo('../confirmation.php?order_id=' . $order_id);

} catch (Exception $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('error', $ex->getMessage());
    redirectTo('../checkout.php');
}