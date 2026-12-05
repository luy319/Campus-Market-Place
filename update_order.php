
<?php
require_once 'setup.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: vendor_orders.php");
    exit;
}

$order_id = (int) ($_POST['order_id'] ?? 0);
$vendor_index = (int) ($_POST['vendor_index'] ?? -1);
$new_status = $_POST['status'] ?? '';

// Temporary vendor ID for testing
$vendor_id = 101;

$allowed_statuses = [
    'accepted',
    'preparing',
    'ready',
    'out_for_delivery',
    'completed',
    'rejected'
];

if (!in_array($new_status, $allowed_statuses, true)) {
    exit("Invalid order status.");
}

if (!isset($_SESSION['orders'][$order_id]['vendor_orders'][$vendor_index])) {
    exit("Order not found.");
}

$order = &$_SESSION['orders'][$order_id];

$vendor_order = &$order['vendor_orders'][$vendor_index];

// Check vendor ownership
if ($vendor_order['vendor_id'] != $vendor_id) {
    exit("You are not authorised to update this order.");
}

// Prevent invalid fulfilment statuses
if ($order['fulfilment'] === 'pickup' &&
    $new_status === 'out_for_delivery') {
    exit("Invalid status for pickup.");
}

if ($order['fulfilment'] === 'delivery' &&
    $new_status === 'ready') {
    exit("Use out for delivery for delivery orders.");
}

// Update status
$vendor_order['status'] = $new_status;

// Update overall order status
$statuses = array_column($order['vendor_orders'], 'status');

if (count(array_filter($statuses, fn($s) => $s === 'completed')) === count($statuses)) {
    $order['order_status'] = 'completed';
} elseif (in_array('rejected', $statuses, true)) {
    $order['order_status'] = 'partially_rejected';
} else {
    $order['order_status'] = 'processing';
}

// Create student notification
$messages = [
    'accepted' => 'Your order has been accepted.',
    'preparing' => 'Your order is being prepared.',
    'ready' => 'Your order is ready for pickup.',
    'out_for_delivery' => 'Your order is out for delivery.',
    'completed' => 'Your order has been completed.',
    'rejected' => 'Your order has been rejected.'
];

if (!isset($_SESSION['notifications'])) {
    $_SESSION['notifications'] = [];
}

$_SESSION['notifications'][] = [
    'buyer_id' => $order['buyer_id'],
    'order_id' => $order_id,
    'message' => $messages[$new_status],
    'created_at' => date('Y-m-d H:i:s'),
    'read' => false
];

unset($vendor_order, $order);

header("Location: vendor_orders.php");
exit;

?>
