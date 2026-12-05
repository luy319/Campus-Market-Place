<?php
require_once __DIR__ . '/includes/bootstrap.php';

$currencies = [
    'GHS' => ['symbol' => 'GHS ', 'rate' => 1.0000],
    'USD' => ['symbol' => '$',    'rate' => 0.0850],
    'ZAR' => ['symbol' => 'R ',   'rate' => 1.4803],
    'NGN' => ['symbol' => '₦',    'rate' => 115.0385],
    'KES' => ['symbol' => 'KSh ', 'rate' => 11.0395],
];
$activeCurrencyCode = $_SESSION['currency'] ?? 'GHS';
$activeCurrency = $currencies[$activeCurrencyCode] ?? $currencies['GHS'];

function formatEventPrice(float $ghs, array $curr): string {
    return $curr['symbol'] . number_format($ghs * $curr['rate'], 2);
}

function getEventBanner(array $ev, int $idx): string {
    if (!empty($ev['image_url'])) {
        return $ev['image_url'];
    }
    $name = strtolower($ev['event_name'] ?? '');
    if (str_contains($name, 'night') || str_contains($name, 'evening') || str_contains($name, 'freshers')) {
        return 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=1100&q=80';
    }
    $banners = [
        'https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=1100&q=80',
        'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=1100&q=80',
        'https://images.unsplash.com/photo-1528605248644-14dd04022da1?auto=format&fit=crop&w=1100&q=80',
    ];
    return $banners[$idx % count($banners)];
}

$showAllCampuses = isset($_GET['all']);
$selectedCampus = $showAllCampuses ? null : ($_SESSION['campus'] ?? null);

