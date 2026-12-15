<?php
$page_title = 'Admin Panel — NeoCraft Market';
require_once 'includes/header.php';
require_once 'includes/order_functions.php';

requireAdmin('login.php');

$active_panel = $_GET['panel'] ?? 'dashboard';
$edit_id      = (int)($_GET['edit'] ?? 0);

$st_users    = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$st_orders   = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$st_products = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$st_revenue  = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status <> 'cancelled'")->fetchColumn();

$categories = $pdo->query('SELECT * FROM categories ORDER BY id')->fetchAll();
$products   = $pdo->query(
    'SELECT p.*, c.name AS category_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     ORDER BY p.id DESC'
)->fetchAll();

$edit_product = null;
if ($edit_id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$edit_id]);
    $edit_product = $stmt->fetch();
    $active_panel = 'products';
}

$all_orders = $pdo->query(
    'SELECT o.*, u.email, CONCAT(u.first_name, " ", u.last_name) AS buyer_name,
            GROUP_CONCAT(CONCAT(p.name, " (x", oi.quantity, ")") SEPARATOR ", ") AS items_list
     FROM orders o
     JOIN users u ON u.id = o.user_id
     LEFT JOIN order_items oi ON oi.order_id = o.id
     LEFT JOIN products p ON p.id = oi.product_id
     GROUP BY o.id
     ORDER BY o.created_at DESC'
)->fetchAll();

$all_users = $pdo->query(
    "SELECT u.id, u.first_name, u.last_name, u.email, u.role, u.created_at,
            COUNT(DISTINCT o.id) AS orders_count,
            COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS total_spent
     FROM users u
     LEFT JOIN orders o ON o.user_id = u.id AND o.status <> 'cancelled'
     LEFT JOIN order_items oi ON oi.order_id = o.id
     GROUP BY u.id
     ORDER BY total_spent DESC"
)->fetchAll();

$cat_revenue = $pdo->query(
    "SELECT c.name AS category,
            COUNT(DISTINCT o.id) AS orders_count,
            COALESCE(SUM(oi.quantity), 0) AS units_sold,
            COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS revenue
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     LEFT JOIN order_items oi ON oi.product_id = p.id
     LEFT JOIN orders o ON o.id = oi.order_id AND o.status <> 'cancelled'
     GROUP BY c.id, c.name
     ORDER BY revenue DESC"
)->fetchAll();

$seller_stats = $pdo->query(
    "SELECT s.id, CONCAT(s.first_name, ' ', s.last_name) AS seller,
            COUNT(DISTINCT p.id) AS products_count,
            COALESCE(SUM(oi.quantity), 0) AS units_sold,
            COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS revenue,
            (SELECT ROUND(AVG(r.rating), 2) FROM reviews r JOIN products p2 ON p2.id = r.product_id WHERE p2.seller_id = s.id) AS avg_rating
     FROM users s
     LEFT JOIN products p ON p.seller_id = s.id
     LEFT JOIN order_items oi ON oi.product_id = p.id
     LEFT JOIN orders o ON o.id = oi.order_id AND o.status <> 'cancelled'
     WHERE s.role IN ('seller', 'admin')
     GROUP BY s.id
     ORDER BY revenue DESC"
)->fetchAll();
?>

