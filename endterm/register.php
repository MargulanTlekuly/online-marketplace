<?php
$page_title = 'Register — NeoCraft Market';
require_once 'includes/header.php';
?>

<section class="section">
  <div class="container">
    <form id="registerForm" action="actions/register_action.php" method="POST" enctype="multipart/form-data" class="glass form-card wide" novalidate>
      <h1 class="section-title center-text">Create <span class="gradient-text">Account</span></h1>

      <div class="form-row">
        <div class="form-group">
          <label for="firstName">First Name *</label>
          <input type="text" id="firstName" name="first_name" value="<?= old('first_name') ?>" placeholder="Margo">
          <?= fieldError('first_name') ?>
        </div>
        <div class="form-group">
          <label for="lastName">Last Name *</label>
          <input type="text" id="lastName" name="last_name" value="<?= old('last_name') ?>" placeholder="Akhmetova">
          <?= fieldError('last_name') ?>
        </div>
      </div>

      <div class="form-group">
        <label for="email">Email *</label>
        <input type="email" id="email" name="email" value="<?= old('email') ?>" placeholder="student@email.com">
        <?= fieldError('email') ?>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="password">Password *</label>
          <input type="password" id="password" name="password" placeholder="At least 6 characters">
          <?= fieldError('password') ?>
        </div>
        <div class="form-group">
          <label for="confirmPassword">Confirm Password *</label>
          <input type="password" id="confirmPassword" name="confirm_password" placeholder="••••••••">
          <?= fieldError('confirm_password') ?>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="phone">Phone Number <span class="optional">(optional)</span></label>
          <input type="tel" id="phone" name="phone" value="<?= old('phone') ?>" placeholder="+77011234567">
          <?= fieldError('phone') ?>
        </div>
        <div class="form-group">
          <label for="birthDate">Date of Birth <span class="optional">(optional)</span></label>
          <input type="date" id="birthDate" name="birth_date" value="<?= old('birth_date') ?>">
          <?= fieldError('birth_date') ?>
        </div>
      </div>

      <div class="form-group">
        <label for="photo">Profile Photo <span class="optional">(JPG/PNG/WEBP, ≤ 500 KB)</span></label>
        <input type="file" id="photo" name="photo" accept="image/*">
        <?= fieldError('photo') ?>
      </div>

      <div class="form-group">
        <label class="checkbox-row" for="terms">
          <input type="checkbox" id="terms" name="terms" value="1"> I agree to the Terms & Conditions *
        </label>
        <?= fieldError('terms') ?>
      </div>

      <button type="submit" class="btn btn-block">Register</button>
      <p class="form-footer">Already have an account? <a href="login.php">Login</a></p>
    </form>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>