<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/currency_helper.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'vendor') {
    die("Access denied. Please log in as a vendor.");
}

$vendorId = (int)($_SESSION['vendor_id'] ?? 0);
if ($vendorId === 0) {
    $vStmt = $pdo->prepare("SELECT vendor_id FROM vendor_profiles WHERE user_id = ? LIMIT 1");
    $vStmt->execute([(int)$_SESSION['user_id']]);
    $vendorId = (int)$vStmt->fetchColumn();
}

$stmt = $pdo->prepare("
    SELECT DISTINCT o.order_id, o.user_id, o.total_amount, o.order_status, o.created_at, u.full_name AS buyer_name
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.order_id
    JOIN users u ON o.user_id = u.user_id
    WHERE oi.vendor_id = ?
    ORDER BY o.created_at DESC, o.order_id DESC
");
$stmt->execute([$vendorId]);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Orders | Campus Marketplace</title>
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
    <h2 class="fw-bold mb-4" style="color:#0A3636;">Vendor Order Management</h2>

    <?php if (empty($orders)): ?>
        <div class="alert bg-white border-0 shadow-sm p-4">You have no customer orders yet.</div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($orders as $order): ?>
                <?php
                    $itStmt = $pdo->prepare("
                        SELECT oi.*, p.product_name
                        FROM order_items oi
                        JOIN products p ON oi.product_id = p.product_id
                        WHERE oi.order_id = ? AND oi.vendor_id = ?
                    ");
                    $itStmt->execute([(int)$order['order_id'], $vendorId]);
                    $items = $itStmt->fetchAll();
                ?>
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm p-4 h-100" style="border-radius:16px;">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="fw-bold mb-0" style="color:#0A3636;">Order #<?= (int)$order['order_id'] ?></h5>
                            <span class="badge" style="background-color:#0D7377; color:#fff;">
                                <?= htmlspecialchars(strtoupper(str_replace('_', ' ', $order['order_status'])), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                        <p class="small text-muted mb-2">
                            Buyer: <strong><?= htmlspecialchars($order['buyer_name'], ENT_QUOTES, 'UTF-8') ?></strong> &bull;
                            Total: <strong><?= htmlspecialchars(formatMoney((float)$order['total_amount']), ENT_QUOTES, 'UTF-8') ?></strong>
                        </p>

                        <ul class="small mb-3">
                            <?php foreach ($items as $it): ?>
                                <li><?= htmlspecialchars($it['product_name'], ENT_QUOTES, 'UTF-8') ?> &times; <?= (int)$it['quantity'] ?></li>
                            <?php endforeach; ?>
                        </ul>

                        <form action="update_order.php" method="POST" class="d-flex gap-2 mt-auto pt-2">
                            <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
                            <select name="status" class="form-select form-select-sm" required>
                                <option value="confirmed">Confirmed</option>
                                <option value="ready_for_pickup">Ready for Pickup</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                            <button type="submit" class="btn btn-teal btn-sm">Update</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>