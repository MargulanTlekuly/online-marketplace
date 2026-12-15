<?php
// actions/add_review_action.php — Add or update a product review
require_once '../config/db_connect.php';
require_once '../includes/session_auth.php';

requireLogin('../login.php');
requirePost('../catalog.php');

$product_id = (int)($_POST['product_id'] ?? 0);
$rating     = (int)($_POST['rating'] ?? 0);
$comment    = trim($_POST['comment'] ?? '');

$errors = [];
if ($rating < 1 || $rating > 5) {
    $errors['rating'] = 'Please select a rating between 1 and 5';
}
if (mb_strlen($comment) < 10 || mb_strlen($comment) > 500) {
    $errors['comment'] = 'Review comment must be between 10 and 500 characters';
}

if (!empty($errors)) {
    redirectWithErrors('../details.php?id=' . $product_id, $errors, $_POST);
}

$stmt = $pdo->prepare(
    'INSERT INTO reviews (product_id, user_id, rating, comment)
     VALUES (?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), created_at = NOW()'
);
$stmt->execute([$product_id, currentUserId(), $rating, $comment]);

setFlash('success', 'Your review has been saved!');
redirectTo('../details.php?id=' . $product_id);