<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/currency_helper.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

function getStatusMessage(string $status): string {
    $messages = [
        'pending'          => 'Your order is awaiting vendor confirmation.',
        'confirmed'        => 'Your order has been confirmed and is being prepared.',
        'ready_for_pickup' => 'Your order is ready for campus pickup.',
        'completed'        => 'Your order has been completed.',
        'cancelled'        => 'Your order has been cancelled.',
    ];
    return $messages[$status] ?? 'Processing order.';
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, order_id DESC");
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
                    $oid = (int)$order['order_id'];
                    $status = $order['order_status'] ?? 'pending';
                    $itStmt = $pdo->prepare("
                        SELECT oi.*, p.product_name, vp.business_name
                        FROM order_items oi
                        JOIN products p ON oi.product_id = p.product_id
                        JOIN vendor_profiles vp ON oi.vendor_id = vp.vendor_id
                        WHERE oi.order_id = ?
                    ");
                    $itStmt->execute([$oid]);
                    $items = $itStmt->fetchAll();
                ?>
                <div class="card border-0 shadow-sm p-4" style="border-radius:16px;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="fw-bold mb-0" style="color:#0A3636;">Order #<?= $oid ?></h5>
                        <span class="badge" style="background-color:#0D7377; color:#fff; padding: 8px 12px;">
                            <?= htmlspecialchars(strtoupper(str_replace('_', ' ', $status)), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                    <div class="small text-muted mb-2">
                        Total: <strong><?= htmlspecialchars(formatMoney((float)$order['total_amount']), ENT_QUOTES, 'UTF-8') ?></strong> &bull;
                        Placed: <?= htmlspecialchars($order['created_at'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <p class="small mb-3" style="color:#0A3636;">
                        <?= htmlspecialchars(getStatusMessage($status), ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <ul class="list-group list-group-flush">
                        <?php foreach ($items as $it): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <strong><?= htmlspecialchars($it['product_name'], ENT_QUOTES, 'UTF-8') ?></strong> &times; <?= (int)$it['quantity'] ?>
                                    <div class="small text-muted">Vendor: <?= htmlspecialchars($it['business_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                </div>
                                <span class="fw-semibold" style="color:#0D7377;">
                                    <?= htmlspecialchars(formatMoney((float)$it['unit_price'] * (int)$it['quantity']), ENT_QUOTES, 'UTF-8') ?>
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