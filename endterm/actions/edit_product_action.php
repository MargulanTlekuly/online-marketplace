<?php
// actions/edit_product_action.php — Admin CRUD: Update product
require_once '../config/db_connect.php';
require_once '../includes/session_auth.php';
require_once '../includes/validators.php';

requireAdmin('../login.php');
requirePost('../admin.php');

$product_id = (int)($_POST['id'] ?? 0);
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
if ($product_id <= 0) {
    $errors['id'] = 'Invalid product ID';
}
validateProductData($errors, $pdo, $data);

if (!empty($errors)) {
    redirectWithErrors('../admin.php?panel=products&edit=' . $product_id, $errors, $data);
}

$stmt = $pdo->prepare(
    'UPDATE products
     SET category_id = ?, name = ?, description = ?, features = ?, price = ?, stock = ?, image = ?
     WHERE id = ?'
);
$stmt->execute([
    $data['category_id'],
    $data['name'],
    $data['description'],
    $data['features'] !== '' ? $data['features'] : null,
    (float)$data['price'],
    (int)$data['stock'],
    $data['image'],
    $product_id
]);

setFlash('success', 'Product updated successfully!');
redirectTo('../admin.php?panel=products');