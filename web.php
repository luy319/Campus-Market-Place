<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Supported currencies (base prices stored in GHS)
$currencies = [
    'GHS' => ['symbol' => 'GHS ', 'rate' => 1.0000,   'name' => 'Ghanaian Cedi'],
    'USD' => ['symbol' => '$',    'rate' => 0.0850,   'name' => 'US Dollar'],
    'ZAR' => ['symbol' => 'R ',   'rate' => 1.4803,   'name' => 'South African Rand'],
    'NGN' => ['symbol' => '₦',    'rate' => 115.0385, 'name' => 'Nigerian Naira'],
    'KES' => ['symbol' => 'KSh ', 'rate' => 11.0395,  'name' => 'Kenyan Shilling'],
];

if (!empty($_GET['currency']) && isset($currencies[$_GET['currency']])) {
    $_SESSION['currency'] = $_GET['currency'];
}
$activeCurrencyCode = $_SESSION['currency'] ?? 'GHS';
$activeCurrency = $currencies[$activeCurrencyCode];

function formatPrice(float $ghsAmount, array $curr): string {
    $converted = $ghsAmount * $curr['rate'];
    return $curr['symbol'] . number_format($converted, 2);
}

// Featured high-activity campuses (not an exclusive list)
$featuredCampuses = [
    'Ashesi University' => [
        'location' => 'Berekuso, Ghana',
        'tagline'  => 'Student pop-ups at The Courtyard, Akonor & Archer Cornfield.',
        'image'    => 'https://images.unsplash.com/photo-1562774053-701939374585?auto=format&fit=crop&w=900&q=80',
    ],
    'KNUST' => [
        'location' => 'Kumasi, Ghana',
        'tagline'  => 'Tech campus startups, Republic Hall night markets & crafts.',
        'image'    => 'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?auto=format&fit=crop&w=900&q=80',
    ],
    'University of Ghana (UG)' => [
        'location' => 'Legon, Accra, Ghana',
        'tagline'  => 'Bush Canteen bites, Night Market stalls & Legon student brands.',
        'image'    => 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&w=900&q=80',
    ],
    'University of Cape Town (UCT)' => [
        'location' => 'Cape Town, South Africa',
        'tagline'  => 'Jammie Plaza markets, student thrift & campus creators.',
        'image'    => 'https://images.unsplash.com/photo-1592280771190-3e2e4d571952?auto=format&fit=crop&w=900&q=80',
    ],
];

// Build full list of known universities (featured + any custom universities in DB)
$allUniversities = array_keys($featuredCampuses);
try {
    $dbCampuses = $pdo->query("
        SELECT DISTINCT campus FROM users WHERE campus IS NOT NULL AND campus <> ''
        UNION
        SELECT DISTINCT campus FROM vendor_profiles WHERE campus IS NOT NULL AND campus <> ''
        UNION
        SELECT DISTINCT campus FROM events WHERE campus IS NOT NULL AND campus <> ''
    ")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($dbCampuses as $c) {
        if (!in_array($c, $allUniversities, true)) {
            $allUniversities[] = $c;
        }
    }
} catch (Throwable $e) {}

$role = $_SESSION['role'] ?? 'guest';
$isLoggedIn = isset($_SESSION['user_id']);
$browseAll = isset($_GET['browse']) || isset($_GET['clear_campus']);

// Handle explicit campus search/selection first
if (!empty(trim($_GET['campus'] ?? ''))) {
    $_SESSION['campus'] = trim($_GET['campus']);
    $browseAll = false;
} elseif ($browseAll) {
    // User explicitly clicked "Browse Other Universities" or "Switch University"
    unset($_SESSION['campus']);
} elseif ($isLoggedIn && empty($_SESSION['campus'])) {
    // Only auto-load home university on initial visit when not browsing all campuses
    try {
        $uStmt = $pdo->prepare("SELECT campus FROM users WHERE user_id = ? LIMIT 1");
        $uStmt->execute([$_SESSION['user_id']]);
        $userCampus = $uStmt->fetchColumn();
        if (!empty($userCampus)) {
            $_SESSION['campus'] = $userCampus;
        }
    } catch (Throwable $e) {}
}

$selectedCampus = $browseAll ? null : ($_SESSION['campus'] ?? null);

