<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/currency_helper.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add real product from MySQL to cart
if (isset($_GET['add'])) {
    $productId = (int)$_GET['add'];
    $stmt = $pdo->prepare("SELECT product_id FROM products WHERE product_id = ? AND availability_status = 'available'");
    $stmt->execute([$productId]);
    if ($stmt->fetch()) {
        $_SESSION['cart'][$productId] = ($_SESSION['cart'][$productId] ?? 0) + 1;
    }
    header("Location: cart.php");
    exit;
}

// Remove product
if (isset($_GET['remove'])) {
    $productId = (int)$_GET['remove'];
    unset($_SESSION['cart'][$productId]);
    header("Location: cart.php");
    exit;
}

// Update quantities
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['quantity'] ?? [] as $id => $qty) {
        $id = (int)$id;
        $qty = max(1, (int)$qty);
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id] = $qty;
        }
    }
    header("Location: cart.php");
    exit;
}

$cartItems = [];
$totalGhs = 0.0;

if (!empty($_SESSION['cart'])) {
    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("
        SELECT p.*, vp.business_name
        FROM products p
        JOIN vendor_profiles vp ON p.vendor_id = vp.vendor_id
        WHERE p.product_id IN ($placeholders)
    ");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $row) {
        $pid = (int)$row['product_id'];
        $qty = $_SESSION['cart'][$pid];
        $sub = (float)$row['price'] * $qty;
        $totalGhs += $sub;
        $cartItems[] = [
            'product'  => $row,
            'quantity' => $qty,
            'subtotal' => $sub,
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart | Campus Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #E8F6F3; color: #1A2E2E; }
        .btn-teal { background-color: #0D7377; color: #fff; border: none; }
        .btn-teal:hover { background-color: #0A3636; color: #fff; }
    </style>
</head>
<body>

<?php include __DIR__ . '/includes/navbar.php'; ?>

<div class="container pb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0" style="color:#0A3636;">My Shopping Cart</h2>
        <a href="web.php" class="btn btn-outline-dark btn-sm">&larr; Continue Shopping</a>
    </div>

    <?php if (empty($cartItems)): ?>
        <div class="card border-0 shadow-sm p-5 text-center" style="border-radius:16px;">
            <h5 class="fw-bold mb-2">Your shopping cart is empty</h5>
            <p class="text-muted mb-3">Browse student stores on your campus and add items to get started.</p>
            <div><a href="web.php" class="btn btn-teal px-4">Explore Campus Marketplace</a></div>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm p-4" style="border-radius:16px;">
            <form method="POST">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Vendor</th>
                                <th>Unit Price</th>
                                <th style="width:120px;">Quantity</th>
                                <th>Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($cartItems as $item): $p = $item['product']; ?>
                            <tr>
                                <td class="fw-semibold" style="color:#0A3636;"><?= htmlspecialchars($p['product_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="small text-muted"><?= htmlspecialchars($p['business_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars(formatMoney((float)$p['price']), ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <input type="number" name="quantity[<?= (int)$p['product_id'] ?>]"
                                           value="<?= (int)$item['quantity'] ?>" min="1" class="form-control form-control-sm">
                                </td>
                                <td class="fw-bold" style="color:#0D7377;"><?= htmlspecialchars(formatMoney($item['subtotal']), ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <a href="cart.php?remove=<?= (int)$p['product_id'] ?>" class="btn btn-outline-danger btn-sm">Remove</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3 pt-3 border-top">
                    <button type="submit" class="btn btn-outline-secondary">Update Quantities</button>
                    <div class="d-flex align-items-center gap-3">
                        <h4 class="fw-bold mb-0" style="color:#0A3636;">
                            Total: <?= htmlspecialchars(formatMoney($totalGhs), ENT_QUOTES, 'UTF-8') ?>
                        </h4>
                        <a href="checkout.php" class="btn btn-teal fw-semibold px-4">Proceed to Checkout &rarr;</a>
                    </div>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>