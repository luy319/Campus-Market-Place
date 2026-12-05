
<?php
require_once 'setup.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: checkout.php");
    exit;
}

if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

$fulfilment = $_POST['fulfilment'] ?? '';
$payment_method = $_POST['payment_method'] ?? '';

$allowed_fulfilment = ['pickup', 'delivery'];
$allowed_payment = ['mobile_money', 'cash'];

if (!in_array($fulfilment, $allowed_fulfilment, true) ||
    !in_array($payment_method, $allowed_payment, true)) {
    exit("Invalid checkout information.");
}

$address = trim($_POST['delivery_address'] ?? '');
$instructions = trim($_POST['delivery_instructions'] ?? '');

if ($fulfilment === 'delivery' && $address === '') {
    exit("Please enter your delivery location.");
}

$total = 0;
$vendor_orders = [];

// Group products by vendor
foreach ($_SESSION['cart'] as $id => $quantity) {

    if (!isset($_SESSION['products'][$id])) {
        continue;
    }

    $product = $_SESSION['products'][$id];

    $vendor_id = $product['vendor_id'];

    $subtotal = $product['price'] * $quantity;

    $total += $subtotal;

    if (!isset($vendor_orders[$vendor_id])) {

        $vendor_orders[$vendor_id] = [
            'vendor_id' => $vendor_id,
            'items' => [],
            'status' => 'pending'
        ];
    }

    $vendor_orders[$vendor_id]['items'][] = [
        'product_id' => $id,
        'product_name' => $product['name'],
        'price' => $product['price'],
        'quantity' => $quantity,
        'subtotal' => $subtotal
    ];
}

// Generate order number
$order_id = count($_SESSION['orders']) + 1;

// Save the main order
$_SESSION['orders'][$order_id] = [

    'order_id' => $order_id,
    'buyer_id' => $_SESSION['user_id'],
    'vendor_orders' => array_values($vendor_orders),
    'total' => $total,
    'fulfilment' => $fulfilment,
    'delivery_address' => $fulfilment === 'delivery' ? $address : '',
    'delivery_instructions' => $instructions,
    'payment_method' => $payment_method,
    'payment_status' => 'pending',
    'order_status' => 'pending',
    'created_at' => date('Y-m-d H:i:s')

];

// Save confirmation information
$_SESSION['last_order_id'] = $order_id;

// Empty shopping cart
$_SESSION['cart'] = [];

header("Location: orders.php?success=1");
exit;

?>
