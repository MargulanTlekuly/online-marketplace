<?php
$page_title = 'Checkout — NeoCraft Market';
require_once 'includes/header.php';

requireLogin('login.php');

$user_id = currentUserId();

$stmt = $pdo->prepare(
    'SELECT c.id AS cart_id, c.product_id, c.quantity,
            p.name, p.price, p.stock, p.image
     FROM cart_items c
     JOIN products p ON p.id = c.product_id
     WHERE c.user_id = ?
     ORDER BY c.added_at DESC'
);
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT first_name, last_name, phone FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$u = $stmt->fetch();
$default_name  = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''));
$default_phone = $u['phone'] ?? '';

$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
?>

<section class="section">
  <div class="container">
    <h1 class="section-title">Order <span class="gradient-text">Checkout</span></h1>

    <div class="checkout-grid">
      <form id="checkoutForm" action="actions/create_order_action.php" method="POST" class="glass" novalidate>
        <h2 class="section-title">Shipping & Payment</h2>

        <div class="form-group">
          <label for="fullName">Full Name *</label>
          <input type="text" id="fullName" name="full_name" value="<?= old('full_name', $default_name) ?>" placeholder="Margo Akhmetova">
          <?= fieldError('full_name') ?>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="phone">Phone Number *</label>
            <input type="tel" id="phone" name="phone" value="<?= old('phone', $default_phone) ?>" placeholder="+77011234567">
            <?= fieldError('phone') ?>
          </div>
          <div class="form-group">
            <label for="city">City *</label>
            <input type="text" id="city" name="city" value="<?= old('city', 'Almaty') ?>" placeholder="Almaty">
            <?= fieldError('city') ?>
          </div>
        </div>

        <div class="form-group">
          <label for="address">Street Address *</label>
          <input type="text" id="address" name="address" value="<?= old('address') ?>" placeholder="Street, building, apartment">
          <?= fieldError('address') ?>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="deliveryMethod">Delivery Method *</label>
            <select id="deliveryMethod" name="delivery_method">
              <option value="courier" <?= old('delivery_method') === 'courier' ? 'selected' : '' ?>>Courier Delivery (+$5)</option>
              <option value="pickup" <?= old('delivery_method') === 'pickup' ? 'selected' : '' ?>>Store Pickup ($0)</option>
            </select>
            <?= fieldError('delivery_method') ?>
          </div>
          <div class="form-group">
            <label for="paymentMethod">Payment Method *</label>
            <select id="paymentMethod" name="payment_method">
              <option value="card" <?= old('payment_method') === 'card' ? 'selected' : '' ?>>Credit / Debit Card</option>
              <option value="cash" <?= old('payment_method') === 'cash' ? 'selected' : '' ?>>Cash on Delivery</option>
            </select>
            <?= fieldError('payment_method') ?>
          </div>
        </div>

        <div class="form-group" id="cardGroup">
          <label for="cardNumber">Card Number (16 digits) *</label>
          <input type="text" id="cardNumber" name="card_number" placeholder="1234567890123456" inputmode="numeric">
          <?= fieldError('card_number') ?>
        </div>

        <div class="form-group">
          <label for="comment">Additional Notes</label>
          <textarea id="comment" name="comment" rows="3"><?= old('comment') ?></textarea>
        </div>

        <button type="submit" class="btn btn-block" <?= empty($cart_items) ? 'disabled' : '' ?>>
          Confirm Order
        </button>
      </form>

      <aside class="glass">
        <h2 class="section-title">Shopping Cart</h2>
        <div id="cartItems">
          <?php if (empty($cart_items)): ?>
            <p class="muted center-text" style="padding:14px 0;">
              Your cart is empty. <a href="catalog.php" style="color:var(--accent);">Browse Catalog</a>
            </p>
          <?php else: ?>
            <?php foreach ($cart_items as $item): ?>
              <div class="summary-row cart-item-row" data-id="<?= (int)$item['product_id'] ?>">
                <img class="thumb" src="<?= e($item['image']) ?>" alt="<?= e($item['name']) ?>">
                <span class="cart-name">
                  <?= e($item['name']) ?><br>
                  <small class="muted">$<?= number_format((float)$item['price'], 2) ?></small>
                </span>
                <input type="number" class="cart-qty js-cart-qty" data-id="<?= (int)$item['product_id'] ?>"
                       value="<?= (int)$item['quantity'] ?>" min="1" max="<?= (int)$item['stock'] ?>">
                <button type="button" class="btn btn-danger btn-sm js-cart-remove" data-id="<?= (int)$item['product_id'] ?>">✕</button>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <div class="summary-row">
          <span>Subtotal</span>
          <strong id="subtotalVal" data-subtotal="<?= $subtotal ?>">$<?= number_format($subtotal, 2) ?></strong>
        </div>
        <div class="summary-row">
          <span>Delivery</span>
          <strong id="deliveryVal">$5.00</strong>
        </div>
        <div class="summary-row">
          <span>Total</span>
          <strong class="price" id="totalVal">$<?= number_format($subtotal > 0 ? $subtotal + 5 : 0, 2) ?></strong>
        </div>
      </aside>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>