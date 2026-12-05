<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/dev_session.php';
require_once __DIR__ . '/../includes/notification_helper.php';
require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SESSION['role'] !== 'vendor') {
    die("Access denied. Switch to Vendor role in the top bar.");
}

// Resolve vendor_id from logged-in user_id
$vStmt = $pdo->prepare("SELECT * FROM vendor_profiles WHERE user_id = :uid");
$vStmt->execute([':uid' => $_SESSION['user_id']]);
$vendor = $vStmt->fetch();

if (!$vendor || $vendor['approval_status'] !== 'approved') {
    die("Only approved vendors can apply for campus event stalls.");
}

$flash = '';

// Handle Stall Application Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['event_id'])) {
    $eventId  = (int) $_POST['event_id'];
    $category = trim($_POST['product_category']);
    $notes    = trim($_POST['notes']);

    try {
        $stmt = $pdo->prepare("
            INSERT INTO event_applications (event_id, vendor_id, product_category, notes, application_status)
            VALUES (:eid, :vid, :cat, :notes, 'pending')
        ");
        $stmt->execute([
            ':eid'   => $eventId,
            ':vid'   => $vendor['vendor_id'],
            ':cat'   => $category,
            ':notes' => $notes
        ]);

        // Notify Staff Admin (user_id = 1)
        createNotification(
            $pdo,
            1,
            "New Stall Application",
            "{$vendor['business_name']} applied for a stall at Event #{$eventId}.",
            'application',
            $eventId
        );

        $flash = "Stall application submitted! You will be notified once staff review it.";
    } catch (PDOException $e) {
        $flash = "You have already applied for this event.";
    }
}

// Fetch Published Events + Current Vendor's Application/Stall Status
$stmt = $pdo->prepare("
    SELECT e.*, ea.application_status, ea.product_category, s.stall_number, s.stall_location
    FROM events e
    LEFT JOIN event_applications ea ON e.event_id = ea.event_id AND ea.vendor_id = :vid1
    LEFT JOIN stalls s ON e.event_id = s.event_id AND s.vendor_id = :vid2
    WHERE e.event_status = 'published'
    ORDER BY e.event_date ASC
");
$stmt->execute([':vid1' => $vendor['vendor_id'], ':vid2' => $vendor['vendor_id']]);
$events = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Vendor Event Stalls | Campus Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="container pb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-0">Campus Events & Stall Applications</h4>
            <small class="text-muted">Applying as: <strong><?= htmlspecialchars($vendor['business_name']) ?></strong></small>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-info"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <?php foreach ($events as $ev): ?>
            <div class="col-md-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="card-title fw-bold"><?= htmlspecialchars($ev['event_name']) ?></h5>
                        <p class="card-text text-muted small"><?= htmlspecialchars($ev['description']) ?></p>
                        <ul class="list-unstyled small mb-3">
                            <li><strong>Venue:</strong> <?= htmlspecialchars($ev['venue']) ?></li>
                            <li><strong>Event Date:</strong> <?= $ev['event_date'] ?></li>
                            <li><strong>Apply Before:</strong> <?= $ev['registration_deadline'] ?></li>
                        </ul>

                        <?php if ($ev['application_status']): ?>
                            <div class="p-3 rounded bg-light border">
                                <div><strong>Application Status:</strong>
                                    <span class="badge bg-<?= $ev['application_status'] === 'approved' ? 'success' : ($ev['application_status'] === 'rejected' ? 'danger' : 'warning text-dark') ?>">
                                        <?= strtoupper($ev['application_status']) ?>
                                    </span>
                                </div>
                                <?php if ($ev['application_status'] === 'approved' && $ev['stall_number']): ?>
                                    <div class="mt-1 text-success fw-bold">
                                        Assigned Stall: <?= htmlspecialchars($ev['stall_number']) ?> (<?= htmlspecialchars($ev['stall_location']) ?>)
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php elseif (strtotime($ev['registration_deadline']) < time()): ?>
                            <div class="alert alert-secondary py-2 mb-0 small">Registration deadline has passed.</div>
                        <?php else: ?>
                            <form method="POST" class="border-top pt-3">
                                <input type="hidden" name="event_id" value="<?= $ev['event_id'] ?>">
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Product Category for Stall</label>
                                    <select name="product_category" class="form-select form-select-sm" required>
                                        <option value="Food and Beverages">Food and Beverages</option>
                                        <option value="Beadwork and Handmade Crafts">Beadwork and Handmade Crafts</option>
                                        <option value="Beauty and Personal Care">Beauty and Personal Care</option>
                                        <option value="Fashion and Clothing">Fashion and Clothing</option>
                                        <option value="Electronics and Accessories">Electronics and Accessories</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Special requests (e.g., power outlet, table space)">
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">Apply for a Stall</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>