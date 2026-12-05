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
    return $curr['symbol'] . number_format($ghsAmount * $curr['rate'], 2);
}

// Curated unique image resolver so adjacent cards never repeat the same photo
function resolveProductImage(array $prod): string {
    if (!empty($prod['image_url'])) {
        return $prod['image_url'];
    }
    $text = strtolower(($prod['product_name'] ?? '') . ' ' . ($prod['category'] ?? ''));
    if (str_contains($text, 'smoothie') || str_contains($text, 'juice') || str_contains($text, 'drink')) {
        return 'https://images.unsplash.com/photo-1505252585461-04db1eb84625?auto=format&fit=crop&w=800&q=80';
    }
    if (str_contains($text, 'kelewele') || str_contains($text, 'plantain') || str_contains($text, 'spicy')) {
        return 'https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?auto=format&fit=crop&w=800&q=80';
    }
    if (str_contains($text, 'pie') || str_contains($text, 'pastry') || str_contains($text, 'burger') || str_contains($text, 'snack')) {
        return 'https://images.unsplash.com/photo-1601050690597-df0568f70950?auto=format&fit=crop&w=800&q=80';
    }
    if (str_contains($text, 'pizza') || str_contains($text, 'food')) {
        return 'https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&w=800&q=80';
    }
    if (str_contains($text, 'laptop') || str_contains($text, 'sleeve') || str_contains($text, 'bag')) {
        return 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=800&q=80';
    }
    if (str_contains($text, 'stand') || str_contains($text, 'phone') || str_contains($text, 'tech') || str_contains($text, 'headphone')) {
        return 'https://images.unsplash.com/photo-1586953208448-b95a79798f07?auto=format&fit=crop&w=800&q=80';
    }
    if (str_contains($text, 'sticker') || str_contains($text, 'art') || str_contains($text, 'craft') || str_contains($text, 'jewelry')) {
        return 'https://images.unsplash.com/photo-1515562141207-7a88fb7ce338?auto=format&fit=crop&w=800&q=80';
    }
    if (str_contains($text, 'fashion') || str_contains($text, 'wear') || str_contains($text, 'cloth') || str_contains($text, 'shirt')) {
        return 'https://images.unsplash.com/photo-1489987707025-afc232f7ea0f?auto=format&fit=crop&w=800&q=80';
    }
    if (str_contains($text, 'book') || str_contains($text, 'scholastic')) {
        return 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&w=800&q=80';
    }
    return 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=800&q=80';
}

function resolveEventImage(array $ev, int $index = 0): string {
    if (!empty($ev['image_url'])) {
        return $ev['image_url'];
    }
    $name = strtolower($ev['event_name'] ?? '');
    if (str_contains($name, 'night') || str_contains($name, 'evening') || str_contains($name, 'freshers')) {
        return 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=900&q=80';
    }
    if (str_contains($name, 'cultural') || str_contains($name, 'entrepreneur')) {
        return 'https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=900&q=80';
    }
    $fallbacks = [
        'https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1528605248644-14dd04022da1?auto=format&fit=crop&w=900&q=80',
    ];
    return $fallbacks[$index % count($fallbacks)];
}

// Featured high-activity campuses with distinct campus imagery
$featuredCampuses = [
    'Ashesi University' => [
        'location' => 'Berekuso, Ghana',
        'badge'    => '45+ Active Vendors',
        'tagline'  => 'Courtyard pop-ups, Akonor snacks, custom tech gear & student-led startups.',
        'image'    => 'https://images.unsplash.com/photo-1562774053-701939374585?auto=format&fit=crop&w=900&q=80',
    ],
    'KNUST' => [
        'location' => 'Kumasi, Ghana',
        'badge'    => '60+ Active Vendors',
        'tagline'  => 'Tech campus gadgets, Republic Hall night bites & student fashion labels.',
        'image'    => 'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?auto=format&fit=crop&w=900&q=80',
    ],
    'University of Ghana (UG)' => [
        'location' => 'Legon, Accra, Ghana',
        'badge'    => '75+ Active Vendors',
        'tagline'  => 'Bush Canteen treats, Night Market stalls & Legon creative brands.',
        'image'    => 'https://images.unsplash.com/photo-1523050854058-8df90110c9f1?auto=format&fit=crop&w=900&q=80',
    ],
    'University of Cape Town (UCT)' => [
        'location' => 'Cape Town, South Africa',
        'badge'    => '50+ Active Vendors',
        'tagline'  => 'Jammie Plaza markets, thrift drops, coffee carts & campus creators.',
        'image'    => 'https://images.unsplash.com/photo-1592280771190-3e2e4d571952?auto=format&fit=crop&w=900&q=80',
    ],
];

