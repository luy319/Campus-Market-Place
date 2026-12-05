<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/notification_helper.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    die("Access denied. Please log in as an administrator.");
}

$flash = "";

// Handle event creation (now includes campus & optional image_url)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_event') {
    $name = trim($_POST['event_name'] ?? '');
    $campus = trim($_POST['campus'] ?? 'Ashesi University');
    $description = trim($_POST['description'] ?? '');
    $venue = trim($_POST['venue'] ?? '');
    $eventDate = $_POST['event_date'] ?? '';
    $imageUrl = trim($_POST['image_url'] ?? '');

    if ($name === '' || $campus === '' || $description === '' || $venue === '' || $eventDate === '') {
        $flash = "Please complete all required event details.";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO events
                (created_by, event_name, campus, description, venue, event_date, image_url, event_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'published')
            ");
            $stmt->execute([
                $_SESSION['user_id'],
                $name,
                $campus,
                $description,
                $venue,
                $eventDate,
                $imageUrl !== '' ? $imageUrl : null
            ]);
            $flash = "Event published successfully for {$campus}!";
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $flash = "Unable to publish the event. Please try again.";
        }
    }
}

// Handle stall application approval or rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'review_application') {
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
                    'stall',
                    'vendor/events.php'
                );

                $flash = "Approved {$app['business_name']} and allocated stall {$stallNumber}.";
            } else {
                createNotification(
                    $pdo,
                    (int)$app['user_id'],
                    "Stall Application Update",
                    "Your application for {$app['event_name']} was not approved at this time.",
                    'stall',
                    'vendor/events.php'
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

$events = $pdo->query("SELECT * FROM events ORDER BY event_date ASC")->fetchAll();

$applications = $pdo->query("
    SELECT
        ea.*,
        e.event_name,
        e.campus,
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
    <style>
        body { background-color: #E8F6F3; }
        .cm-header-teal { background-color: #0D7377 !important; color: #ffffff !important; }
        .cm-header-dark { background-color: #0A3636 !important; color: #ffffff !important; }
        .btn-teal { background-color: #0D7377; color: #ffffff; border: none; }
        .btn-teal:hover { background-color: #0A3636; color: #ffffff; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="container pb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0" style="color:#0A3636;">Campus Event Administration</h3>
        <a href="../web.php" class="btn btn-outline-dark btn-sm">&larr; Back to Marketplace</a>
    </div>

    <?php if ($flash !== ''): ?>
        <div class="alert alert-info"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Create Event -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header cm-header-teal fw-bold">Create Campus Event</div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="create_event">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">University / Campus</label>
                            <input type="text" name="campus" list="adminCampuses" class="form-control" value="Ashesi University" required>
                            <datalist id="adminCampuses">
                                <option value="Ashesi University">
                                <option value="KNUST">
                                <option value="University of Ghana (UG)">
                                <option value="University of Cape Town (UCT)">
                            </datalist>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Event Name</label>
                            <input type="text" name="event_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Venue</label>
                            <input type="text" name="venue" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Event Date and Time</label>
                            <input type="datetime-local" name="event_date" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Banner Image URL (Optional)</label>
                            <input type="url" name="image_url" class="form-control" placeholder="https://...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Description</label>
                            <textarea name="description" class="form-control" rows="3" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-teal w-100">Publish Event</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Vendor Applications & Published Events -->
        <div class="col-md-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header cm-header-dark fw-bold">Vendor Stall Applications</div>
                <div class="card-body table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Event &amp; Campus</th>
                                <th>Vendor</th>
                                <th>Category / Notes</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($applications)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">No vendor applications yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($applications as $app): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= htmlspecialchars($app['event_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($app['campus'] ?? '', ENT_QUOTES, 'UTF-8') ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($app['business_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <?= htmlspecialchars($app['product_category'], ENT_QUOTES, 'UTF-8') ?>
                                        <div class="small text-muted"><?= htmlspecialchars($app['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                                    </td>
                                    <td>
                                        <?php if ($app['application_status'] === 'approved'): ?>
                                            <span class="badge bg-success">
                                                Approved (<?= htmlspecialchars($app['stall_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>)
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
                                                <input type="hidden" name="application_id" value="<?= (int)$app['application_id'] ?>">
                                                <input type="text" name="stall_number" class="form-control form-control-sm" placeholder="Stall number">
                                                <input type="text" name="stall_location" class="form-control form-control-sm" placeholder="Stall location">
                                                <button type="submit" name="decision" value="approved" class="btn btn-teal btn-sm">Approve</button>
                                                <button type="submit" name="decision" value="rejected" class="btn btn-outline-danger btn-sm">Reject</button>
                                            </form>
                                        <?php else: ?>
                                            <small class="text-muted"><?= htmlspecialchars($app['stall_location'] ?? 'Processed', ENT_QUOTES, 'UTF-8') ?></small>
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
            <div class="card border-0 shadow-sm">
                <div class="card-header cm-header-dark fw-bold">Published Campus Events</div>
                <ul class="list-group list-group-flush">
                    <?php foreach ($events as $event): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold" style="color:#0A3636;"><?= htmlspecialchars($event['event_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="small text-muted">
                                    <?= htmlspecialchars($event['campus'] ?? 'Ashesi University', ENT_QUOTES, 'UTF-8') ?> &bull;
                                    <?= htmlspecialchars($event['venue'], ENT_QUOTES, 'UTF-8') ?> | <?= htmlspecialchars($event['event_date'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </div>
                            <span class="badge" style="background-color:#CCF2EA; color:#0A3636;">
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