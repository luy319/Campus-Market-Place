<?php
require_once __DIR__ . '/includes/bootstrap.php';

$error = '';
$selectedRole = strtolower(trim($_POST['role'] ?? ($_GET['role'] ?? 'student')));
if (!in_array($selectedRole, ['student', 'vendor'], true)) {
    $selectedRole = 'student';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $campus = trim($_POST['campus'] ?? 'Ashesi University');
    $password = $_POST['password'] ?? '';
    $role = strtolower(trim($_POST['role'] ?? 'student'));
    if (!in_array($role, ['student', 'vendor'], true)) {
        $role = 'student';
    }
    $businessName = trim($_POST['business_name'] ?? '');
    $businessDesc = trim($_POST['business_description'] ?? '');

    if ($fullName === '' || $email === '' || $password === '' || $campus === '') {
        $error = 'Please fill in your full name, email, campus, and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($role === 'vendor' && $businessName === '') {
        $error = 'Please enter a store or business name for your vendor account.';
    } else {
        try {
            $check = $pdo->prepare("SELECT user_id FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1");
            $check->execute([$email]);
            if ($check->fetch()) {
                $error = 'An account with that email already exists. Try signing in or use another email.';
            } else {
                $pdo->beginTransaction();

                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $insUser = $pdo->prepare("
                    INSERT INTO users (full_name, email, password_hash, role, phone, campus)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $insUser->execute([
                    $fullName,
                    $email,
                    $passwordHash,
                    $role,
                    $phone,
                    $campus
                ]);
                $newUserId = (int)$pdo->lastInsertId();

                $vendorId = null;
                if ($role === 'vendor') {
                    $insVendor = $pdo->prepare("
                        INSERT INTO vendor_profiles (user_id, business_name, business_description, contact_information, approval_status, campus)
                        VALUES (?, ?, ?, ?, 'approved', ?)
                    ");
                    $insVendor->execute([
                        $newUserId,
                        $businessName,
                        $businessDesc !== '' ? $businessDesc : 'Student campus store',
                        $phone !== '' ? $phone : $email,
                        $campus
                    ]);
                    $vendorId = (int)$pdo->lastInsertId();
                }

                $pdo->commit();

                $_SESSION['user_id'] = $newUserId;
                $_SESSION['full_name'] = $fullName;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = $role;
                $_SESSION['campus'] = $campus;
                if ($vendorId !== null) {
                    $_SESSION['vendor_id'] = $vendorId;
                    header('Location: vendor_orders.php');
                } else {
                    header('Location: web.php');
                }
                exit;
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $error = 'Registration failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Campus Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #E8F6F3; color: #1A2E2E; min-height: 100vh; display: flex; flex-direction: column; }
        .cm-navbar { background-color: #0A3636; }
        .reg-card { border-radius: 18px; max-width: 520px; width: 100%; }
        .btn-teal { background-color: #0D7377; color: #ffffff; border: none; }
        .btn-teal:hover { background-color: #0A3636; color: #ffffff; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark cm-navbar shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="web.php">Campus Marketplace</a>
        <div class="d-flex gap-2">
            <a href="web.php" class="btn btn-outline-light btn-sm">Marketplace</a>
            <a href="login.php" class="btn btn-light btn-sm fw-semibold" style="color:#0A3636;">Login</a>
        </div>
    </div>
</nav>

<div class="container my-auto py-5 d-flex justify-content-center">
    <div class="card border-0 shadow p-4 p-md-5 reg-card">
        <h2 class="fw-bold mb-1" style="color:#0A3636;">Create Account</h2>
        <p class="small text-muted mb-4">Register as a Student shopper or as a Vendor store owner.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2 small"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-semibold">I want to</label>
                <div class="d-flex gap-2">
                    <button type="button" id="tabStudent"
                            class="btn flex-fill py-2 fw-semibold <?= $selectedRole === 'student' ? 'btn-teal' : 'btn-outline-secondary' ?>"
                            onclick="selectRegRole('student')">
                        Register as Student
                    </button>
                    <button type="button" id="tabVendor"
                            class="btn flex-fill py-2 fw-semibold <?= $selectedRole === 'vendor' ? 'btn-teal' : 'btn-outline-secondary' ?>"
                            onclick="selectRegRole('vendor')">
                        Register as Vendor
                    </button>
                </div>
                <input type="hidden" name="role" id="regRoleInput" value="<?= htmlspecialchars($selectedRole, ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Full Name</label>
                <input type="text" name="full_name" class="form-control"
                       value="<?= htmlspecialchars($_POST['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Email Address</label>
                    <input type="email" name="email" class="form-control"
                           value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Phone Number</label>
                    <input type="text" name="phone" class="form-control"
                           value="<?= htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">University / Campus</label>
                <input type="text" name="campus" list="campusOptions" class="form-control"
                       value="<?= htmlspecialchars($_POST['campus'] ?? 'Ashesi University', ENT_QUOTES, 'UTF-8') ?>" required>
                <datalist id="campusOptions">
                    <option value="Ashesi University">
                    <option value="KNUST">
                    <option value="University of Ghana (UG)">
                    <option value="University of Cape Town (UCT)">
                </datalist>
            </div>

            <div id="vendorFields" style="display: <?= $selectedRole === 'vendor' ? 'block' : 'none' ?>;" class="p-3 rounded mb-3 bg-light border">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Store / Business Name</label>
                    <input type="text" name="business_name" id="businessNameInput" class="form-control"
                           value="<?= htmlspecialchars($_POST['business_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="e.g., Campus Bites & Smoothies"
                           <?= $selectedRole === 'vendor' ? 'required' : '' ?>>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Store Description</label>
                    <input type="text" name="business_description" class="form-control"
                           value="<?= htmlspecialchars($_POST['business_description'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="What products or food do you sell?">
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-semibold">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-teal w-100 py-2 fw-semibold">Create Account</button>
        </form>

        <hr class="my-4">
        <div class="text-center small text-muted">
            Already have an account?
            <a href="login.php" class="fw-semibold text-decoration-none" style="color:#0D7377;">Sign In</a>
        </div>
    </div>
</div>

<script>
function selectRegRole(role) {
    document.getElementById('regRoleInput').value = role;
    const isVendor = role === 'vendor';
    document.getElementById('tabVendor').className = 'btn flex-fill py-2 fw-semibold ' + (isVendor ? 'btn-teal' : 'btn-outline-secondary');
    document.getElementById('tabStudent').className = 'btn flex-fill py-2 fw-semibold ' + (!isVendor ? 'btn-teal' : 'btn-outline-secondary');
    document.getElementById('vendorFields').style.display = isVendor ? 'block' : 'none';
    document.getElementById('businessNameInput').required = isVendor;
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>