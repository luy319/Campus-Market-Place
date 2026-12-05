<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Load database connection ($pdo or $conn)
if (file_exists(__DIR__ . '/../config/database.php')) {
    require_once __DIR__ . '/../config/database.php';
} elseif (file_exists(__DIR__ . '/../config/db.php')) {
    require_once __DIR__ . '/../config/db.php';
} elseif (file_exists(__DIR__ . '/../db.php')) {
    require_once __DIR__ . '/../db.php';
}

// Keep both $pdo and $conn available so all team files work seamlessly
if (!isset($pdo) && isset($conn)) {
    $pdo = $conn;
} elseif (!isset($conn) && isset($pdo)) {
    $conn = $pdo;
}

// 2. Load the team's auth check file if present, otherwise define compatible helpers
if (file_exists(__DIR__ . '/../auth check.php')) {
    require_once __DIR__ . '/../auth check.php';
} else {
    if (!function_exists('requireLogin')) {
        function requireLogin(): void {
            if (!isset($_SESSION['user_id'])) {
                header("Location: ../auth/login.php");
                exit();
            }
        }
    }

    if (!function_exists('requireRole')) {
        function requireRole(array $allowedRoles): void {
            requireLogin();
            if (!in_array($_SESSION['role'] ?? '', $allowedRoles, true)) {
                http_response_code(403);
                exit("Access denied.");
            }
        }
    }
}

// 3. Automatically populate $_SESSION['vendor_id'] when a vendor is logged in
if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'vendor' && empty($_SESSION['vendor_id'])) {
    $vStmt = $pdo->prepare("SELECT vendor_id FROM vendor_profiles WHERE user_id = :uid LIMIT 1");
    $vStmt->execute([':uid' => $_SESSION['user_id']]);
    $vendorRow = $vStmt->fetch();
    if ($vendorRow) {
        $_SESSION['vendor_id'] = (int)$vendorRow['vendor_id'];
    }
}