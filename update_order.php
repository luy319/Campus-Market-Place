<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/notification_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SESSION['role'] ?? '') !== 'vendor') {
    header("Location: vendor_orders.php");
    exit;
}

$orderId = (int)($_POST['order_id'] ?? 0);
$newStatus = $_POST['status'] ?? '';

$allowed = ['pending', 'confirmed', 'ready_for_pickup', 'completed', 'cancelled'];
if (!in_array($newStatus, $allowed, true) || $orderId <= 0) {
    exit("Invalid order update.");
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    exit("Order not found.");
}

$upd = $pdo->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
$upd->execute([$newStatus, $orderId]);

$messages = [
    'confirmed'        => 'Your order has been confirmed by the vendor.',
    'ready_for_pickup' => 'Your order is ready for campus pickup!',
    'completed'        => 'Your order has been completed.',
    'cancelled'        => 'Your order was cancelled.',
];

createNotification(
    $pdo,
    (int)$order['user_id'],
    "Order #{$orderId} Update",
    $messages[$newStatus] ?? 'Order status updated.',
    'order',
    'orders.php'
);

header("Location: vendor_orders.php");
exit;