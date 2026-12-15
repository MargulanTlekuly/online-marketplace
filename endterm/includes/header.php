<?php
// includes/header.php — Shared header
error_reporting(E_ALL);

// Дерекқорға қосылу (қай жерден шақырылса да қатесіз қосылатын абсолюттік жол)
$db_file = __DIR__ . '/../config/db_connect.php';
if (!file_exists($db_file)) {
    $db_file = dirname(__DIR__) . '/config/db_connect.php';
}
require_once $db_file;
require_once __DIR__ . '/session_auth.php';

$current_page = basename($_SERVER['PHP_SELF']);
$page_title   = $page_title ?? 'NeoCraft Market';

$cart_count = 0;
if (isLoggedIn() && isset($pdo)) {
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
    $stmt->execute([currentUserId()]);
    $cart_count = (int)$stmt->fetchColumn();
}

$flash       = getFlash();
$form_errors = $_SESSION['form_errors'] ?? [];
$old_input   = $_SESSION['old_input'] ?? [];
unset($_SESSION['form_errors'], $_SESSION['old_input']);

function old($key, $default = '') {
    global $old_input;
    return htmlspecialchars((string)($old_input[$key] ?? $default), ENT_QUOTES, 'UTF-8');
}
function fieldError($key) {
    global $form_errors;
    if (!empty($form_errors[$key])) {
        return '<span class="error-msg show">' . htmlspecialchars((string)$form_errors[$key], ENT_QUOTES, 'UTF-8') . '</span>';
    }
    return '<span class="error-msg"></span>';
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($page_title) ?></title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

  <header class="navbar">
    <div class="container nav-inner">
      <a href="index.php" class="logo">
        <img src="images/logo.png" alt="NeoCraft logo">
        <span>Neo<b>Craft</b></span>
      </a>

      <nav aria-label="Main Navigation">
        <ul class="nav-links" id="navLinks">
          <li><a href="index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">Home</a></li>
          <li><a href="about.php" class="<?= $current_page === 'about.php' ? 'active' : '' ?>">About</a></li>
          <li><a href="catalog.php" class="<?= in_array($current_page, ['catalog.php', 'details.php']) ? 'active' : '' ?>">Catalog</a></li>
          <?php if (isLoggedIn()): ?>
            <li><a href="profile.php" class="<?= $current_page === 'profile.php' ? 'active' : '' ?>">Profile</a></li>
          <?php endif; ?>
          <?php if (isAdmin()): ?>
            <li><a href="admin.php" class="<?= $current_page === 'admin.php' ? 'active' : '' ?>">Admin</a></li>
          <?php endif; ?>
        </ul>
      </nav>

      <div class="nav-right">
        <a href="checkout.php" class="btn btn-outline btn-sm cart-link">
          Cart<span class="cart-count" id="cartCount"><?= $cart_count ?></span>
        </a>
        <button class="icon-btn" id="themeToggle" type="button" aria-label="Toggle Theme">
          <span class="theme-icon"></span>
        </button>

        <?php if (isLoggedIn()): ?>
          <a href="profile.php" class="user-chip">
            <img class="chip-avatar" src="<?= e($_SESSION['photo'] ?? 'images/avatar.jpg') ?>" alt="Avatar">
            <span><?= e($_SESSION['user_name']) ?></span>
          </a>
          <form action="actions/logout_action.php" method="POST" style="display:inline;">
            <button type="submit" class="btn btn-sm">Logout</button>
          </form>
        <?php else: ?>
          <span class="user-chip">
            <img class="chip-avatar" src="images/avatar.jpg" alt="Guest">
            <span>Guest</span>
          </span>
          <a href="login.php" class="btn btn-sm">Login</a>
        <?php endif; ?>

        <button class="icon-btn burger" id="burgerBtn" type="button" aria-label="Open Menu">
          <span></span><span></span><span></span>
        </button>
      </div>
    </div>
  </header>

  <?php if ($flash): ?>
    <div id="server-flash" data-type="<?= e($flash['type']) ?>" data-message="<?= e($flash['message']) ?>"></div>
  <?php endif; ?>

  <main>