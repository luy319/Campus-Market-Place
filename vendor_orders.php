<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/currency_helper.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

function getStatusMessage(string $status): string {
    $messages = [
        'pending'          => 'Your order is awaiting vendor approval.',
        'accepted'         => 'Your order has been accepted.',
        'preparing'        => 'Your order is being prepared.',
        'ready'            => 'Your order is ready for pickup.',
        'out_for_delivery' => 'Your order is out for delivery.',
        'completed'        => 'Your order has been completed.',
        'rejected'         => 'Your order has been rejected.',
        'cancelled'        => 'Your order has been cancelled.',
    ];
    return $messages[$status] ?? 'Processing order.';
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE buyer_id = ? ORDER BY created_at DESC");
$stmt->execute([(int)$_SESSION['user_id']]);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders | Campus Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #E8F6F3; color: #1A2E2E; }
        .badge-mint { background-color: #CCF2EA; color: #0A3636; }
    </style>
</head>
<body>

<?php include __DIR__ . '/includes/navbar.php'; ?>

<div class="container pb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0" style="color:#0A3636;">My Orders</h2>
        <a href="web.php" class="btn btn-outline-dark btn-sm">&larr; Back to Marketplace</a>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">Your order has been placed successfully!</div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <div class="alert bg-white border-0 shadow-sm p-4">You have not placed any orders yet.</div>
    <?php else: ?>
        <div class="d-grid gap-4">
            <?php foreach ($orders as $order): ?>
                <?php
                    $itStmt = $pdo->prepare("
                        SELECT oi.*, vp.business_name
                        FROM order_items oi
                        JOIN vendor_profiles vp ON oi.vendor_id = vp.vendor_id
                        WHERE oi.order_id = ?
                    ");
                    $itStmt->execute([(int)$order['order_id']]);
                    $items = $itStmt->fetchAll();
                ?>
                <div class="card border-0 shadow-sm p-4" style="border-radius:16px;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="fw-bold mb-0" style="color:#0A3636;">Order #<?= (int)$order['order_id'] ?></h5>
                        <span class="badge badge-mint px-3 py-2"><?= htmlspecialchars(ucfirst($order['fulfilment']), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="small text-muted mb-3">
                        Total: <strong><?= htmlspecialchars(formatMoney((float)$order['total_amount']), ENT_QUOTES, 'UTF-8') ?></strong> &bull;
                        Payment: <?= htmlspecialchars(str_replace('_', ' ', ucfirst($order['payment_method'])), ENT_QUOTES, 'UTF-8') ?>
                        <?php if ($order['fulfilment'] === 'delivery' && !empty($order['delivery_address'])): ?>
                            &bull; Location: <?= htmlspecialchars($order['delivery_address'], ENT_QUOTES, 'UTF-8') ?>
                        <?php endif; ?>
                    </div>

                    <ul class="list-group list-group-flush">
                        <?php foreach ($items as $it): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <strong><?= htmlspecialchars($it['product_name'], ENT_QUOTES, 'UTF-8') ?></strong> &times; <?= (int)$it['quantity'] ?>
                                    <div class="small text-muted">
                                        Vendor: <?= htmlspecialchars($it['business_name'], ENT_QUOTES, 'UTF-8') ?> &mdash;
                                        <?= htmlspecialchars(getStatusMessage($it['item_status']), ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>
                                <span class="badge" style="background-color:#0D7377; color:#fff;">
                                    <?= htmlspecialchars(strtoupper(str_replace('_', ' ', $it['item_status'])), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>