<?php
require_once __DIR__ . '/includes/bootstrap.php';

$role = $_SESSION['role'] ?? 'guest';
$isLoggedIn = isset($_SESSION['user_id']);

// Fetch featured active products (safe fallback if products table is empty)
$products = [];
try {
    $prodStmt = $pdo->query("
        SELECT p.*, vp.business_name
        FROM products p
        LEFT JOIN vendor_profiles vp ON p.vendor_id = vp.vendor_id
        ORDER BY p.created_at DESC
        LIMIT 8
    ");
    $products = $prodStmt->fetchAll();
} catch (Throwable $e) {
    $products = [];
}

// Fetch upcoming published campus events
$upcomingEvents = [];
try {
    $evStmt = $pdo->query("
        SELECT *
        FROM events
        WHERE event_status = 'published'
        ORDER BY event_date ASC
        LIMIT 3
    ");
    $upcomingEvents = $evStmt->fetchAll();
} catch (Throwable $e) {
    $upcomingEvents = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Marketplace | Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #E8F6F3;
            color: #1A2E2E;
        }
        .cm-navbar {
            background-color: #0A3636;
        }
        .cm-hero {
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
    </style>
</head>
<body>

<!-- Main Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-dark cm-navbar shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="web.php">Campus Marketplace</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link active" href="web.php">Marketplace</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="events.php">Campus Events</a>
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

    <!-- Hero Banner -->
    <div class="cm-hero p-4 p-md-5 mb-5 shadow-sm">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <span class="badge badge-mint mb-2">Student &amp; Campus Vendor Hub</span>
                <h1 class="fw-bold mb-3">Shop Campus Vendors &amp; Explore Pop-Up Stalls</h1>
                <p class="mb-4 opacity-90">
                    Discover food, handmade crafts, fashion, and essentials from verified student entrepreneurs—or check who is setting up a stall at the next campus pop-up market.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="events.php" class="btn btn-light fw-semibold" style="color:#0A3636;">
                        Browse Campus Events &amp; Stalls
                    </a>
                    <?php if ($role === 'vendor'): ?>
                        <a href="vendor/events.php" class="btn btn-outline-light">Apply for an Event Stall</a>
                    <?php elseif ($role === 'admin'): ?>
                        <a href="admin/events.php" class="btn btn-outline-light">Open Admin Event Portal</a>
                    <?php elseif (!$isLoggedIn): ?>
                        <a href="login.php" class="btn btn-outline-light">Sign In to Manage Stalls</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Campus Events Preview -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0" style="color:#0A3636;">Upcoming Campus Events</h4>
        <a href="events.php" class="text-decoration-none fw-semibold" style="color:#0D7377;">View all events &rarr;</a>
    </div>

    <?php if (empty($upcomingEvents)): ?>
        <div class="alert bg-white border-0 shadow-sm mb-5">
            No published campus events yet. Log in as an <strong>Admin</strong> to publish the first event!
        </div>
    <?php else: ?>
        <div class="row g-4 mb-5">
            <?php foreach ($upcomingEvents as $ev): ?>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <span class="badge badge-mint mb-2"><?= htmlspecialchars($ev['venue'], ENT_QUOTES, 'UTF-8') ?></span>
                            <h5 class="fw-bold" style="color:#0A3636;">
                                <?= htmlspecialchars($ev['event_name'], ENT_QUOTES, 'UTF-8') ?>
                            </h5>
                            <p class="small text-muted mb-2"><?= htmlspecialchars($ev['event_date'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php $evDesc = $ev['description'] ?? ''; ?>
                            <p class="small mb-3"><?= htmlspecialchars(strlen($evDesc) > 110 ? substr($evDesc, 0, 107) . '...' : $evDesc, ENT_QUOTES, 'UTF-8') ?></p>
                            <a href="events.php" class="btn btn-teal btn-sm">View Stalls &amp; Vendors</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Featured Products Section -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0" style="color:#0A3636;">Featured Campus Products</h4>
        <span class="small text-muted">Ask <strong>Campus Shopper Helper</strong> in the bottom-right corner for recommendations</span>
    </div>

    <?php if (empty($products)): ?>
        <div class="alert bg-white border-0 shadow-sm">
            No products listed yet. Use the AI assistant in the bottom-right corner to explore campus events and vendor stalls!
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($products as $prod): ?>
                <div class="col-sm-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex flex-column">
                            <small class="text-muted mb-1">
                                <?= htmlspecialchars($prod['business_name'] ?? 'Campus Vendor', ENT_QUOTES, 'UTF-8') ?>
                            </small>
                            <h6 class="fw-bold" style="color:#0A3636;">
                                <?= htmlspecialchars($prod['name'] ?? $prod['product_name'] ?? 'Item', ENT_QUOTES, 'UTF-8') ?>
                            </h6>
                            <?php $prodDesc = $prod['description'] ?? ''; ?>
                            <p class="small text-muted flex-grow-1">
                                <?= htmlspecialchars(strlen($prodDesc) > 80 ? substr($prodDesc, 0, 77) . '...' : $prodDesc, ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <div class="fw-bold" style="color:#0D7377;">
                                GHS <?= number_format((float)($prod['price'] ?? 0), 2) ?>
                            </div>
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