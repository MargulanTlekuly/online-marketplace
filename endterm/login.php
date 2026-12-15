<?php
$page_title = 'Login — NeoCraft Market';
require_once 'includes/header.php';
?>

<section class="section">
  <div class="container">
    <form id="loginForm" action="actions/login_action.php" method="POST" class="glass form-card" novalidate>
      <h1 class="section-title center-text">Welcome <span class="gradient-text">Back</span></h1>

      <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= old('email') ?>" placeholder="student@email.com" required>
        <?= fieldError('email') ?>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="••••••••" required>
        <?= fieldError('password') ?>
      </div>

      <button type="submit" class="btn btn-block">Login</button>

      <p class="form-footer">Don't have an account? <a href="register.php">Register</a></p>
      <p class="form-footer muted">Demo Accounts: student@email.com / 123456 &nbsp;|&nbsp; admin@neocraft.kz / admin123</p>
    </form>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>