<section class="section">
  <div class="container layout-side">
    <aside class="glass side-menu">
      <h3 style="margin-bottom:10px;">Admin Panel</h3>
      <a href="?panel=dashboard" class="<?= $active_panel === 'dashboard' ? 'active' : '' ?>" data-panel="dashboard">Dashboard & SQL</a>
      <a href="?panel=products" class="<?= $active_panel === 'products' ? 'active' : '' ?>" data-panel="products">Products (CRUD)</a>
      <a href="?panel=orders" class="<?= $active_panel === 'orders' ? 'active' : '' ?>" data-panel="orders">Orders</a>
      <a href="?panel=users" class="<?= $active_panel === 'users' ? 'active' : '' ?>" data-panel="users">Users</a>
    </aside>

    <div>
      <div class="panel stack <?= $active_panel === 'dashboard' ? 'active' : '' ?>" id="panel-dashboard">
        <h1 class="section-title">Platform <span class="gradient-text">Overview</span></h1>
        <div class="stat-grid">
          <div class="glass stat"><strong><?= $st_users ?></strong><span class="muted">Total Users</span></div>
          <div class="glass stat"><strong><?= $st_orders ?></strong><span class="muted">Total Orders</span></div>
          <div class="glass stat"><strong><?= $st_products ?></strong><span class="muted">Total Products</span></div>
          <div class="glass stat"><strong>$<?= number_format($st_revenue, 2) ?></strong><span class="muted">Total Revenue</span></div>
        </div>

        <div class="glass">
          <h2 class="section-title">Revenue by Category (SQL GROUP BY + SUM)</h2>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Category</th><th>Orders</th><th>Units Sold</th><th>Revenue ($)</th></tr></thead>
              <tbody>
                <?php foreach ($cat_revenue as $cr): ?>
                  <tr>
                    <td><strong><?= e($cr['category']) ?></strong></td>
                    <td><?= (int)$cr['orders_count'] ?></td>
                    <td><?= (int)$cr['units_sold'] ?> units</td>
                    <td class="price">$<?= number_format((float)$cr['revenue'], 2) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="glass">
          <h2 class="section-title">Seller Performance Report (Multi-JOIN + Subquery)</h2>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Seller</th><th>Products</th><th>Units Sold</th><th>Avg Rating</th><th>Revenue ($)</th></tr></thead>
              <tbody>
                <?php foreach ($seller_stats as $ss): ?>
                  <tr>
                    <td><?= e($ss['seller']) ?></td>
                    <td><?= (int)$ss['products_count'] ?></td>
                    <td><?= (int)$ss['units_sold'] ?></td>
                    <td class="stars">★ <?= e($ss['avg_rating'] ?? '5.0') ?></td>
                    <td class="price">$<?= number_format((float)$ss['revenue'], 2) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="panel stack <?= $active_panel === 'products' ? 'active' : '' ?>" id="panel-products">
        <form action="<?= $edit_product ? 'actions/edit_product_action.php' : 'actions/add_product_action.php' ?>" method="POST" class="glass" novalidate>
          <h2 class="section-title"><?= $edit_product ? 'Edit Product (#' . (int)$edit_product['id'] . ')' : 'Add New Product' ?></h2>
          <?php if ($edit_product): ?>
            <input type="hidden" name="id" value="<?= (int)$edit_product['id'] ?>">
          <?php endif; ?>

          <div class="form-row">
            <div class="form-group">
              <label for="pName">Product Name *</label>
              <input type="text" id="pName" name="name" value="<?= old('name', $edit_product['name'] ?? '') ?>" required>
              <?= fieldError('name') ?>
            </div>
            <div class="form-group">
              <label for="pCategory">Category *</label>
              <select id="pCategory" name="category_id" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $cat): ?>
                  <?php $sel_cat = (int)old('category_id', $edit_product['category_id'] ?? 0); ?>
                  <option value="<?= (int)$cat['id'] ?>" <?= $sel_cat === (int)$cat['id'] ? 'selected' : '' ?>>
                    <?= e($cat['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <?= fieldError('category_id') ?>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="pPrice">Price ($) *</label>
              <input type="number" id="pPrice" name="price" step="0.01" value="<?= old('price', $edit_product['price'] ?? '') ?>">
              <?= fieldError('price') ?>
            </div>
            <div class="form-group">
              <label for="pStock">Stock Quantity *</label>
              <input type="number" id="pStock" name="stock" value="<?= old('stock', $edit_product['stock'] ?? '10') ?>">
              <?= fieldError('stock') ?>
            </div>
          </div>

          <div class="form-group">
            <label for="pImage">Image Path *</label>
            <input type="text" id="pImage" name="image" value="<?= old('image', $edit_product['image'] ?? 'images/products/product-1.jpg') ?>">
            <?= fieldError('image') ?>
          </div>

          <div class="form-group">
            <label for="pFeatures">Features (comma-separated)</label>
            <input type="text" id="pFeatures" name="features" value="<?= old('features', $edit_product['features'] ?? '') ?>" placeholder="Durable, Lightweight, 1-Year Warranty">
          </div>

          <div class="form-group">
            <label for="pDesc">Description *</label>
            <textarea id="pDesc" name="description" rows="3"><?= old('description', $edit_product['description'] ?? '') ?></textarea>
            <?= fieldError('description') ?>
          </div>

          <div class="actions">
            <button type="submit" class="btn"><?= $edit_product ? 'Update Product' : 'Save Product' ?></button>
            <?php if ($edit_product): ?>
              <a href="admin.php?panel=products" class="btn btn-outline">Cancel</a>
            <?php endif; ?>
          </div>
        </form>

        <div class="glass">
          <h2 class="section-title">Product List (<?= count($products) ?>)</h2>
          <div class="table-wrap">
            <table>
              <thead><tr><th>ID</th><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($products as $p): ?>
                  <tr>
                    <td>#<?= (int)$p['id'] ?></td>
                    <td><img class="thumb" src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>"></td>
                    <td><?= e($p['name']) ?></td>
                    <td><?= e($p['category_name']) ?></td>
                    <td>$<?= number_format((float)$p['price'], 2) ?></td>
                    <td><?= (int)$p['stock'] ?></td>
                    <td class="actions">
                      <a href="admin.php?panel=products&edit=<?= (int)$p['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                      <form action="actions/delete_product_action.php" method="POST" class="js-confirm-delete" style="display:inline;">
                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="panel glass <?= $active_panel === 'orders' ? 'active' : '' ?>" id="panel-orders">
        <h2 class="section-title">Manage Orders (<?= count($all_orders) ?>)</h2>
        <div class="table-wrap">
          <table>
            <thead><tr><th>ID</th><th>Customer</th><th>Date</th><th>Items</th><th>Total</th><th>Status (Live AJAX)</th></tr></thead>
            <tbody>
              <?php foreach ($all_orders as $ord): ?>
                <tr>
                  <td>#<?= (int)$ord['id'] ?></td>
                  <td><?= e($ord['buyer_name']) ?><br><small class="muted"><?= e($ord['email']) ?></small></td>
                  <td><?= e(substr($ord['created_at'], 0, 16)) ?></td>
                  <td><?= e($ord['items_list']) ?></td>
                  <td><strong>$<?= number_format((float)$ord['total_amount'], 2) ?></strong></td>
                  <td>
                    <select class="js-order-status" data-order-id="<?= (int)$ord['id'] ?>" <?= $ord['status'] === 'cancelled' ? 'disabled' : '' ?>>
                      <?php foreach (ORDER_STATUSES as $st): ?>
                        <option value="<?= e($st) ?>" <?= $ord['status'] === $st ? 'selected' : '' ?>>
                          <?= e(orderStatusLabel($st)) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="panel glass <?= $active_panel === 'users' ? 'active' : '' ?>" id="panel-users">
        <h2 class="section-title">Registered Users & Activity (<?= count($all_users) ?>)</h2>
        <div class="table-wrap">
          <table>
            <thead><tr><th>ID</th><th>Full Name</th><th>Email</th><th>Role</th><th>Orders</th><th>Total Spent</th><th>Joined</th></tr></thead>
            <tbody>
              <?php foreach ($all_users as $u): ?>
                <tr>
                  <td>#<?= (int)$u['id'] ?></td>
                  <td><?= e($u['first_name'] . ' ' . $u['last_name']) ?></td>
                  <td><?= e($u['email']) ?></td>
                  <td><span class="badge"><?= e($u['role']) ?></span></td>
                  <td><?= (int)$u['orders_count'] ?></td>
                  <td class="price">$<?= number_format((float)$u['total_spent'], 2) ?></td>
                  <td><?= e(substr($u['created_at'], 0, 10)) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>