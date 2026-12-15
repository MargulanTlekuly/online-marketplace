<?php
$page_title = 'My Profile — NeoCraft Market';
require_once 'includes/header.php';
require_once 'includes/order_functions.php';

requireLogin('login.php');

$user_id = currentUserId();

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$stmt = $pdo->prepare(
    'SELECT o.id, o.created_at, o.total_amount, o.status,
            GROUP_CONCAT(CONCAT(p.name, " (x", oi.quantity, ")") SEPARATOR ", ") AS items_summary
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id = o.id
     LEFT JOIN products p ON p.id = oi.product_id
     WHERE o.user_id = ?
     GROUP BY o.id
     ORDER BY o.created_at DESC'
);
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();
?>

<section class="section">
  <div class="container">
    <h1 class="section-title">My <span class="gradient-text">Profile</span></h1>

    <div class="profile-grid">
      <aside class="glass center-text">
        <div class="avatar">
          <img src="<?= e($user['photo'] ?: 'images/avatar.jpg') ?>" alt="Profile Photo">
        </div>
        <h2><?= e($user['first_name'] . ' ' . $user['last_name']) ?></h2>
        <p class="muted"><?= e($user['email']) ?></p>

        <ul class="profile-info">
          <li><span class="muted">Phone</span><span><?= e($user['phone'] ?: 'Not provided') ?></span></li>
          <li><span class="muted">Birth Date</span><span><?= e($user['birth_date'] ?: 'Not provided') ?></span></li>
          <li><span class="muted">Role</span><span class="badge"><?= e(strtoupper($user['role'])) ?></span></li>
          <li><span class="muted">Joined</span><span><?= e(substr($user['created_at'], 0, 10)) ?></span></li>
        </ul>

        <form action="actions/logout_action.php" method="POST">
          <button type="submit" class="btn btn-danger btn-block">Logout</button>
        </form>
      </aside>

      <div class="stack">
        <form id="profileForm" action="actions/update_profile_action.php" method="POST" class="glass" novalidate>
          <h2 class="section-title">Edit Profile</h2>

          <div class="form-row">
            <div class="form-group">
              <label for="firstName">First Name *</label>
              <input type="text" id="firstName" name="first_name" value="<?= old('first_name', $user['first_name']) ?>">
              <?= fieldError('first_name') ?>
            </div>
            <div class="form-group">
              <label for="lastName">Last Name *</label>
              <input type="text" id="lastName" name="last_name" value="<?= old('last_name', $user['last_name']) ?>">
              <?= fieldError('last_name') ?>
            </div>
          </div>

          <div class="form-group">
            <label for="email">Email (cannot be changed)</label>
            <input type="email" id="email" value="<?= e($user['email']) ?>" disabled>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="phone">Phone Number</label>
              <input type="tel" id="phone" name="phone" value="<?= old('phone', (string)$user['phone']) ?>" placeholder="+77011234567">
              <?= fieldError('phone') ?>
            </div>
            <div class="form-group">
              <label for="birthDate">Date of Birth</label>
              <input type="date" id="birthDate" name="birth_date" value="<?= old('birth_date', (string)$user['birth_date']) ?>">
              <?= fieldError('birth_date') ?>
            </div>
          </div>

          <button type="submit" class="btn">Save Changes</button>
        </form>

        <div class="glass">
          <h2 class="section-title">Order History (<?= count($orders) ?>)</h2>
          <?php if (empty($orders)): ?>
            <p class="muted">No orders yet. <a href="catalog.php" style="color:var(--accent);">Explore Catalog</a></p>
          <?php else: ?>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr><th>ID</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($orders as $ord): ?>
                    <tr>
                      <td><a href="confirmation.php?order_id=<?= (int)$ord['id'] ?>" style="color:var(--accent);">#<?= (int)$ord['id'] ?></a></td>
                      <td><?= e(substr($ord['created_at'], 0, 16)) ?></td>
                      <td><?= e($ord['items_summary']) ?></td>
                      <td><strong>$<?= number_format((float)$ord['total_amount'], 2) ?></strong></td>
                      <td><span class="status <?= e($ord['status']) ?>"><?= e(orderStatusLabel($ord['status'])) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>