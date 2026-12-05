<?php
require_once __DIR__ . '/includes/bootstrap.php';

$error = '';
$selectedRoleTab = strtolower(trim($_POST['login_role'] ?? ($_GET['role'] ?? 'student')));
if (!in_array($selectedRoleTab, ['student', 'vendor'], true)) {
    $selectedRoleTab = 'student';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $chosenRole = strtolower(trim($_POST['login_role'] ?? 'student'));
    if (!in_array($chosenRole, ['student', 'vendor'], true)) {
        $chosenRole = 'student';
    }

    if ($email === '' || $password === '') {
        $error = 'Please enter both your email address and password.';
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT user_id, full_name, email, password_hash, role, campus
                FROM users
                WHERE LOWER(email) = LOWER(?)
                LIMIT 1
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            $passwordValid = false;
            if ($user && !empty($user['password_hash'])) {
                $storedHash = (string)$user['password_hash'];
                $passwordValid = password_verify($password, $storedHash) || hash_equals($storedHash, $password);
            }

            if (!$user || !$passwordValid) {
                $error = 'Invalid email or password.';
            } else {
                $uid = (int)$user['user_id'];
                $dbRole = strtolower(trim((string)($user['role'] ?? 'student')));
                $userCampus = !empty($user['campus']) ? (string)$user['campus'] : 'Ashesi University';

                $vStmt = $pdo->prepare("SELECT vendor_id FROM vendor_profiles WHERE user_id = ? LIMIT 1");
                $vStmt->execute([$uid]);
                $vRow = $vStmt->fetch();
                $vendorId = $vRow ? (int)$vRow['vendor_id'] : null;

                if ($dbRole === 'admin') {
                    $effectiveRole = 'admin';
                } elseif ($chosenRole === 'vendor') {
                    // Allow vendor login if already vendor or has vendor_profiles row; if student chose Vendor, upgrade role & create profile
                    if ($dbRole !== 'vendor') {
                        $upd = $pdo->prepare("UPDATE users SET role = 'vendor' WHERE user_id = ?");
                        $upd->execute([$uid]);
                    }
                    if ($vendorId === null) {
                        $bizName = ($user['full_name'] ?: 'Campus Vendor') . ' Store';
                        $insVp = $pdo->prepare("
                            INSERT INTO vendor_profiles (user_id, business_name, business_description, contact_information, approval_status, campus)
                            VALUES (?, ?, 'Student campus store', ?, 'approved', ?)
                        ");
                        $insVp->execute([$uid, $bizName, $user['email'], $userCampus]);
                        $vendorId = (int)$pdo->lastInsertId();
                    }
                    $effectiveRole = 'vendor';
                } else {
                    // Student login tab
                    if ($dbRole === 'vendor') {
                        $error = 'This account is a Vendor account. Select "Vendor (Store Owner)" above to sign in.';
                        $effectiveRole = null;
                    } else {
                        $effectiveRole = 'student';
                    }
                }

                if ($error === '' && $effectiveRole !== null) {
                    $_SESSION['user_id'] = $uid;
                    $_SESSION['full_name'] = $user['full_name'] ?? '';
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $effectiveRole;
                    $_SESSION['campus'] = $userCampus;

                    if ($vendorId !== null) {
                        $_SESSION['vendor_id'] = $vendorId;
                    } else {
                        unset($_SESSION['vendor_id']);
                    }

                    if ($effectiveRole === 'vendor') {
                        header('Location: vendor_orders.php');
                    } elseif ($effectiveRole === 'admin') {
                        header('Location: admin/events.php');
                    } else {
                        header('Location: web.php');
                    }
                    exit;
                }
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $error = 'Unable to sign in right now. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | Campus Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #E8F6F3; color: #1A2E2E; min-height: 100vh; display: flex; flex-direction: column; }
        .cm-navbar { background-color: #0A3636; }
        .login-card { border-radius: 18px; max-width: 460px; width: 100%; }
        .btn-teal { background-color: #0D7377; color: #ffffff; border: none; }
        .btn-teal:hover { background-color: #0A3636; color: #ffffff; }
        .role-toggle .btn { border-radius: 10px; font-weight: 600; }
    </style>
</head>
<body>

<nav class="navbar navbar-dark cm-navbar shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="web.php">Campus Marketplace</a>
        <div class="d-flex gap-2">
            <a href="web.php?browse=1" class="btn btn-outline-light btn-sm">Browse Campuses</a>
            <a href="register.php" class="btn btn-light btn-sm fw-semibold" style="color:#0A3636;">Register</a>
        </div>
    </div>
</nav>

<div class="container my-auto py-5 d-flex justify-content-center">
    <div class="card border-0 shadow p-4 p-md-5 login-card">
        <span class="badge align-self-start mb-2 px-3 py-2" style="background-color:#CCF2EA; color:#0A3636;">
            Campus Marketplace Portal
        </span>
        <h2 class="fw-bold mb-1" style="color:#0A3636;">Welcome Back</h2>
        <p class="small text-muted mb-4">Select whether you are signing in as a Student or a Vendor.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST" id="loginForm">
            <input type="hidden" name="login_role" id="loginRoleInput" value="<?= htmlspecialchars($selectedRoleTab, ENT_QUOTES, 'UTF-8') ?>">

            <div class="btn-group w-100 role-toggle mb-4" role="group" aria-label="Account Role">
                <button type="button"
                        id="btnStudentRole"
                        class="btn py-2 <?= $selectedRoleTab === 'student' ? 'btn-teal' : 'btn-outline-secondary' ?>"
                        onclick="setRole('student')">
                    Student (Shopper)
                </button>
                <button type="button"
                        id="btnVendorRole"
                        class="btn py-2 <?= $selectedRoleTab === 'vendor' ? 'btn-teal' : 'btn-outline-secondary' ?>"
                        onclick="setRole('vendor')">
                    Vendor (Store Owner)
                </button>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Email Address</label>
                <input type="email"
                       name="email"
                       class="form-control"
                       value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="you@university.edu"
                       required>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-semibold">Password</label>
                <input type="password"
                       name="password"
                       class="form-control"
                       placeholder="Enter your password"
                       required>
            </div>

            <button type="submit" id="submitBtn" class="btn btn-teal w-100 py-2 fw-semibold">
                <?= $selectedRoleTab === 'vendor' ? 'Sign In as Vendor' : 'Sign In as Student' ?>
            </button>
        </form>

        <hr class="my-4">
        <div class="text-center small text-muted">
            New to Campus Marketplace?
            <a href="register.php?role=student" class="fw-semibold text-decoration-none" style="color:#0D7377;">Register as Student</a>
            &bull;
            <a href="register.php?role=vendor" class="fw-semibold text-decoration-none" style="color:#0D7377;">Register as Vendor</a>
        </div>
    </div>
</div>

<script>
function setRole(role) {
    document.getElementById('loginRoleInput').value = role;
    const btnStudent = document.getElementById('btnStudentRole');
    const btnVendor = document.getElementById('btnVendorRole');
    const submitBtn = document.getElementById('submitBtn');

    if (role === 'vendor') {
        btnVendor.className = 'btn py-2 btn-teal';
        btnStudent.className = 'btn py-2 btn-outline-secondary';
        submitBtn.textContent = 'Sign In as Vendor';
    } else {
        btnStudent.className = 'btn py-2 btn-teal';
        btnVendor.className = 'btn py-2 btn-outline-secondary';
        submitBtn.textContent = 'Sign In as Student';
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>