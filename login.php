<?php
require_once __DIR__ . '/includes/bootstrap.php';

$message = "";
$preselectedCampus = trim($_GET['campus'] ?? ($_SESSION['campus'] ?? ''));

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";
    $chosenCurrency = $_POST["currency"] ?? ($_SESSION['currency'] ?? 'GHS');

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user["password_hash"])) {
        if ($user["role"] === "vendor") {
            $vendorStmt = $pdo->prepare(
                "SELECT vendor_id, approval_status, campus
                 FROM vendor_profiles
                 WHERE user_id = ?"
            );
            $vendorStmt->execute([$user["user_id"]]);
            $vendor = $vendorStmt->fetch();

            if (!$vendor || $vendor["approval_status"] !== "approved") {
                $message = "Your vendor account is awaiting approval.";
            } else {
                loginUser($user, (int)$vendor["vendor_id"], $chosenCurrency);
            }
        } else {
            loginUser($user, null, $chosenCurrency);
        }
    } else {
        $message = "Incorrect email or password.";
    }
}

function loginUser(array $user, ?int $vendorId = null, string $currency = 'GHS'): void {
    session_regenerate_id(true);

    $_SESSION["user_id"] = $user["user_id"];
    $_SESSION["full_name"] = $user["full_name"];
    $_SESSION["role"] = $user["role"];
    $_SESSION["vendor_id"] = $vendorId;
    $_SESSION["campus"] = !empty($user["campus"]) ? $user["campus"] : 'Ashesi University';
    $_SESSION["currency"] = $currency;

    if ($user["role"] === "admin") {
        header("Location: admin/events.php");
    } elseif ($user["role"] === "vendor") {
        header("Location: vendor/events.php");
    } else {
        header("Location: web.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Campus Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #E8F6F3; color: #1A2E2E; }
        .cm-navbar { background-color: #0A3636; }
        .btn-teal { background-color: #0D7377; color: #ffffff; border: none; }
        .btn-teal:hover { background-color: #0A3636; color: #ffffff; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark cm-navbar shadow-sm mb-5">
    <div class="container">
        <a class="navbar-brand fw-bold" href="web.php">Campus Marketplace</a>
        <a href="web.php" class="btn btn-outline-light btn-sm">&larr; Back to Campuses</a>
    </div>
</nav>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm p-4" style="border-radius: 14px;">
                <h3 class="fw-bold mb-1" style="color:#0A3636;">Welcome Back</h3>
                <p class="text-muted small mb-4">
                    Sign in to access products, student stores, and events tailored to your university.
                </p>

                <?php if ($message !== ""): ?>
                    <div class="alert alert-danger py-2 small">
                        <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">University Email</label>
                        <input type="email" name="email" class="form-control" placeholder="you@university.edu" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold small">Preferred Currency</label>
                        <select name="currency" class="form-select">
                            <option value="GHS" <?= ($_SESSION['currency'] ?? 'GHS') === 'GHS' ? 'selected' : '' ?>>GHS (₵) - Ghanaian Cedi</option>
                            <option value="USD" <?= ($_SESSION['currency'] ?? '') === 'USD' ? 'selected' : '' ?>>USD ($) - US Dollar</option>
                            <option value="ZAR" <?= ($_SESSION['currency'] ?? '') === 'ZAR' ? 'selected' : '' ?>>ZAR (R) - South African Rand</option>
                            <option value="NGN" <?= ($_SESSION['currency'] ?? '') === 'NGN' ? 'selected' : '' ?>>NGN (₦) - Nigerian Naira</option>
                            <option value="KES" <?= ($_SESSION['currency'] ?? '') === 'KES' ? 'selected' : '' ?>>KES (KSh) - Kenyan Shilling</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-teal w-100 fw-semibold py-2">
                        Log In to My Campus
                    </button>
                </form>

                <div class="text-center mt-4 small">
                    Don't have an account?
                    <a href="register.php<?= $preselectedCampus ? '?campus=' . urlencode($preselectedCampus) : '' ?>" class="fw-semibold text-decoration-none" style="color:#0D7377;">
                        Register here
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>