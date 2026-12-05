<?php
require_once __DIR__ . '/includes/bootstrap.php';

$role = $_SESSION['role'] ?? 'guest';
$isLoggedIn = isset($_SESSION['user_id']);

// Fetch all published campus events
$events = $pdo->query("
    SELECT *
    FROM events
    WHERE event_status = 'published'
    ORDER BY event_date ASC
")->fetchAll();

// Fetch allocated stalls and vendor info grouped by event_id
$stallsByEvent = [];
$stallStmt = $pdo->query("
    SELECT
        s.event_id,
        s.stall_number,
        s.stall_location,
        vp.business_name,
        ea.product_category
    FROM stalls s
    JOIN vendor_profiles vp ON s.vendor_id = vp.vendor_id
    LEFT JOIN event_applications ea
        ON ea.event_id = s.event_id
        AND ea.vendor_id = s.vendor_id
    ORDER BY s.stall_number ASC
");
foreach ($stallStmt->fetchAll() as $row) {
    $stallsByEvent[(int)$row['event_id']][] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Events &amp; Stalls | Campus Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #E8F6F3;
            color: #1A2E2E;
        }
        .cm-navbar {
            background-color: #0A3636;
        }
        .cm-banner {
            background: linear-gradient(135deg, #0A3636 0%, #0D7377 100%);
            color: #ffffff;
            border-radius: 14px;
        }
        .btn-teal {
            background-color: #0D7377;
            color: #ffffff;
            border: none;
        }
        .btn-teal:hover {
            background-color: #0A3636;
            color: #ffffff;
        }
        .badge-mint {
            background-color: #CCF2EA;
            color: #0A3636;
        }
        .stall-pill {
            background-color: #F4FBF9;
            border-left: 4px solid #0D7377;
        }
    </style>
</head>
<body>

<!-- Shared Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-dark cm-navbar shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="web.php">Campus Marketplace</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="web.php">Marketplace</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="events.php">Campus Events</a>
                </li>

                <?php if ($role === 'vendor'): ?>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold" href="vendor/events.php" style="color:#CCF2EA;">
                            My Event Stalls
                        </a>
                    </li>
                <?php elseif ($role === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold" href="admin/events.php" style="color:#CCF2EA;">
                            Manage Events
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if ($isLoggedIn): ?>
                    <span class="badge badge-mint px-3 py-2">
                        Role: <?= htmlspecialchars(ucfirst($role), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline-light btn-sm">Login</a>
                    <a href="register.php" class="btn btn-light btn-sm fw-semibold" style="color:#0A3636;">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<div class="container pb-5">

    <!-- Page Header -->
    <div class="cm-banner p-4 mb-4 shadow-sm d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h2 class="fw-bold mb-1">Campus Pop-Up Events &amp; Vendor Stalls</h2>
            <p class="mb-0 opacity-90">See upcoming campus markets, venue locations, and which student vendors have confirmed stalls.</p>
        </div>
        <div>
            <?php if ($role === 'vendor'): ?>
                <a href="vendor/events.php" class="btn btn-light fw-semibold" style="color:#0A3636;">Apply for a Stall</a>
            <?php elseif ($role === 'admin'): ?>
                <a href="admin/events.php" class="btn btn-light fw-semibold" style="color:#0A3636;">Create / Manage Events</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Events List -->
    <?php if (empty($events)): ?>
        <div class="alert bg-white border-0 shadow-sm">
            No campus events are currently published. Check back soon!
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($events as $event): ?>
                <?php $eventStalls = $stallsByEvent[(int)$event['event_id']] ?? []; ?>
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <span class="badge badge-mint mb-2">
                                        <?= htmlspecialchars($event['venue'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <h4 class="fw-bold mb-1" style="color:#0A3636;">
                                        <?= htmlspecialchars($event['event_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </h4>
                                </div>
                                <span class="badge bg-dark px-3 py-2">
                                    <?= htmlspecialchars(date('M j, Y \a\t g:i A', strtotime($event['event_date'])), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>

                            <p class="text-muted mb-4">
                                <?= nl2br(htmlspecialchars($event['description'] ?? '', ENT_QUOTES, 'UTF-8')) ?>
                            </p>

                            <h6 class="fw-bold mb-3" style="color:#0A3636;">
                                Confirmed Vendor Stalls (<?= count($eventStalls) ?>)
                            </h6>

                            <?php if (empty($eventStalls)): ?>
                                <p class="small text-muted mb-0">No vendor stalls allocated yet for this event.</p>
                            <?php else: ?>
                                <div class="row g-3">
                                    <?php foreach ($eventStalls as $stall): ?>
                                        <div class="col-md-4">
                                            <div class="p-3 rounded stall-pill h-100">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="fw-bold" style="color:#0A3636;">
                                                        <?= htmlspecialchars($stall['business_name'], ENT_QUOTES, 'UTF-8') ?>
                                                    </span>
                                                    <span class="badge badge-mint">
                                                        Stall <?= htmlspecialchars($stall['stall_number'], ENT_QUOTES, 'UTF-8') ?>
                                                    </span>
                                                </div>
                                                <?php if (!empty($stall['product_category'])): ?>
                                                    <div class="small fw-semibold" style="color:#0D7377;">
                                                        <?= htmlspecialchars($stall['product_category'], ENT_QUOTES, 'UTF-8') ?>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="small text-muted">
                                                    Location: <?= htmlspecialchars($stall['stall_location'], ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<!-- Campus Shopper Helper AI Widget -->
<script src="assets/js/ai_chat.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>