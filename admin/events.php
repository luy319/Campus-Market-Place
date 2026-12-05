
<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/notification_helper.php';

// Only logged-in administrators can access this page
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    die("Access denied. Please log in as an administrator.");
}

$flash = "";

// Handle event creation
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'create_event'
) {
    $name = trim($_POST['event_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $venue = trim($_POST['venue'] ?? '');
    $eventDate = $_POST['event_date'] ?? '';

    if ($name === '' || $description === '' || $venue === '' || $eventDate === '') {
        $flash = "Please complete all event details.";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO events
                (created_by, event_name, description, venue, event_date, event_status)
                VALUES (?, ?, ?, ?, ?, 'published')
            ");

            $stmt->execute([
                $_SESSION['user_id'],
                $name,
                $description,
                $venue,
                $eventDate
            ]);

            $flash = "Event published successfully!";

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $flash = "Unable to publish the event. Please try again.";
        }
    }
}

// Handle stall application approval or rejection
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'review_application'
) {
    $appId = (int)($_POST['application_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $stallNumber = trim($_POST['stall_number'] ?? '');
    $stallLocation = trim($_POST['stall_location'] ?? '');

    if (!in_array($decision, ['approved', 'rejected'], true)) {
        $flash = "Invalid application decision.";

    } elseif ($decision === 'approved' && ($stallNumber === '' || $stallLocation === '')) {
        $flash = "Please provide the stall number and location.";

    } else {
        try {
            $pdo->beginTransaction();

            $infoStmt = $pdo->prepare("
                SELECT
                    ea.event_id,
                    ea.vendor_id,
                    ea.application_status,
                    vp.user_id,
                    vp.business_name,
                    e.event_name
                FROM event_applications ea
                JOIN vendor_profiles vp ON ea.vendor_id = vp.vendor_id
                JOIN events e ON ea.event_id = e.event_id
                WHERE ea.application_id = ?
                FOR UPDATE
            ");

            $infoStmt->execute([$appId]);
            $app = $infoStmt->fetch();

            if (!$app || $app['application_status'] !== 'pending') {
                throw new Exception("Application not found or already processed.");
            }

            // Update application status and review details
            $updateStmt = $pdo->prepare("
                UPDATE event_applications
                SET application_status = ?,
                    reviewed_by = ?,
                    reviewed_at = NOW()
                WHERE application_id = ?
            ");

            $updateStmt->execute([
                $decision,
                $_SESSION['user_id'],
                $appId
            ]);

            if ($decision === 'approved') {

                // Allocate a stall
                $stallStmt = $pdo->prepare("
                    INSERT INTO stalls
                    (event_id, vendor_id, stall_number, stall_location)
                    VALUES (?, ?, ?, ?)
                ");

                $stallStmt->execute([
                    $app['event_id'],
                    $app['vendor_id'],
                    $stallNumber,
                    $stallLocation
                ]);

                createNotification(
                    $pdo,
                    (int)$app['user_id'],
                    "Stall Application Approved",
                    "Your application for {$app['event_name']} has been approved. Your stall is {$stallNumber}, located at {$stallLocation}.",
                    'stall'
                );

                $flash = "Approved {$app['business_name']} and allocated stall {$stallNumber}.";

            } else {

                createNotification(
                    $pdo,
                    (int)$app['user_id'],
                    "Stall Application Update",
                    "Your application for {$app['event_name']} was not approved at this time.",
                    'stall'
                );

                $flash = "Application from {$app['business_name']} rejected.";
            }

            $pdo->commit();

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());
            $flash = "Unable to process the application. Check the application and stall details.";
        }
    }
}

// Fetch all events
$events = $pdo->query("
    SELECT *
    FROM events
    ORDER BY event_date ASC
")->fetchAll();

// Fetch all vendor applications and stall allocations
$applications = $pdo->query("
    SELECT
        ea.*,
        e.event_name,
        vp.business_name,
        s.stall_number,
        s.stall_location
    FROM event_applications ea
    JOIN events e ON ea.event_id = e.event_id
    JOIN vendor_profiles vp ON ea.vendor_id = vp.vendor_id
    LEFT JOIN stalls s
        ON s.event_id = ea.event_id
        AND s.vendor_id = ea.vendor_id
    ORDER BY ea.created_at DESC
")->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Events | Campus Marketplace</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="container pb-5">

    <h3 class="fw-bold mb-4">Campus Event Administration</h3>

    <?php if ($flash !== ''): ?>
        <div class="alert alert-info">
            <?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">

        <!-- Create Event -->
        <div class="col-md-4">

            <div class="card shadow-sm">

                <div class="card-header bg-primary text-white fw-bold">
                    Create Campus Event
                </div>

                <div class="card-body">

                    <form method="POST">

                        <input type="hidden" name="action" value="create_event">

                        <div class="mb-3">
                            <label class="form-label">Event Name</label>
                            <input type="text" name="event_name" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Venue</label>
                            <input type="text" name="venue" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Event Date and Time</label>
                            <input type="datetime-local" name="event_date" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3" required></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            Publish Event
                        </button>

                    </form>

                </div>
            </div>

        </div>

        <!-- Vendor Applications -->
        <div class="col-md-8">

            <div class="card shadow-sm mb-4">

                <div class="card-header bg-dark text-white fw-bold">
                    Vendor Stall Applications
                </div>

                <div class="card-body table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>
                            <tr>
                                <th>Event</th>
                                <th>Vendor</th>
                                <th>Category / Notes</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($applications)): ?>

                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    No vendor applications yet.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($applications as $app): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($app['event_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($app['business_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($app['product_category'], ENT_QUOTES, 'UTF-8') ?>

                                        <div class="small text-muted">
                                            <?= htmlspecialchars($app['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    </td>

                                    <td>

                                        <?php if ($app['application_status'] === 'approved'): ?>

                                            <span class="badge bg-success">
                                                Approved
                                                (<?= htmlspecialchars($app['stall_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>)
                                            </span>

                                        <?php elseif ($app['application_status'] === 'rejected'): ?>

                                            <span class="badge bg-danger">Rejected</span>

                                        <?php else: ?>

                                            <span class="badge bg-warning text-dark">Pending</span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <?php if ($app['application_status'] === 'pending'): ?>

                                            <form method="POST" class="d-flex flex-column gap-2">

                                                <input type="hidden" name="action" value="review_application">

                                                <input type="hidden" name="application_id"
                                                       value="<?= (int)$app['application_id'] ?>">

                                                <input type="text" name="stall_number"
                                                       class="form-control form-control-sm"
                                                       placeholder="Stall number">

                                                <input type="text" name="stall_location"
                                                       class="form-control form-control-sm"
                                                       placeholder="Stall location">

                                                <button type="submit" name="decision"
                                                        value="approved"
                                                        class="btn btn-success btn-sm">
                                                    Approve
                                                </button>

                                                <button type="submit" name="decision"
                                                        value="rejected"
                                                        class="btn btn-outline-danger btn-sm">
                                                    Reject
                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <small class="text-muted">
                                                <?= htmlspecialchars($app['stall_location'] ?? 'Processed', ENT_QUOTES, 'UTF-8') ?>
                                            </small>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>
            </div>

            <!-- Published Events -->
            <div class="card shadow-sm">

                <div class="card-header fw-bold">
                    Published Campus Events
                </div>

                <ul class="list-group list-group-flush">

                    <?php foreach ($events as $event): ?>

                        <li class="list-group-item d-flex justify-content-between align-items-center">

                            <div>

                                <div class="fw-bold">
                                    <?= htmlspecialchars($event['event_name'], ENT_QUOTES, 'UTF-8') ?>
                                </div>

                                <div class="small text-muted">
                                    <?= htmlspecialchars($event['venue'], ENT_QUOTES, 'UTF-8') ?>
                                    |
                                    <?= htmlspecialchars($event['event_date'], ENT_QUOTES, 'UTF-8') ?>
                                </div>

                            </div>

                            <span class="badge bg-info text-dark">
                                <?= htmlspecialchars(strtoupper($event['event_status']), ENT_QUOTES, 'UTF-8') ?>
                            </span>

                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
