<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/notification_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SESSION['role'] ?? '') !== 'vendor') {
    header("Location: vendor_orders.php");
    exit;
}

$itemId = (int)($_POST['order_item_id'] ?? 0);
$newStatus = $_POST['status'] ?? '';

$allowed = ['accepted', 'preparing', 'ready', 'out_for_delivery', 'completed', 'rejected'];
if (!in_array($newStatus, $allowed, true)) {
    exit("Invalid status.");
}

$stmt = $pdo->prepare("
    SELECT oi.*, o.buyer_id, o.fulfilment
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.order_id
    WHERE oi.order_item_id = ?
");
$stmt->execute([$itemId]);
$row = $stmt->fetch();

if (!$row) {
    exit("Order item not found.");
}

$upd = $pdo->prepare("UPDATE order_items SET item_status = ? WHERE order_item_id = ?");
$upd->execute([$newStatus, $itemId]);

$messages = [
    'accepted'         => 'Your order has been accepted by the vendor.',
    'preparing'        => 'Your order is now being prepared.',
    'ready'            => 'Your order is ready for campus pickup!',
    'out_for_delivery' => 'Your order is out for delivery!',
    'completed'        => 'Your order has been completed.',
    'rejected'         => 'Your order item was rejected by the vendor.',
];

createNotification(
    $pdo,
    (int)$row['buyer_id'],
    "Order #{$row['order_id']} Update",
    "{$row['product_name']}: " . ($messages[$newStatus] ?? 'Status updated.'),
    'order',
    'orders.php'
);

header("Location: vendor_orders.php");
exit;