$quickPillCampuses = [
    'Ashesi University',
    'KNUST',
    'University of Ghana (UG)',
    'University of Cape Town (UCT)',
    'University of Cape Coast (UCC)',
    'University of Lagos (UNILAG)',
    'University of Nairobi (UoN)',
];

$allUniversities = array_unique(array_merge(array_keys($featuredCampuses), $quickPillCampuses));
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
$cartCount = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
$browseAll = isset($_GET['browse']) || isset($_GET['clear_campus']);

if (!empty(trim($_GET['campus'] ?? ''))) {
    $_SESSION['campus'] = trim($_GET['campus']);
    $browseAll = false;
} elseif ($browseAll) {
    unset($_SESSION['campus']);
} elseif ($isLoggedIn && empty($_SESSION['campus'])) {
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
$selectedCategory = trim($_GET['category'] ?? '');
$productSearch = trim($_GET['q'] ?? '');

$browseCategories = [
    ['name' => 'Electronics', 'filter' => 'Electronics', 'image' => 'https://images.unsplash.com/photo-1519389950473-47ba0277781c?auto=format&fit=crop&w=600&q=80', 'href' => null],
    ['name' => 'Fashion',     'filter' => 'Fashion',     'image' => 'https://images.unsplash.com/photo-1489987707025-afc232f7ea0f?auto=format&fit=crop&w=600&q=80', 'href' => null],
    ['name' => 'Food',        'filter' => 'Food',        'image' => 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=600&q=80', 'href' => null],
    ['name' => 'Scholastics', 'filter' => 'Books',       'image' => 'https://images.unsplash.com/photo-1512820790803-83ca734da794?auto=format&fit=crop&w=600&q=80', 'href' => null],
    ['name' => 'Events',      'filter' => '',            'image' => 'https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=600&q=80', 'href' => 'events.php'],
    ['name' => 'Crafts',      'filter' => 'Crafts',      'image' => 'https://images.unsplash.com/photo-1515562141207-7a88fb7ce338?auto=format&fit=crop&w=600&q=80', 'href' => null],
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

    $prodSql = "
        SELECT p.*, vp.business_name, vp.campus
        FROM products p
        JOIN vendor_profiles vp ON p.vendor_id = vp.vendor_id
        WHERE LOWER(vp.campus) LIKE LOWER(?) AND p.availability_status = 'available'
    ";
    $prodParams = ['%' . $selectedCampus . '%'];

    if ($selectedCategory !== '') {
        $prodSql .= " AND (LOWER(p.category) LIKE LOWER(?) OR LOWER(p.product_name) LIKE LOWER(?))";
        $prodParams[] = '%' . $selectedCategory . '%';
        $prodParams[] = '%' . $selectedCategory . '%';
    }
    if ($productSearch !== '') {
        $prodSql .= " AND (LOWER(p.product_name) LIKE LOWER(?) OR LOWER(p.description) LIKE LOWER(?))";
        $prodParams[] = '%' . $productSearch . '%';
        $prodParams[] = '%' . $productSearch . '%';
    }
    $prodSql .= " ORDER BY p.created_at DESC LIMIT 12";

    $prStmt = $pdo->prepare($prodSql);
    $prStmt->execute($prodParams);
    $products = $prStmt->fetchAll();

    $evStmt = $pdo->prepare("
        SELECT * FROM events
        WHERE LOWER(campus) LIKE LOWER(?) AND event_status = 'published'
        ORDER BY event_date ASC
        LIMIT 4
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
        .cm-hero-directory {
            background: linear-gradient(120deg, rgba(10, 54, 54, 0.94) 0%, rgba(13, 115, 119, 0.88) 100%),
                        url('https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=1400&q=80') center/cover no-repeat;
            color: #ffffff;
            border-radius: 20px;
        }
        .cm-hero-campus {
            background: linear-gradient(135deg, #0A3636 0%, #0D7377 100%);
            color: #ffffff;
            border-radius: 18px;
        }
        .btn-teal { background-color: #0D7377; color: #ffffff; border: none; }
        .btn-teal:hover { background-color: #0A3636; color: #ffffff; }
        .badge-mint { background-color: #CCF2EA; color: #0A3636; }
        .campus-pill {
            background: rgba(255, 255, 255, 0.14);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.28);
            border-radius: 999px;
            padding: 5px 14px;
            font-size: 0.82rem;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .campus-pill:hover {
            background: #CCF2EA;
            color: #0A3636;
        }
        .campus-card, .cat-card, .prod-card {
            transition: transform 0.22s ease, box-shadow 0.22s ease;
            overflow: hidden;
            border-radius: 16px;
        }
        .campus-card:hover, .cat-card:hover, .prod-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 14px 28px rgba(10, 54, 54, 0.15) !important;
        }
        .card-img-cover { height: 195px; object-fit: cover; width: 100%; }
        .cat-img { height: 115px; object-fit: cover; width: 100%; border-radius: 12px; }
        .stat-box {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 12px;
            padding: 12px 18px;
        }
    </style>
</head>
<body>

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
                <li class="nav-item">
                    <a class="nav-link" href="cart.php">
                        Cart <span class="badge badge-mint ms-1"><?= (int)$cartCount ?></span>
                    </a>
                </li>
                <?php if ($isLoggedIn): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="orders.php">My Orders</a>
                    </li>
                <?php endif; ?>
                <?php if ($role === 'vendor'): ?>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold" href="vendor/events.php" style="color:#CCF2EA;">My Event Stalls</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold" href="vendor_orders.php" style="color:#CCF2EA;">Vendor Orders</a>
                    </li>
                <?php elseif ($role === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold" href="admin/events.php" style="color:#CCF2EA;">Manage Events</a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex flex-wrap align-items-center gap-2">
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
    <!-- VIEW 1: RICH UNIVERSAL CAMPUS DIRECTORY                   -->
    <!-- ========================================================= -->
    <div class="cm-hero-directory p-4 p-md-5 mb-5 shadow">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="badge badge-mint mb-3 px-3 py-2">Built for Every University Across Africa</span>
                <h1 class="display-5 fw-bold mb-3">Your Campus Economy, Connected.</h1>
                <p class="lead opacity-90 mb-4" style="max-width: 620px;">
                    Search any university to shop student-made food, fashion, tech, and crafts in your preferred currency—or reserve stalls at live campus pop-ups.
                </p>

                <!-- Search Any University -->
                <form method="GET" class="mb-3" style="max-width: 600px;">
                    <div class="input-group input-group-lg shadow">
                        <input type="text"
                               name="campus"
                               list="universityList"
                               class="form-control border-0"
                               placeholder="Type any university (e.g., Ashesi, KNUST, UG, UCT, UNILAG)..."
                               required>
                        <datalist id="universityList">
                            <?php foreach ($allUniversities as $uni): ?>
                                <option value="<?= htmlspecialchars($uni, ENT_QUOTES, 'UTF-8') ?>">
                            <?php endforeach; ?>
                        </datalist>
                        <button type="submit" class="btn btn-light fw-bold px-4" style="color:#0A3636;">
                            Enter Campus &rarr;
                        </button>
                    </div>
                </form>

                <!-- One-Click Quick Campus Pills -->
                <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                    <span class="small opacity-75 me-1">Popular:</span>
                    <?php foreach ($quickPillCampuses as $pillUni): ?>
                        <a href="web.php?campus=<?= urlencode($pillUni) ?>" class="campus-pill">
                            <?= htmlspecialchars($pillUni, ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="d-grid gap-3">
                    <div class="stat-box">
                        <div class="fs-4 fw-bold" style="color:#CCF2EA;">Any Campus Supported</div>
                        <div class="small opacity-85">Students &amp; vendors from any university can register and launch a storefront.</div>
                    </div>
                    <div class="stat-box">
                        <div class="fs-4 fw-bold" style="color:#CCF2EA;">5 Live Currencies</div>
                        <div class="small opacity-85">Instant conversion across GHS, USD, ZAR, NGN, and KES.</div>
                    </div>
                    <div class="stat-box">
                        <div class="fs-4 fw-bold" style="color:#CCF2EA;">Pop-Up Stalls &amp; AI</div>
                        <div class="small opacity-85">Book event booths and ask Campus Shopper Helper for deals.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-end mb-3">
        <div>
            <small class="fw-bold text-uppercase" style="color:#0D7377; letter-spacing:1px;">High-Activity Hubs</small>
            <h3 class="fw-bold mb-0" style="color:#0A3636;">Featured Universities</h3>
        </div>
        <?php if (!$isLoggedIn): ?>
            <a href="register.php" class="btn btn-teal btn-sm fw-semibold">+ Add Your University</a>
        <?php else: ?>
            <a href="web.php" class="btn btn-teal btn-sm fw-semibold">Go to My Home Campus</a>
        <?php endif; ?>
    </div>

    <div class="row g-4 mb-5">
        <?php foreach ($featuredCampuses as $campusName => $info): ?>
            <div class="col-md-6 col-lg-3">
                <div class="card border-0 shadow-sm h-100 campus-card">
                    <div class="position-relative">
                        <img src="<?= htmlspecialchars($info['image'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($campusName, ENT_QUOTES, 'UTF-8') ?>"
                             class="card-img-cover">
                        <span class="badge bg-dark bg-opacity-75 position-absolute top-0 end-0 m-2 px-2 py-1">
                            <?= htmlspecialchars($info['badge'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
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
                            Explore Storefront &rarr;
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Bottom Callout Banner -->
    <div class="card border-0 shadow-sm p-4 p-md-5 text-center" style="border-radius: 18px; background-color: #ffffff;">
        <h4 class="fw-bold mb-2" style="color:#0A3636;">Don't see your university listed above?</h4>
        <p class="text-muted mx-auto mb-3" style="max-width: 580px;">
            Campus Marketplace works for every college and university. Register with your school name to open the first student store on your campus.
        </p>
        <div class="d-flex justify-content-center gap-2">
            <a href="register.php" class="btn btn-teal px-4 fw-semibold">Register Your Campus Account</a>
            <a href="login.php" class="btn btn-outline-secondary px-4">Sign In</a>
        </div>
    </div>

<?php else: ?>
    <!-- ========================================================= -->
    <!-- VIEW 2: UNIVERSITY STOREFRONT + CATEGORIES + PRODUCTS     -->
    <!-- ========================================================= -->
    <?php
        $heroImg = $featuredCampuses[$selectedCampus]['image']
            ?? 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=1000&q=80';
        $heroSub = $featuredCampuses[$selectedCampus]['tagline']
            ?? 'Discover products from student vendors and support student businesses at ' . $selectedCampus . '.';
    ?>

    <div class="card border-0 shadow-sm mb-4 overflow-hidden cm-hero-campus">
        <div class="row g-0 align-items-center">
            <div class="col-md-7 p-4 p-md-5">
                <span class="badge badge-mint mb-2">
                    Prices in <?= htmlspecialchars($activeCurrencyCode, ENT_QUOTES, 'UTF-8') ?>
                </span>
                <h1 class="fw-bold mb-2"><?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="opacity-90 mb-3"><?= htmlspecialchars($heroSub, ENT_QUOTES, 'UTF-8') ?></p>

                <form method="GET" class="mb-3" style="max-width: 470px;">
                    <input type="hidden" name="campus" value="<?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="input-group">
                        <input type="text" name="q" class="form-control border-0"
                               value="<?= htmlspecialchars($productSearch, ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="Search products at <?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?>...">
                        <button type="submit" class="btn btn-light fw-semibold" style="color:#0A3636;">Search</button>
                    </div>
                </form>

                <div class="d-flex flex-wrap gap-2">
                    <a href="events.php" class="btn btn-light btn-sm fw-semibold" style="color:#0A3636;">View Campus Events &amp; Stalls</a>
                    <a href="web.php?browse=1" class="btn btn-outline-light btn-sm">Browse Other Universities</a>
                </div>
            </div>
            <div class="col-md-5">
                <img src="<?= htmlspecialchars($heroImg, ENT_QUOTES, 'UTF-8') ?>"
                     alt="<?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?>"
                     style="width:100%; height:290px; object-fit:cover;">
            </div>
        </div>
    </div>

    <!-- Browse Categories -->
    <div class="text-center mb-3 mt-4">
        <small class="fw-bold text-uppercase" style="color:#0D7377; letter-spacing:1px;">Explore</small>
        <h4 class="fw-bold mb-1" style="color:#0A3636;">Browse Categories</h4>
        <p class="small text-muted">Find products and services around <?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?></p>
    </div>

    <div class="row g-3 mb-5">
        <?php foreach ($browseCategories as $cat): ?>
            <?php
                $link = $cat['href']
                    ?? ('web.php?campus=' . urlencode($selectedCampus) . '&category=' . urlencode($cat['filter']));
                $isActiveCat = ($selectedCategory !== '' && strcasecmp($selectedCategory, $cat['filter']) === 0);
            ?>
            <div class="col-6 col-md-2">
                <a href="<?= htmlspecialchars($link, ENT_QUOTES, 'UTF-8') ?>" class="text-decoration-none">
                    <div class="card border-0 shadow-sm p-2 text-center cat-card h-100 <?= $isActiveCat ? 'border border-2 border-success' : '' ?>">
                        <img src="<?= htmlspecialchars($cat['image'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?>"
                             class="cat-img mb-2">
                        <div class="fw-bold small" style="color:#0A3636;"><?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Campus Products -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0" style="color:#0A3636;">
                <?= $selectedCategory !== '' ? htmlspecialchars($selectedCategory, ENT_QUOTES, 'UTF-8') . ' at ' : 'Products at ' ?>
                <?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?>
            </h4>
            <?php if ($selectedCategory !== '' || $productSearch !== ''): ?>
                <a href="web.php?campus=<?= urlencode($selectedCampus) ?>" class="small text-decoration-none" style="color:#0D7377;">
                    &times; Clear filters
                </a>
            <?php endif; ?>
        </div>
        <span class="small text-muted">Currency: <strong><?= htmlspecialchars($activeCurrency['name'], ENT_QUOTES, 'UTF-8') ?></strong></span>
    </div>

    <?php if (empty($products)): ?>
        <div class="alert bg-white border-0 shadow-sm mb-5">
            No matching products found at <strong><?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?></strong>.
        </div>
    <?php else: ?>
        <div class="row g-4 mb-5">
            <?php foreach ($products as $prod): ?>
                <?php
                    $prodImg = resolveProductImage($prod);
                    $prodDesc = $prod['description'] ?? '';
                ?>
                <div class="col-sm-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100 prod-card">
                        <img src="<?= htmlspecialchars($prodImg, ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($prod['product_name'], ENT_QUOTES, 'UTF-8') ?>"
                             class="card-img-cover">
                        <div class="card-body d-flex flex-column">
                            <small class="text-muted mb-1">Sold by: <?= htmlspecialchars($prod['business_name'], ENT_QUOTES, 'UTF-8') ?></small>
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
                            <a href="cart.php?add=<?= (int)$prod['product_id'] ?>" class="btn btn-teal btn-sm w-100 mt-3 fw-semibold">
                                + Add to Cart
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Student Stores -->
    <h4 class="fw-bold mb-3" style="color:#0A3636;">Student Stores at <?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?></h4>
    <?php if (empty($stores)): ?>
        <div class="alert bg-white border-0 shadow-sm mb-5">
            No approved student stores at <strong><?= htmlspecialchars($selectedCampus, ENT_QUOTES, 'UTF-8') ?></strong> yet.
        </div>
    <?php else: ?>
        <div class="row g-4 mb-5">
            <?php foreach ($stores as $st): ?>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100" style="border-radius:14px;">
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

    <!-- Upcoming Campus Events (Distinct image per event) -->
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
            <?php foreach ($upcomingEvents as $idx => $ev): ?>
                <?php
                    $evImg = resolveEventImage($ev, $idx);
                    $evDesc = $ev['description'] ?? '';
                ?>
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100 overflow-hidden prod-card">
                        <img src="<?= htmlspecialchars($evImg, ENT_QUOTES, 'UTF-8') ?>" class="card-img-cover" alt="Event">
                        <div class="card-body">
                            <span class="badge badge-mint mb-2"><?= htmlspecialchars($ev['venue'], ENT_QUOTES, 'UTF-8') ?></span>
                            <h5 class="fw-bold" style="color:#0A3636;"><?= htmlspecialchars($ev['event_name'], ENT_QUOTES, 'UTF-8') ?></h5>
                            <p class="small text-muted mb-2"><?= htmlspecialchars($ev['event_date'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="small mb-3"><?= htmlspecialchars(strlen($evDesc) > 120 ? substr($evDesc, 0, 117) . '...' : $evDesc, ENT_QUOTES, 'UTF-8') ?></p>
                            <a href="events.php" class="btn btn-teal btn-sm">Explore Stalls &amp; Menu &rarr;</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php endif; ?>

</div>

<script src="assets/js/ai_chat.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>