<?php
$page_title = 'Order Confirmation — NeoCraft Market';
require_once 'includes/header.php';
require_once 'includes/order_functions.php';

requireLogin('login.php');

$order_id = (int)($_GET['order_id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT o.*, sa.city, sa.address_line, p.method AS payment_method, p.status AS payment_status
     FROM orders o
     LEFT JOIN shipping_addresses sa ON sa.id = o.shipping_address_id
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.id = ? AND (o.user_id = ? OR ? = 1)'
);
$stmt->execute([$order_id, currentUserId(), isAdmin() ? 1 : 0]);
$order = $stmt->fetch();

if (!$order) {
    echo '<div class="container section"><div class="glass center-text"><h2>Order Not Found</h2><a href="profile.php" class="btn">Go to Profile</a></div></div>';
    require_once 'includes/footer.php';
    exit;
}

$stmt = $pdo->prepare(
    'SELECT oi.quantity, oi.unit_price, pr.name
     FROM order_items oi
     JOIN products pr ON pr.id = oi.product_id
     WHERE oi.order_id = ?'
);
$stmt->execute([$order_id]);
$items = $stmt->fetchAll();

$items_str = [];
foreach ($items as $it) {
    $items_str[] = $it['name'] . ' (x' . $it['quantity'] . ')';
}
?>

<section class="section">
  <div class="container">
    <div class="glass form-card wide center-text">
      <div class="success-mark"></div>
      <h1 class="section-title">Your Order is Confirmed!</h1>
      <p class="muted">Thank you for shopping at NeoCraft Market.</p>

      <ul class="profile-info">
        <li><span class="muted">Order ID</span><strong>#<?= (int)$order['id'] ?></strong></li>
        <li><span class="muted">Date & Time</span><span><?= e($order['created_at']) ?></span></li>
        <li><span class="muted">Items</span><span><?= e(implode(', ', $items_str)) ?></span></li>
        <li><span class="muted">Shipping Address</span><span><?= e(($order['city'] ?? '') . ', ' . ($order['address_line'] ?? '')) ?></span></li>
        <li><span class="muted">Payment Method</span><span><?= $order['payment_method'] === 'card' ? 'Card (Paid)' : 'Cash on Delivery' ?></span></li>
        <li><span class="muted">Status</span><span class="status <?= e($order['status']) ?>"><?= e(orderStatusLabel($order['status'])) ?></span></li>
        <li><span class="muted">Total Amount</span><strong class="price">$<?= number_format((float)$order['total_amount'], 2) ?></strong></li>
      </ul>

      <a href="profile.php" class="btn btn-block">View My Orders</a>
      <p class="form-footer"><a href="catalog.php">Continue Shopping</a></p>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>