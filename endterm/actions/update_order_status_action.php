<?php
// actions/update_order_status_action.php — Update order status via form POST
require_once '../config/db_connect.php';
require_once '../includes/session_auth.php';
require_once '../includes/order_functions.php';

requireAdmin('../login.php');
requirePost('../admin.php');

$order_id   = (int)($_POST['order_id'] ?? 0);
$new_status = $_POST['status'] ?? '';

try {
    changeOrderStatus($pdo, $order_id, $new_status);
    setFlash('success', 'Order #' . $order_id . ' status updated');
} catch (Exception $ex) {
    setFlash('error', $ex->getMessage());
}

redirectTo('../admin.php?panel=orders');