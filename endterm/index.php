<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$page_title = 'NeoCraft Market — Home';
require_once 'includes/header.php';
$page_title = 'NeoCraft Market — Home';
require_once 'includes/header.php';

$total_products = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$total_sellers  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('seller', 'admin')")->fetchColumn();
$avg_rating     = $pdo->query('SELECT COALESCE(ROUND(AVG(rating), 1), 4.9) FROM reviews')->fetchColumn();

$stmt = $pdo->query(
    'SELECT p.*, c.name AS category_name,
            COALESCE(ROUND(AVG(r.rating), 1), 5.0) AS avg_rating
     FROM products p
     JOIN categories c ON c.id = p.category_id
     LEFT JOIN reviews r ON r.product_id = p.id
     GROUP BY p.id
     ORDER BY avg_rating DESC, p.id ASC
     LIMIT 8'
);
$popular_products = $stmt->fetchAll();
?>

<section class="hero">
  <div class="container bento">
    <div class="glass hero-main span-2 row-2">
      <span class="badge">Next-Gen Creator Marketplace</span>
      <h1>Discover <span class="gradient-text">Unique</span> Crafts & Digital Goods</h1>
      <p class="muted">NeoCraft Market connects independent makers, custom gadget builders, indie streetwear brands, and digital artists with buyers worldwide.</p>
      <div class="actions">
        <a href="catalog.php" class="btn">Get Started →</a>
        <a href="about.php" class="btn btn-outline">Learn More</a>
      </div>
    </div>

    <div class="glass stat">
      <strong><?= $total_products ?>+</strong>
      <span class="muted">Curated Items</span>
    </div>
    <div class="glass stat">
      <strong><?= $total_sellers ?>+</strong>
      <span class="muted">Indie Creators</span>
    </div>
    <div class="glass stat">
      <strong><?= e($avg_rating) ?> ★</strong>
      <span class="muted">Average Rating</span>
    </div>
    <div class="glass stat">
      <strong>24/7</strong>
      <span class="muted">Customer Support</span>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <h2 class="section-title">Why <span class="gradient-text">NeoCraft</span>?</h2>
    <div class="bento">
      <article class="glass feature">
        <img class="feature-img" src="images/features/feature-1.jpg" alt="Custom & Handmade">
        <h3>Custom & Handmade</h3>
        <p class="muted">Every item is crafted with passion by independent creators.</p>
      </article>
      <article class="glass feature">
        <img class="feature-img" src="images/features/feature-2.jpg" alt="Digital Assets">
        <h3>Digital Assets</h3>
        <p class="muted">UI kits, 3D models, and game sprites ready for instant use.</p>
      </article>
      <article class="glass feature">
        <img class="feature-img" src="images/features/feature-3.jpg" alt="Secure Checkout">
        <h3>Secure Checkout</h3>
        <p class="muted">ACID transaction protection and real-time order tracking.</p>
      </article>
      <article class="glass feature">
        <img class="feature-img" src="images/features/feature-4.jpg" alt="Verified Reviews">
        <h3>Verified Reviews</h3>
        <p class="muted">Transparent community ratings and authentic buyer feedback.</p>
      </article>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <h2 class="section-title">Categories</h2>
    <div class="bento">
      <a href="catalog.php?category=Gadgets" class="glass cat-tile">
        <img class="feature-img" src="images/categories/category-1.jpg" alt="Gadgets">
        <h3>Gadgets</h3><p class="muted">Custom Tech & Gear</p>
      </a>
      <a href="catalog.php?category=Handmade" class="glass cat-tile">
        <img class="feature-img" src="images/categories/category-2.jpg" alt="Handmade">
        <h3>Handmade</h3><p class="muted">Artisan Crafted</p>
      </a>
      <a href="catalog.php?category=Indie Brands" class="glass cat-tile">
        <img class="feature-img" src="images/categories/category-3.jpg" alt="Indie Brands">
        <h3>Indie Brands</h3><p class="muted">Independent Apparel</p>
      </a>
      <a href="catalog.php?category=Digital" class="glass cat-tile">
        <img class="feature-img" src="images/categories/category-4.jpg" alt="Digital">
        <h3>Digital</h3><p class="muted">3D, UI & Templates</p>
      </a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <h2 class="section-title">Featured <span class="gradient-text">Products</span></h2>
    <div class="grid-cards">
      <?php foreach ($popular_products as $p): ?>
        <article class="glass product-card">
          <div class="product-img">
            <img src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>">
          </div>
          <div class="product-body">
            <span class="tag"><?= e($p['category_name']) ?></span>
            <h3><?= e($p['name']) ?></h3>
            <div class="stars">★ <?= e($p['avg_rating']) ?></div>
            <div class="price">$<?= number_format((float)$p['price'], 2) ?></div>
            <div class="actions">
              <a href="details.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm">View Details</a>
              <button type="button" class="btn btn-outline btn-sm js-add-cart" data-id="<?= (int)$p['id'] ?>">+ Add to Cart</button>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if (!isLoggedIn()): ?>
<section class="section">
  <div class="container">
    <div class="glass center-text">
      <h2 class="section-title">Ready to Join NeoCraft Market?</h2>
      <p class="muted cta-text">Create your free account today to start shopping and reviewing unique items.</p>
      <a href="register.php" class="btn">Create Account</a>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>