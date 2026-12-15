<?php
$page_title = 'About Us — NeoCraft Market';
require_once 'includes/header.php';
?>

<section class="section">
  <div class="container stack">
    <div class="glass">
      <h1 class="section-title">About <span class="gradient-text">NeoCraft Market</span></h1>
      <p class="muted">NeoCraft Market is a modern online marketplace dedicated to custom gadgets, indie streetwear brands, handmade crafts, and digital assets. Built with Semantic HTML5, CSS3 (Bento Grid & Glassmorphism), Vanilla JavaScript (Fetch API), PHP (PDO Prepared Statements), and MySQL.</p>
    </div>

    <h2 class="section-title">Project Team</h2>
    <div class="bento">
      <div class="glass center-text">
        <div class="avatar"><img src="images/avatar.jpg" alt="Margulan"></div>
        <h3>Margulan</h3>
        <p class="muted">User Authentication, Web Security, Profile Management & UI/UX Layout</p>
      </div>
      <div class="glass center-text">
        <div class="avatar"><img src="images/avatar.jpg" alt="Ramazan"></div>
        <h3>Ramazan</h3>
        <p class="muted">Product Catalog, Live AJAX Search & Filtering, Product Details & Reviews</p>
      </div>
      <div class="glass center-text">
        <div class="avatar"><img src="images/avatar.jpg" alt="Almas"></div>
        <h3>Almas</h3>
        <p class="muted">AJAX Shopping Cart, Transactional Checkout, Admin CRUD & SQL Analytics</p>
      </div>
      <div class="glass center-text">
        <div class="avatar"><img src="images/logo.png" alt="Architecture"></div>
        <h3>10 Tables + 12 Queries</h3>
        <p class="muted">Full relational database schema with ACID transactions</p>
      </div>
    </div>

    <div class="glass">
      <h2 class="section-title">Contact & Policies</h2>
      <p class="muted">Email: support@neocraft.kz &nbsp;|&nbsp; Telegram: @neocraft_market</p>
      <p class="muted">All user passwords are encrypted using bcrypt hashing, and checkout operations are protected by SQL transactions.</p>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>