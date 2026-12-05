<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/currency_helper.php';

if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$ids = array_map('intval', array_keys($_SESSION['cart']));
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT * FROM products WHERE product_id IN ($placeholders)");
$stmt->execute($ids);

$items = [];
$totalGhs = 0.0;
foreach ($stmt->fetchAll() as $p) {
    $qty = $_SESSION['cart'][(int)$p['product_id']];
    $sub = (float)$p['price'] * $qty;
    $totalGhs += $sub;
    $items[] = ['product' => $p, 'quantity' => $qty, 'subtotal' => $sub];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Campus Marketplace</title>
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
    <h2 class="fw-bold mb-4" style="color:#0A3636;">Checkout</h2>

    <div class="row g-4">
        <div class="col-md-7">
            <div class="card border-0 shadow-sm p-4" style="border-radius:16px;">
                <form action="place_order.php" method="POST">
                    <h5 class="fw-bold mb-3" style="color:#0A3636;">1. Choose Fulfilment Method</h5>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="fulfilment" id="pickupOpt" value="pickup" required>
                        <label class="form-check-label fw-semibold" for="pickupOpt">Campus Pickup (At Vendor Stall / Hostel Point)</label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="radio" name="fulfilment" id="deliveryOpt" value="delivery" required>
                        <label class="form-check-label fw-semibold" for="deliveryOpt">Campus Delivery</label>
                    </div>

                    <div id="deliveryDetails" style="display:none;" class="p-3 rounded mb-4" style="background-color:#F4FBF9;">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Campus Delivery Location</label>
                            <input type="text" name="delivery_address" id="delivery_address" class="form-control"
                                   placeholder="e.g., Akonor Lounge, Hosanna Hostel, Jammie Plaza">
                        </div>
                        <div>
                            <label class="form-label small fw-semibold">Delivery Instructions</label>
                            <textarea name="delivery_instructions" class="form-control" rows="2" placeholder="Call on arrival..."></textarea>
                        </div>
                    </div>

                    <h5 class="fw-bold mb-3" style="color:#0A3636;">2. Payment Method</h5>
                    <select name="payment_method" class="form-select mb-4" required>
                        <option value="">Select payment method</option>
                        <option value="mobile_money">Mobile Money (MoMo)</option>
                        <option value="cash">Cash on Pickup / Delivery</option>
                    </select>

                    <button type="submit" class="btn btn-teal w-100 fw-semibold py-2">Place Order</button>
                </form>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card border-0 shadow-sm p-4" style="border-radius:16px;">
                <h5 class="fw-bold mb-3" style="color:#0A3636;">Order Summary</h5>
                <?php foreach ($items as $it): ?>
                    <div class="d-flex justify-content-between small mb-2">
                        <span><?= htmlspecialchars($it['product']['product_name'], ENT_QUOTES, 'UTF-8') ?> &times; <?= (int)$it['quantity'] ?></span>
                        <span class="fw-semibold"><?= htmlspecialchars(formatMoney($it['subtotal']), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                <?php endforeach; ?>
                <hr>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold">Total</span>
                    <span class="fs-5 fw-bold" style="color:#0D7377;"><?= htmlspecialchars(formatMoney($totalGhs), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const options = document.querySelectorAll('input[name="fulfilment"]');
const deliveryDetails = document.getElementById('deliveryDetails');
const address = document.getElementById('delivery_address');

options.forEach(option => {
    option.addEventListener('change', function() {
        const isDelivery = this.value === 'delivery';
        deliveryDetails.style.display = isDelivery ? 'block' : 'none';
        address.required = isDelivery;
    });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>