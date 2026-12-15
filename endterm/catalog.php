<?php
$page_title = 'Catalog — NeoCraft Market';
require_once 'includes/header.php';

$selected_cat = trim($_GET['category'] ?? 'all');
$categories   = $pdo->query('SELECT name FROM categories ORDER BY id')->fetchAll();

$stmt = $pdo->query(
    'SELECT p.*, c.name AS category_name,
            COALESCE(ROUND(AVG(r.rating), 1), 5.0) AS avg_rating
     FROM products p
     JOIN categories c ON c.id = p.category_id
     LEFT JOIN reviews r ON r.product_id = p.id
     GROUP BY p.id
     ORDER BY p.id ASC'
);
$products = $stmt->fetchAll();
?>

<section class="section">
  <div class="container">
    <h1 class="section-title">Product <span class="gradient-text">Catalog</span></h1>

    <form class="glass filters" id="filterForm" novalidate>
      <div class="form-group">
        <label for="searchInput">Search (Live AJAX)</label>
        <input type="search" id="searchInput" placeholder="Search by product name or description...">
      </div>
      <div class="form-group">
        <label for="categoryFilter">Category</label>
        <select id="categoryFilter">
          <option value="all">All Categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= e($cat['name']) ?>" <?= $selected_cat === $cat['name'] ? 'selected' : '' ?>>
              <?= e($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="priceFilter">Price Range</label>
        <select id="priceFilter">
          <option value="all">Any Price</option>
          <option value="0-25">$0 – $25</option>
          <option value="25-60">$25 – $60</option>
          <option value="60-120">$60 – $120</option>
          <option value="120-100000">$120+</option>
        </select>
      </div>
      <div class="form-group">
        <label for="sortSelect">Sort By</label>
        <select id="sortSelect">
          <option value="default">Featured</option>
          <option value="price-asc">Price: Low to High</option>
          <option value="price-desc">Price: High to Low</option>
          <option value="rating">Highest Rated</option>
        </select>
      </div>
      <div class="form-group">
        <label>&nbsp;</label>
        <button type="button" id="resetBtn" class="btn btn-outline">Reset</button>
      </div>
    </form>

    <p class="muted" id="resultCount" style="margin-bottom: 14px;">Showing <?= count($products) ?> products</p>

    <div class="grid-cards" id="productGrid">
      <?php foreach ($products as $p): ?>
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

    <p class="muted center-text empty-state" id="emptyMsg">No products match your search criteria.</p>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>