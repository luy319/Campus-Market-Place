<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/notification_helper.php';

// Ensure the user is logged in as a vendor
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'vendor') {
    die("Access denied. Please log in with a vendor account.");
}

// Get vendor profile
$vendorStmt = $pdo->prepare("
    SELECT vendor_id, business_name, approval_status
    FROM vendor_profiles
    WHERE user_id = ?
");
$vendorStmt->execute([$_SESSION['user_id']]);
$vendor = $vendorStmt->fetch();

if (!$vendor) {
    die("Vendor profile not found.");
}

$message = "";

// Handle stall application
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_event'])) {
    if ($vendor['approval_status'] !== 'approved') {
        $message = "Your vendor account must be approved before applying for event stalls.";
    } else {
        $eventId = (int)($_POST['event_id'] ?? 0);
        $category = trim($_POST['product_category'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if ($eventId <= 0 || $category === '') {
            $message = "Please select an event and enter your product category.";
        } else {
            try {
                // Confirm that the event is published
                $eventCheck = $pdo->prepare("
                    SELECT event_id, event_name
                    FROM events
                    WHERE event_id = ?
                    AND event_status = 'published'
                ");
                $eventCheck->execute([$eventId]);
                $targetEvent = $eventCheck->fetch();

                if (!$targetEvent) {
                    $message = "This event is not available for applications.";
                } else {
                    // Prevent duplicate applications
                    $existing = $pdo->prepare("
                        SELECT application_id
                        FROM event_applications
                        WHERE event_id = ?
                        AND vendor_id = ?
                    ");
                    $existing->execute([$eventId, $vendor['vendor_id']]);

                    if ($existing->fetch()) {
                        $message = "You have already applied for this event.";
                    } else {
                        $insert = $pdo->prepare("
                            INSERT INTO event_applications
                            (event_id, vendor_id, product_category, notes)
                            VALUES (?, ?, ?, ?)
                        ");
                        $insert->execute([
                            $eventId,
                            $vendor['vendor_id'],
                            $category,
                            $notes
                        ]);

                        // Notify admin account(s)
                        $adminStmt = $pdo->query("SELECT user_id FROM users WHERE role = 'admin' LIMIT 1");
                        $adminUser = $adminStmt->fetch();
                        if ($adminUser) {
                            createNotification(
                                $pdo,
                                (int)$adminUser['user_id'],
                                "New Stall Application",
                                "{$vendor['business_name']} applied for a stall at {$targetEvent['event_name']}.",
                                'event',
                                'admin/events.php'
                            );
                        }

                        $message = "Your stall application has been submitted successfully.";
                    }
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $message = "Unable to submit your application. Please try again.";
            }
        }
    }
}

// Fetch published events
$events = $pdo->query("
    SELECT *
    FROM events
    WHERE event_status = 'published'
    ORDER BY event_date ASC
")->fetchAll();

// Fetch this vendor's applications
$appStmt = $pdo->prepare("
    SELECT
        ea.application_id,
        ea.application_status,
        ea.product_category,
        ea.notes,
        e.event_name,
        e.event_date,
        e.venue,
        s.stall_number,
        s.stall_location
    FROM event_applications ea
    JOIN events e ON ea.event_id = e.event_id
    LEFT JOIN stalls s
        ON s.event_id = ea.event_id
        AND s.vendor_id = ea.vendor_id
    WHERE ea.vendor_id = ?
    ORDER BY ea.created_at DESC
");
$appStmt->execute([$vendor['vendor_id']]);
$applications = $appStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Events | Campus Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #E8F6F3; }
        .cm-header { background-color: #0A3636; color: #ffffff; }
        .btn-teal { background-color: #0D7377; color: #ffffff; border: none; }
        .btn-teal:hover { background-color: #0A3636; color: #ffffff; }
        .table-teal th { background-color: #0A3636 !important; color: #ffffff !important; }
    </style>
</head>
<body>

<div class="cm-header py-3 mb-4 shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <h3 class="fw-bold mb-0">Campus Events &amp; Stalls</h3>
            <small class="opacity-75">Vendor Portal &bull; <?= htmlspecialchars($vendor['business_name'], ENT_QUOTES, 'UTF-8') ?></small>
        </div>
        <a href="../events.php" class="btn btn-outline-light btn-sm">View Marketplace Events</a>
    </div>
</div>

<div class="container pb-5">
    <?php if ($message !== ''): ?>
        <div class="alert alert-info"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($vendor['approval_status'] !== 'approved'): ?>
        <div class="alert alert-warning">
            Your vendor account is currently
            <strong><?= htmlspecialchars($vendor['approval_status'], ENT_QUOTES, 'UTF-8') ?></strong>.
            You can view events, but you cannot apply for stalls until your account is approved.
        </div>
    <?php endif; ?>

    <h4 class="fw-bold mb-3" style="color:#0A3636;">Available Campus Events</h4>

    <?php if (empty($events)): ?>
        <div class="alert alert-secondary">There are no published campus events at the moment.</div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($events as $event): ?>
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h5 class="fw-bold" style="color:#0A3636;">
                                <?= htmlspecialchars($event['event_name'], ENT_QUOTES, 'UTF-8') ?>
                            </h5>
                            <p class="text-muted small mb-1">
                                <strong>Venue:</strong> <?= htmlspecialchars($event['venue'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <p class="text-muted small mb-2">
                                <strong>Date:</strong> <?= htmlspecialchars($event['event_date'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <p><?= nl2br(htmlspecialchars($event['description'] ?? '', ENT_QUOTES, 'UTF-8')) ?></p>

                            <?php if ($vendor['approval_status'] === 'approved'): ?>
                                <hr>
                                <form method="POST">
                                    <input type="hidden" name="event_id" value="<?= (int)$event['event_id'] ?>">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold small">Product Category</label>
                                        <input type="text" name="product_category" class="form-control form-control-sm" placeholder="e.g. Food, Clothing, Accessories" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold small">Additional Notes</label>
                                        <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Tell us about your products"></textarea>
                                    </div>
                                    <button type="submit" name="apply_event" value="1" class="btn btn-teal btn-sm">
                                        Apply for Stall
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <hr class="my-5">

    <h4 class="fw-bold mb-3" style="color:#0A3636;">My Stall Applications</h4>

    <?php if (empty($applications)): ?>
        <p class="text-muted">You have not submitted any stall applications yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-hover bg-white shadow-sm">
                <thead class="table-teal">
                    <tr>
                        <th>Event</th>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Stall Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $application): ?>
                        <tr>
                            <td><?= htmlspecialchars($application['event_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($application['event_date'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($application['product_category'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($application['application_status'] === 'approved'): ?>
                                    <span class="badge bg-success">Approved</span>
                                <?php elseif ($application['application_status'] === 'rejected'): ?>
                                    <span class="badge bg-danger">Rejected</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($application['stall_number']): ?>
                                    <strong>Stall:</strong> <?= htmlspecialchars($application['stall_number'], ENT_QUOTES, 'UTF-8') ?><br>
                                    <strong>Location:</strong> <?= htmlspecialchars($application['stall_location'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                <?php else: ?>
                                    <span class="text-muted">Not yet allocated</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>