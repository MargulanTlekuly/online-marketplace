<?php
// actions/add_product_action.php — Admin CRUD: Create product
require_once '../config/db_connect.php';
require_once '../includes/session_auth.php';
require_once '../includes/validators.php';

requireAdmin('../login.php');
requirePost('../admin.php');

$data = [
    'name'        => trim($_POST['name'] ?? ''),
    'category_id' => (int)($_POST['category_id'] ?? 0),
    'price'       => trim($_POST['price'] ?? ''),
    'stock'       => trim($_POST['stock'] ?? ''),
    'image'       => trim($_POST['image'] ?? ''),
    'features'    => trim($_POST['features'] ?? ''),
    'description' => trim($_POST['description'] ?? '')
];

$errors = [];
validateProductData($errors, $pdo, $data);

if (!empty($errors)) {
    redirectWithErrors('../admin.php?panel=products', $errors, $data);
}

$stmt = $pdo->prepare(
    'INSERT INTO products (seller_id, category_id, name, description, features, price, stock, image)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    currentUserId(),
    $data['category_id'],
    $data['name'],
    $data['description'],
    $data['features'] !== '' ? $data['features'] : null,
    (float)$data['price'],
    (int)$data['stock'],
    $data['image']
]);

setFlash('success', 'New product added successfully!');
redirectTo('../admin.php?panel=products');