<?php
// actions/delete_product_action.php — Admin CRUD: Delete product
require_once '../config/db_connect.php';
require_once '../includes/session_auth.php';

requireAdmin('../login.php');
requirePost('../admin.php');

$product_id = (int)($_POST['id'] ?? 0);

if ($product_id > 0) {
    try {
        $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$product_id]);
        setFlash('success', 'Product deleted successfully');
    } catch (PDOException $ex) {
        setFlash('error', 'Cannot delete product because it is referenced in existing orders (set stock to 0 instead)');
    }
}

redirectTo('../admin.php?panel=products');