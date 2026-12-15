<?php
// api/ajax_order_status.php — Asynchronous order status update for Admin Panel
$is_api = true;
require_once '../config/db_connect.php';
require_once '../includes/session_auth.php';
require_once '../includes/order_functions.php';

requireAdminJson();

$input      = getInput();
$order_id   = (int)($input['order_id'] ?? 0);
$new_status = $input['status'] ?? '';

try {
    changeOrderStatus($pdo, $order_id, $new_status);
    jsonResponse([
        'success'      => true,
        'message'      => 'Order #' . $order_id . ' status updated to "' . orderStatusLabel($new_status) . '"',
        'status'       => $new_status,
        'status_label' => orderStatusLabel($new_status)
    ]);
} catch (Exception $ex) {
    jsonResponse(['success' => false, 'message' => $ex->getMessage()], 400);
}