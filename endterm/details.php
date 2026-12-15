<?php
$page_title = 'Product Details — NeoCraft Market';
require_once 'includes/header.php';

$product_id = (int)($_GET['id'] ?? 1);

$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name, CONCAT(u.first_name, " ", u.last_name) AS seller_name,
            COALESCE(ROUND(AVG(r.rating), 1), 5.0) AS avg_rating
     FROM products p
     JOIN categories c ON c.id = p.category_id
     JOIN users u ON u.id = p.seller_id
     LEFT JOIN reviews r ON r.product_id = p.id
     WHERE p.id = ?
     GROUP BY p.id'
);
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    echo '<div class="container section"><div class="glass center-text"><h2>Product Not Found</h2><a href="catalog.php" class="btn">Back to Catalog</a></div></div>';
    require_once 'includes/footer.php';
    exit;
}

$stmt = $pdo->prepare(
    'SELECT r.*, CONCAT(u.first_name, " ", u.last_name) AS author
     FROM reviews r
     JOIN users u ON u.id = r.user_id
     WHERE r.product_id = ?
     ORDER BY r.created_at DESC'
);
$stmt->execute([$product_id]);
$reviews = $stmt->fetchAll();

$features = array_filter(array_map('trim', explode(',', (string)$product['features'])));
?>

<section class="section">
  <div class="container stack">
    <div><a href="catalog.php" class="btn btn-outline btn-sm">← Back to Catalog</a></div>

    <div class="glass details-grid">
      <img class="details-img" src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>">
      <div>
        <span class="tag"><?= e($product['category_name']) ?> • Seller: <?= e($product['seller_name']) ?></span>
        <h1><?= e($product['name']) ?></h1>
        <div class="stars">★ <?= e($product['avg_rating']) ?> (<?= count($reviews) ?> reviews)</div>
        <p class="muted" style="margin: 12px 0;"><?= e($product['description']) ?></p>

        <?php if (!empty($features)): ?>
          <h3>Key Features</h3>
          <ul class="feature-list">
            <?php foreach ($features as $f): ?>
              <li><?= e($f) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <div class="price big">$<?= number_format((float)$product['price'], 2) ?></div>
        <p class="muted">In Stock: <strong id="stockCount"><?= (int)$product['stock'] ?></strong> units</p>

        <div class="form-group" style="max-width: 140px; margin-top: 12px;">
          <label for="detailsQty">Quantity</label>
          <input type="number" id="detailsQty" value="1" min="1" max="<?= max(1, (int)$product['stock']) ?>">
        </div>

        <div class="actions">
          <button type="button" class="btn js-add-cart-details" data-id="<?= (int)$product['id'] ?>" <?= $product['stock'] <= 0 ? 'disabled' : '' ?>>
            Add to Cart
          </button>
          <a href="checkout.php" class="btn btn-outline">Go to Checkout</a>
        </div>
      </div>
    </div>

    <div class="glass">
      <h2 class="section-title">Customer Reviews (<?= count($reviews) ?>)</h2>
      <div id="reviewsList" style="margin-bottom: 20px;">
        <?php if (empty($reviews)): ?>
          <p class="muted">No reviews yet. Be the first to review this product!</p>
        <?php else: ?>
          <?php foreach ($reviews as $rev): ?>
            <div class="review">
              <strong><?= e($rev['author']) ?></strong>
              <span class="stars">★ <?= (int)$rev['rating'] ?></span>
              <span class="muted" style="font-size:0.8rem;"><?= e($rev['created_at']) ?></span>
              <p><?= e($rev['comment']) ?></p>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <?php if (isLoggedIn()): ?>
        <form action="actions/add_review_action.php" method="POST" novalidate>
          <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
          <div class="form-group">
            <label for="reviewRating">Your Rating *</label>
            <select id="reviewRating" name="rating" required>
              <option value="5">5 — Excellent</option>
              <option value="4">4 — Good</option>
              <option value="3">3 — Average</option>
              <option value="2">2 — Poor</option>
              <option value="1">1 — Terrible</option>
            </select>
            <?= fieldError('rating') ?>
          </div>
          <div class="form-group">
            <label for="reviewText">Your Review *</label>
            <textarea id="reviewText" name="comment" rows="3" placeholder="Write at least 10 characters..."><?= old('comment') ?></textarea>
            <?= fieldError('comment') ?>
          </div>
          <button type="submit" class="btn">Submit Review</button>
        </form>
      <?php else: ?>
        <p class="muted">Please <a href="login.php" style="color:var(--accent);">log in</a> to leave a review.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>