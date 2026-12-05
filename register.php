<?php
require_once __DIR__ . '/includes/bootstrap.php';

$message = "";
$messageType = "danger";
$preselectedCampus = trim($_GET['campus'] ?? ($_SESSION['campus'] ?? ''));

// Fetch existing universities for autocomplete suggestions
$knownCampuses = [
    'Ashesi University',
    'KNUST',
    'University of Ghana (UG)',
    'University of Cape Town (UCT)',
    'University of Lagos (UNILAG)',
    'University of Nairobi (UoN)',
];
try {
    $dbCampuses = $pdo->query("SELECT DISTINCT campus FROM users WHERE campus IS NOT NULL AND campus <> ''")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($dbCampuses as $c) {
        if (!in_array($c, $knownCampuses, true)) {
            $knownCampuses[] = $c;
        }
    }
} catch (Throwable $e) {}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["full_name"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $campus = trim($_POST["campus"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";
    $roleInput = $_POST["role"] ?? "";
    $business = trim($_POST["business_name"] ?? "");
    $businessDesc = trim($_POST["business_description"] ?? "");

    // Map 'faculty' to 'student' to match users.role ENUM('student','vendor','admin')
    $dbRole = ($roleInput === "faculty") ? "student" : $roleInput;

    if (
        $name === "" ||
        $campus === "" ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !in_array($roleInput, ["student", "faculty", "vendor"], true) ||
        ($roleInput === "vendor" && $business === "")
    ) {
        $message = "Please fill in all required fields, including your university.";
    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
    } elseif ($password !== $confirm) {
        $message = "Passwords do not match.";
    } else {
        try {
            $pdo->beginTransaction();

            $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $check->execute([$email]);

            if ($check->fetch()) {
                $pdo->rollBack();
                $message = "This email is already registered.";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $insert = $pdo->prepare(
                    "INSERT INTO users (full_name, email, password_hash, role, campus)
                     VALUES (?, ?, ?, ?, ?)"
                );
                $insert->execute([$name, $email, $hashedPassword, $dbRole, $campus]);

                $userId = (int)$pdo->lastInsertId();

                if ($roleInput === "vendor") {
                    $vendor = $pdo->prepare(
                        "INSERT INTO vendor_profiles (user_id, business_name, business_description, campus)
                         VALUES (?, ?, ?, ?)"
                    );
                    $vendor->execute([$userId, $business, $businessDesc, $campus]);
                }

                $pdo->commit();
                $_SESSION['campus'] = $campus;

                $messageType = "success";
                if ($roleInput === "vendor") {
                    $message = "Registration successful for {$campus}! Your vendor store is awaiting admin approval.";
                } else {
                    $message = "Registration successful for {$campus}! You can now log in.";
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $message = "Registration failed. Please try again.";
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

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm p-4" style="border-radius: 14px;">
                <h3 class="fw-bold mb-1" style="color:#0A3636;">Create Your Campus Account</h3>
                <p class="text-muted small mb-4">
                    Enter any university to unlock products, stores, and events tailored to your campus.
                </p>

                <?php if ($message !== ""): ?>
                    <div class="alert alert-<?= $messageType ?> py-2 small">
                        <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
                        <?php if ($messageType === "success"): ?>
                            <a href="login.php" class="fw-bold ms-1">Go to Login &rarr;</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">University / Campus</label>
                        <input type="text"
                               name="campus"
                               list="campusSuggestions"
                               class="form-control"
                               value="<?= htmlspecialchars($preselectedCampus, ENT_QUOTES, "UTF-8") ?>"
                               placeholder="Type or select your university (e.g., Ashesi University, KNUST, UCT)..."
                               required>
                        <datalist id="campusSuggestions">
                            <?php foreach ($knownCampuses as $uni): ?>
                                <option value="<?= htmlspecialchars($uni, ENT_QUOTES, "UTF-8") ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Password (min 8 chars)</label>
                            <input type="password" name="password" class="form-control" minlength="8" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Register As</label>
                        <select name="role" id="role" class="form-select" required>
                            <option value="student">Student</option>
                            <option value="faculty">Faculty / Staff</option>
                            <option value="vendor">Campus Vendor (Open a Store)</option>
                        </select>
                    </div>

                    <div id="businessField" style="display:none;" class="p-3 rounded mb-3" style="background-color:#F4FBF9;">
                        <div class="mb-2">
                            <label class="form-label fw-semibold small">Store / Business Name</label>
                            <input type="text" name="business_name" id="business_name" class="form-control" placeholder="e.g., Berekuso Bites">
                        </div>
                        <div>
                            <label class="form-label fw-semibold small">What do you sell?</label>
                            <input type="text" name="business_description" class="form-control" placeholder="e.g., Fresh snacks, custom tees, accessories">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-teal w-100 fw-semibold py-2 mt-2">
                        Create Account
                    </button>
                </form>

                <div class="text-center mt-4 small">
                    Already have an account?
                    <a href="login.php" class="fw-semibold text-decoration-none" style="color:#0D7377;">Log in here</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const role = document.getElementById("role");
const businessField = document.getElementById("businessField");
const businessName = document.getElementById("business_name");

function updateBusinessField() {
    const isVendor = role.value === "vendor";
    businessField.style.display = isVendor ? "block" : "none";
    businessName.required = isVendor;
}

role.addEventListener("change", updateBusinessField);
updateBusinessField();
</script>

</body>
</html>