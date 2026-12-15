<?php
// order_functions.php — Shared transaction logic for changing order status

const ORDER_STATUSES = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];

function changeOrderStatus($pdo, $orderId, $newStatus) {
    if (!in_array($newStatus, ORDER_STATUSES, true)) {
        throw new RuntimeException('Invalid order status');
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
        $stmt->execute([$orderId]);
        $current = $stmt->fetchColumn();

        if ($current === false) throw new RuntimeException('Order not found');
        if ($current === 'cancelled') throw new RuntimeException('Cannot modify a cancelled order');

        $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$newStatus, $orderId]);

        if ($newStatus === 'cancelled') {
            $stmt = $pdo->prepare(
                'UPDATE products p JOIN order_items oi ON oi.product_id = p.id
                 SET p.stock = p.stock + oi.quantity WHERE oi.order_id = ?'
            );
            $stmt->execute([$orderId]);
        }
        if ($newStatus === 'delivered') {
            $stmt = $pdo->prepare("UPDATE payments SET status = 'paid', paid_at = NOW() WHERE order_id = ? AND status = 'pending'");
            $stmt->execute([$orderId]);
        }
        $pdo->commit();
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $ex;
    }
}

function orderStatusLabel($status) {
    $labels = [
        'pending'   => 'Pending',
        'confirmed' => 'Confirmed',
        'shipped'   => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled'
    ];
    return $labels[$status] ?? ucfirst($status);
}