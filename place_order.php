<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/notification_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['cart']) || !isset($_SESSION['user_id'])) {
    header("Location: cart.php");
    exit;
}

$fulfilment = $_POST['fulfilment'] ?? '';
$paymentMethod = $_POST['payment_method'] ?? '';

if (!in_array($fulfilment, ['pickup', 'delivery'], true) ||
    !in_array($paymentMethod, ['mobile_money', 'cash'], true)) {
    exit("Invalid checkout information.");
}

$address = trim($_POST['delivery_address'] ?? '');
$instructions = trim($_POST['delivery_instructions'] ?? '');

if ($fulfilment === 'delivery' && $address === '') {
    exit("Please enter your delivery location.");
}

$ids = array_map('intval', array_keys($_SESSION['cart']));
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("
    SELECT p.*, vp.user_id AS vendor_user_id
    FROM products p
    JOIN vendor_profiles vp ON p.vendor_id = vp.vendor_id
    WHERE p.product_id IN ($placeholders)
");
$stmt->execute($ids);
$products = $stmt->fetchAll();

if (empty($products)) {
    header("Location: cart.php");
    exit;
}

try {
    $pdo->beginTransaction();

    $total = 0.0;
    $vendorUsersToNotify = [];
    foreach ($products as $p) {
        $qty = $_SESSION['cart'][(int)$p['product_id']];
        $total += (float)$p['price'] * $qty;
        $vendorUsersToNotify[(int)$p['vendor_user_id']] = true;
    }

    $orderStmt = $pdo->prepare("
        INSERT INTO orders (buyer_id, total_amount, fulfilment, delivery_address, delivery_instructions, payment_method)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $orderStmt->execute([
        (int)$_SESSION['user_id'],
        $total,
        $fulfilment,
        $fulfilment === 'delivery' ? $address : null,
        $instructions !== '' ? $instructions : null,
        $paymentMethod
    ]);
    $orderId = (int)$pdo->lastInsertId();

    $itemStmt = $pdo->prepare("
        INSERT INTO order_items (order_id, product_id, vendor_id, product_name, price, quantity)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    foreach ($products as $p) {
        $pid = (int)$p['product_id'];
        $qty = $_SESSION['cart'][$pid];
        $itemStmt->execute([
            $orderId,
            $pid,
            (int)$p['vendor_id'],
            $p['product_name'],
            (float)$p['price'],
            $qty
        ]);
    }

    foreach (array_keys($vendorUsersToNotify) as $vUserId) {
        createNotification(
            $pdo,
            $vUserId,
            "New Campus Order #{$orderId}",
            "You received a new {$fulfilment} order (#{$orderId}).",
            'order',
            'vendor_orders.php'
        );
    }

    $pdo->commit();
    $_SESSION['cart'] = [];
    header("Location: orders.php?success=1");
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    exit("Unable to place order. Please try again.");
}