if ($selectedCampus !== null) {
    $evStmt = $pdo->prepare("
        SELECT * FROM events
        WHERE event_status = 'published' AND LOWER(campus) LIKE LOWER(?)
        ORDER BY event_date ASC
    ");
    $evStmt->execute(['%' . $selectedCampus . '%']);
    $events = $evStmt->fetchAll();
} else {
    $events = $pdo->query("
        SELECT * FROM events
        WHERE event_status = 'published'
        ORDER BY event_date ASC
    ")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upcoming Campus Events | Campus Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #E8F6F3; color: #1A2E2E; }
        .cm-hero {
            background: linear-gradient(135deg, #0A3636 0%, #0D7377 100%);
            color: #ffffff;
            border-radius: 18px;
        }
        .badge-mint { background-color: #CCF2EA; color: #0A3636; }
        .event-banner { height: 220px; width: 100%; object-fit: cover; }
        .stall-card {
            background-color: #F4FBF9;
            border: 1px solid #D1ECE6;
            border-radius: 12px;
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/includes/navbar.php'; ?>

<div class="container pb-5">
    <div class="cm-hero p-4 p-md-5 mb-4 shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="badge badge-mint mb-2">
                <?= $selectedCampus ? htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') : 'All Universities' ?>
            </span>
            <h1 class="fw-bold mb-1">Upcoming Campus Events</h1>
            <p class="mb-0 opacity-90">Discover campus pop-up markets, participating student vendors, and stall locations.</p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($selectedCampus): ?>
                <a href="events.php?all=1" class="btn btn-outline-light btn-sm">Show All Universities</a>
            <?php elseif (!empty($_SESSION['campus'])): ?>
                <a href="events.php" class="btn btn-light btn-sm fw-semibold" style="color:#0A3636;">
                    Filter to <?= htmlspecialchars($_SESSION['campus'], ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endif; ?>
            <a href="web.php" class="btn btn-light btn-sm fw-semibold" style="color:#0A3636;">&larr; Marketplace</a>
        </div>
    </div>

    <?php if (empty($events)): ?>
        <div class="alert bg-white border-0 shadow-sm p-4">
            No published events found<?= $selectedCampus ? ' for <strong>' . htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') . '</strong>' : '' ?> yet.
            <a href="events.php?all=1" class="ms-2 fw-semibold" style="color:#0D7377;">View events across all campuses &rarr;</a>
        </div>
    <?php else: ?>
        <div class="d-grid gap-4">
            <?php foreach ($events as $idx => $ev): ?>
                <?php
                    $stStmt = $pdo->prepare("
                        SELECT s.*, vp.business_name, vp.business_description, ea.product_category
                        FROM stalls s
                        JOIN vendor_profiles vp ON s.vendor_id = vp.vendor_id
                        LEFT JOIN event_applications ea
                            ON ea.event_id = s.event_id AND ea.vendor_id = s.vendor_id
                        WHERE s.event_id = ?
                        ORDER BY s.stall_number ASC
                    ");
                    $stStmt->execute([$ev['event_id']]);
                    $stalls = $stStmt->fetchAll();
                    $banner = getEventBanner($ev, $idx);
                ?>
                <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 16px;">
                    <img src="<?= htmlspecialchars($banner, ENT_QUOTES, 'UTF-8') ?>" class="event-banner" alt="Event Banner">
                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <span class="badge badge-mint mb-2"><?= htmlspecialchars($ev['campus'] ?? 'Ashesi University', ENT_QUOTES, 'UTF-8') ?></span>
                                <h3 class="fw-bold mb-1" style="color:#0A3636;"><?= htmlspecialchars($ev['event_name'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <div class="small text-muted">
                                    <strong>Venue:</strong> <?= htmlspecialchars($ev['venue'], ENT_QUOTES, 'UTF-8') ?> &nbsp;|&nbsp;
                                    <strong>Date:</strong> <?= date('D, M j, Y g:i A', strtotime($ev['event_date'])) ?>
                                </div>
                            </div>
                            <span class="badge px-3 py-2" style="background-color:#0D7377; color:#fff;">
                                <?= count($stalls) ?> Confirmed Vendor<?= count($stalls) === 1 ? '' : 's' ?>
                            </span>
                        </div>

                        <p class="mt-2 mb-4"><?= htmlspecialchars($ev['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>

                        <h6 class="fw-bold mb-3" style="color:#0A3636;">Participating Vendors &amp; Stalls</h6>
                        <?php if (empty($stalls)): ?>
                            <p class="small text-muted mb-0">Vendor stall allocations will be announced soon.</p>
                        <?php else: ?>
                            <div class="row g-3">
                                <?php foreach ($stalls as $st): ?>
                                    <?php
                                        $itemStmt = $pdo->prepare("
                                            SELECT product_name, price
                                            FROM products
                                            WHERE vendor_id = ? AND availability_status = 'available'
                                            LIMIT 3
                                        ");
                                        $itemStmt->execute([$st['vendor_id']]);
                                        $items = $itemStmt->fetchAll();
                                    ?>
                                    <div class="col-md-6">
                                        <div class="stall-card p-3 h-100">
                                            <div class="d-flex justify-content-between align-items-start mb-1">
                                                <h6 class="fw-bold mb-0" style="color:#0A3636;">
                                                    <?= htmlspecialchars($st['business_name'], ENT_QUOTES, 'UTF-8') ?>
                                                </h6>
                                                <span class="badge" style="background-color:#0A3636; color:#CCF2EA;">
                                                    Stall <?= htmlspecialchars($st['stall_number'], ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </div>
                                            <div class="small text-muted mb-2">
                                                <?= htmlspecialchars($st['stall_location'], ENT_QUOTES, 'UTF-8') ?>
                                                <?= !empty($st['product_category']) ? ' &bull; ' . htmlspecialchars($st['product_category'], ENT_QUOTES, 'UTF-8') : '' ?>
                                            </div>
                                            <p class="small mb-2"><?= htmlspecialchars($st['business_description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                                            <?php if (!empty($items)): ?>
                                                <div class="small">
                                                    <strong style="color:#0D7377;">Featured Items:</strong>
                                                    <?php
                                                        $formattedItems = array_map(
                                                            fn($it) => htmlspecialchars($it['product_name'], ENT_QUOTES, 'UTF-8') .
                                                                       ' (' . formatEventPrice((float)$it['price'], $activeCurrency) . ')',
                                                            $items
                                                        );
                                                        echo implode(' &bull; ', $formattedItems);
                                                    ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script src="assets/js/ai_chat.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>