$categoryImages = [
    'food'        => 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=700&q=80',
    'fashion'     => 'https://images.unsplash.com/photo-1523381210434-271e8be1f52b?auto=format&fit=crop&w=700&q=80',
    'clothing'    => 'https://images.unsplash.com/photo-1523381210434-271e8be1f52b?auto=format&fit=crop&w=700&q=80',
    'accessories' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=700&q=80',
    'electronics' => 'https://images.unsplash.com/photo-1519389950473-47ba0277781c?auto=format&fit=crop&w=700&q=80',
    'default'     => 'https://images.unsplash.com/photo-1472851294608-062f824d29cc?auto=format&fit=crop&w=700&q=80',
];

$stores = [];
$products = [];
$upcomingEvents = [];

if ($selectedCampus !== null) {
    $stStmt = $pdo->prepare("
        SELECT * FROM vendor_profiles
        WHERE LOWER(campus) LIKE LOWER(?) AND approval_status = 'approved'
        ORDER BY created_at DESC
        LIMIT 6
    ");
    $stStmt->execute(['%' . $selectedCampus . '%']);
    $stores = $stStmt->fetchAll();

    $prStmt = $pdo->prepare("
        SELECT p.*, vp.business_name, vp.campus
        FROM products p
        JOIN vendor_profiles vp ON p.vendor_id = vp.vendor_id
        WHERE LOWER(vp.campus) LIKE LOWER(?) AND p.availability_status = 'available'
        ORDER BY p.created_at DESC
        LIMIT 8
    ");
    $prStmt->execute(['%' . $selectedCampus . '%']);
    $products = $prStmt->fetchAll();

    $evStmt = $pdo->prepare("
        SELECT * FROM events
        WHERE LOWER(campus) LIKE LOWER(?) AND event_status = 'published'
        ORDER BY event_date ASC
        LIMIT 3
    ");
    $evStmt->execute(['%' . $selectedCampus . '%']);
    $upcomingEvents = $evStmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Marketplace<?= $selectedCampus ? ' | ' . htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') : '' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #E8F6F3; color: #1A2E2E; }
        .cm-navbar { background-color: #0A3636; }
        .cm-hero {
            background: linear-gradient(135deg, #0A3636 0%, #0D7377 100%);
            color: #ffffff;
            border-radius: 16px;
        }
        .btn-teal { background-color: #0D7377; color: #ffffff; border: none; }
        .btn-teal:hover { background-color: #0A3636; color: #ffffff; }
        .badge-mint { background-color: #CCF2EA; color: #0A3636; }
        .campus-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            overflow: hidden;
            border-radius: 14px;
        }
        .campus-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(10, 54, 54, 0.15) !important;
        }
        .card-img-cover { height: 190px; object-fit: cover; width: 100%; }
    </style>
</head>
<body>

<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-dark cm-navbar shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="web.php">Campus Marketplace</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link active" href="web.php?browse=1">Browse Universities</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="events.php">Campus Events</a>
                </li>
                <?php if ($role === 'vendor'): ?>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold" href="vendor/events.php" style="color:#CCF2EA;">My Event Stalls</a>
                    </li>
                <?php elseif ($role === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold" href="admin/events.php" style="color:#CCF2EA;">Manage Events</a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <!-- Currency Switcher -->
                <form method="GET" class="d-inline">
                    <?php if ($selectedCampus): ?>
                        <input type="hidden" name="campus" value="<?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?>">
                    <?php elseif ($browseAll): ?>
                        <input type="hidden" name="browse" value="1">
                    <?php endif; ?>
                    <select name="currency" onchange="this.form.submit()" class="form-select form-select-sm bg-dark text-white border-secondary" aria-label="Select Currency">
                        <?php foreach ($currencies as $code => $cData): ?>
                            <option value="<?= $code ?>" <?= $code === $activeCurrencyCode ? 'selected' : '' ?>>
                                <?= $code ?> (<?= trim($cData['symbol']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>

                <?php if ($selectedCampus): ?>
                    <a href="web.php?browse=1" class="btn btn-outline-light btn-sm">Switch University</a>
                <?php endif; ?>

                <?php if ($isLoggedIn): ?>
                    <span class="badge badge-mint px-3 py-2"><?= htmlspecialchars(ucfirst($role), ENT_QUOTES, 'UTF-8') ?></span>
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

<?php if ($selectedCampus === null): ?>
    <!-- ========================================================= -->
    <!-- VIEW 1: UNIVERSAL CAMPUS DIRECTORY + FEATURED CAMPUSES    -->
    <!-- ========================================================= -->
    <div class="cm-hero p-4 p-md-5 mb-5 shadow-sm text-center">
        <span class="badge badge-mint mb-2 px-3 py-2">Open to Every University &amp; College</span>
        <h1 class="fw-bold mb-3">Find Your University Marketplace</h1>
        <p class="mx-auto mb-4 opacity-90" style="max-width: 680px;">
            Search any university below to browse local student stores, campus products in your preferred currency, and upcoming pop-up market stalls—or log in to jump straight to your home campus.
        </p>

        <!-- Search Any University -->
        <form method="GET" class="mx-auto mb-3" style="max-width: 580px;">
            <div class="input-group input-group-lg shadow-sm">
                <input type="text"
                       name="campus"
                       list="universityList"
                       class="form-control border-0"
                       placeholder="Type any university name (e.g., Ashesi, UCT, UNILAG, UoN)..."
                       required>
                <datalist id="universityList">
                    <?php foreach ($allUniversities as $uni): ?>
                        <option value="<?= htmlspecialchars($uni, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endforeach; ?>
                </datalist>
                <button type="submit" class="btn btn-light fw-bold px-4" style="color:#0A3636;">
                    Explore Campus
                </button>
            </div>
        </form>

        <div class="d-flex justify-content-center gap-2 mt-3">
            <?php if (!$isLoggedIn): ?>
                <a href="login.php" class="btn btn-outline-light btn-sm px-3">Log In to Your University</a>
                <a href="register.php" class="btn btn-outline-light btn-sm px-3">Register Your Campus Account</a>
            <?php else: ?>
                <a href="web.php" class="btn btn-light btn-sm fw-semibold px-3" style="color:#0A3636;">Return to My Home Campus</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0" style="color:#0A3636;">Featured &amp; Most Active Campuses</h4>
            <small class="text-muted">Don't see your school here? Use the search bar above to enter any university.</small>
        </div>
    </div>

    <div class="row g-4">
        <?php foreach ($featuredCampuses as $campusName => $info): ?>
            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100 campus-card">
                    <img src="<?= htmlspecialchars($info['image'], ENT_QUOTES, 'UTF-8') ?>"
                         alt="<?= htmlspecialchars($campusName, ENT_QUOTES, 'UTF-8') ?>"
                         class="card-img-cover">
                    <div class="card-body d-flex flex-column">
                        <span class="badge badge-mint align-self-start mb-2">
                            <?= htmlspecialchars($info['location'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <h5 class="fw-bold" style="color:#0A3636;">
                            <?= htmlspecialchars($campusName, ENT_QUOTES, 'UTF-8') ?>
                        </h5>
                        <p class="small text-muted flex-grow-1">
                            <?= htmlspecialchars($info['tagline'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <a href="web.php?campus=<?= urlencode($campusName) ?>" class="btn btn-teal btn-sm fw-semibold mt-2">
                            Browse Campus &rarr;
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

<?php else: ?>
    <!-- ========================================================= -->
    <!-- VIEW 2: UNIVERSITY-TAILORED STOREFRONT, STORES & EVENTS   -->
    <!-- ========================================================= -->
    <?php
        $heroImg = $featuredCampuses[$selectedCampus]['image']
            ?? 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&w=900&q=80';
        $heroSub = $featuredCampuses[$selectedCampus]['tagline']
            ?? 'Student-owned stores, campus deals, and pop-up stalls tailored for ' . $selectedCampus . '.';
    ?>

    <div class="card border-0 shadow-sm mb-5 overflow-hidden" style="border-radius: 16px;">
        <div class="row g-0 align-items-center" style="background: linear-gradient(135deg, #0A3636 0%, #0D7377 100%); color: #fff;">
            <div class="col-md-7 p-4 p-md-5">
                <span class="badge badge-mint mb-2">
                    Prices shown in <?= htmlspecialchars($activeCurrencyCode, ENT_QUOTES, 'UTF-8') ?>
                </span>
                <h1 class="fw-bold mb-2"><?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="opacity-90 mb-4"><?= htmlspecialchars($heroSub, ENT_QUOTES, 'UTF-8') ?></p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="events.php" class="btn btn-light fw-semibold" style="color:#0A3636;">View Campus Events &amp; Stalls</a>
                    <a href="web.php?browse=1" class="btn btn-outline-light">Browse Other Universities</a>
                </div>
            </div>
            <div class="col-md-5">
                <img src="<?= htmlspecialchars($heroImg, ENT_QUOTES, 'UTF-8') ?>"
                     alt="<?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?>"
                     style="width:100%; height:270px; object-fit:cover;">
            </div>
        </div>
    </div>

    <!-- 1. Campus Products (Tailored to University + Chosen Currency) -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0" style="color:#0A3636;">Products at <?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?></h4>
        <span class="small text-muted">Currency: <strong><?= htmlspecialchars($activeCurrency['name'], ENT_QUOTES, 'UTF-8') ?></strong></span>
    </div>

    <?php if (empty($products)): ?>
        <div class="alert bg-white border-0 shadow-sm mb-5">
            No products listed at <strong><?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?></strong> yet. Be the first student vendor from this university to list!
        </div>
    <?php else: ?>
        <div class="row g-4 mb-5">
            <?php foreach ($products as $prod): ?>
                <?php
                    $catKey = strtolower(trim($prod['category'] ?? 'default'));
                    $prodImg = !empty($prod['image_url'])
                        ? $prod['image_url']
                        : ($categoryImages[$catKey] ?? $categoryImages['default']);
                    $prodDesc = $prod['description'] ?? '';
                ?>
                <div class="col-sm-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100 overflow-hidden">
                        <img src="<?= htmlspecialchars($prodImg, ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($prod['product_name'], ENT_QUOTES, 'UTF-8') ?>"
                             class="card-img-cover">
                        <div class="card-body d-flex flex-column">
                            <small class="text-muted mb-1"><?= htmlspecialchars($prod['business_name'], ENT_QUOTES, 'UTF-8') ?></small>
                            <h6 class="fw-bold" style="color:#0A3636;"><?= htmlspecialchars($prod['product_name'], ENT_QUOTES, 'UTF-8') ?></h6>
                            <p class="small text-muted flex-grow-1">
                                <?= htmlspecialchars(strlen($prodDesc) > 75 ? substr($prodDesc, 0, 72) . '...' : $prodDesc, ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="fw-bold" style="color:#0D7377;">
                                    <?= htmlspecialchars(formatPrice((float)$prod['price'], $activeCurrency), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <span class="badge badge-mint"><?= htmlspecialchars($prod['category'] ?? 'Item', ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- 2. Campus Stores -->
    <h4 class="fw-bold mb-3" style="color:#0A3636;">Student Stores at <?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?></h4>
    <?php if (empty($stores)): ?>
        <div class="alert bg-white border-0 shadow-sm mb-5">
            No approved student stores at <strong><?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?></strong> yet.
        </div>
    <?php else: ?>
        <div class="row g-4 mb-5">
            <?php foreach ($stores as $st): ?>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <span class="badge badge-mint mb-2">Verified Campus Store</span>
                            <h5 class="fw-bold" style="color:#0A3636;"><?= htmlspecialchars($st['business_name'], ENT_QUOTES, 'UTF-8') ?></h5>
                            <p class="small text-muted mb-2"><?= htmlspecialchars($st['business_description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="small fw-semibold" style="color:#0D7377;">
                                Contact: <?= htmlspecialchars($st['contact_information'] ?? 'On Campus', ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- 3. Upcoming Campus Events -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0" style="color:#0A3636;">Upcoming Events at <?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?></h4>
        <a href="events.php" class="text-decoration-none fw-semibold" style="color:#0D7377;">All events &amp; stalls &rarr;</a>
    </div>

    <?php if (empty($upcomingEvents)): ?>
        <div class="alert bg-white border-0 shadow-sm">
            No upcoming pop-up events scheduled for <strong><?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?></strong> yet.
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($upcomingEvents as $ev): ?>
                <?php
                    $evImg = !empty($ev['image_url'])
                        ? $ev['image_url']
                        : 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=800&q=80';
                    $evDesc = $ev['description'] ?? '';
                ?>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100 overflow-hidden">
                        <img src="<?= htmlspecialchars($evImg, ENT_QUOTES, 'UTF-8') ?>" class="card-img-cover" alt="Event">
                        <div class="card-body">
                            <span class="badge badge-mint mb-2"><?= htmlspecialchars($ev['venue'], ENT_QUOTES, 'UTF-8') ?></span>
                            <h5 class="fw-bold" style="color:#0A3636;"><?= htmlspecialchars($ev['event_name'], ENT_QUOTES, 'UTF-8') ?></h5>
                            <p class="small text-muted mb-2"><?= htmlspecialchars($ev['event_date'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="small mb-3"><?= htmlspecialchars(strlen($evDesc) > 105 ? substr($evDesc, 0, 102) . '...' : $evDesc, ENT_QUOTES, 'UTF-8') ?></p>
                            <a href="events.php" class="btn btn-teal btn-sm">Explore Stalls</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php endif; ?>

</div>

<!-- Campus Shopper Helper AI Widget -->
<script src="assets/js/ai_chat.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>