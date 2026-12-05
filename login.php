
<?php

session_start();

require_once __DIR__ . "/config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare(
        "SELECT * FROM users WHERE email = ? LIMIT 1"
    );

    $stmt->execute([$email]);

    $user = $stmt->fetch();

    if ($user && password_verify($password, $user["password_hash"])) {

        // Check vendor approval
        if ($user["role"] === "vendor") {

            $vendorStmt = $pdo->prepare(
                "SELECT vendor_id, approval_status
                 FROM vendor_profiles
                 WHERE user_id = ?"
            );

            $vendorStmt->execute([$user["user_id"]]);

            $vendor = $vendorStmt->fetch();

            if (!$vendor || $vendor["approval_status"] !== "approved") {

                $message = "Your vendor account is awaiting approval.";

            } else {

                loginUser($user, $vendor["vendor_id"]);

            }

        } else {

            loginUser($user);

        }

    } else {

        $message = "Incorrect email or password.";

    }
}

function loginUser($user, $vendorId = null) {

    session_regenerate_id(true);

    $_SESSION["user_id"] = $user["user_id"];
    $_SESSION["full_name"] = $user["full_name"];
    $_SESSION["role"] = $user["role"];
    $_SESSION["vendor_id"] = $vendorId;

    if ($user["role"] === "admin") {

        header("Location: admin/events.php");

    } elseif ($user["role"] === "vendor") {

        header("Location: vendor/events.php");

    } else {

        header("Location: events.php");

    }

    exit();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campus Marketplace Login</title>
</head>

<body>

<h2>Login to Campus Marketplace</h2>

<p>
    <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
</p>

<form method="POST">

    <label>Email</label>
    <input type="email" name="email" required>

    <br><br>

    <label>Password</label>
    <input type="password" name="password" required>

    <br><br>

    <button type="submit">Login</button>

</form>

</body>
</html>
