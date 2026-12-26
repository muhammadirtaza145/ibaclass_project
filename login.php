<?php
require_once "connection.php";
session_start();

$message = "";

if (isset($_SESSION["username"])) {
    $dashboard = isset($_SESSION["role"]) && $_SESSION["role"] === "user" ? "user_dashboard.php" : "dashboard.php";
    header("Location: " . $dashboard);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username == "" || $password == "") {
        $message = "Please enter your username and password.";
    } else {
        $sql = "SELECT user_id, password FROM users WHERE username = ? LIMIT 1";
        $statement = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($statement, "s", $username);
        mysqli_stmt_execute($statement);
        mysqli_stmt_bind_result($statement, $userId, $storedPassword);

        $passwordMatches = false;
        $needsPasswordUpgrade = false;
        $userFound = mysqli_stmt_fetch($statement);

        if ($userFound && is_string($storedPassword)) {
            $passwordMatches = password_verify($password, $storedPassword);

            if (!$passwordMatches) {
                $passwordInfo = password_get_info($storedPassword);
                $storedPasswordIsHash = isset($passwordInfo["algo"])
                    && $passwordInfo["algo"] !== null
                    && $passwordInfo["algo"] !== false
                    && $passwordInfo["algo"] !== 0;
                $looksLikeLegacyDigest = preg_match('/\A(?:[a-f0-9]{32}|[a-f0-9]{40}|[a-f0-9]{56}|[a-f0-9]{64}|[a-f0-9]{96}|[a-f0-9]{128})\z/i', $storedPassword) === 1;

                if (!$storedPasswordIsHash && strpos($storedPassword, '$') !== 0 && !$looksLikeLegacyDigest) {
                    $passwordMatches = hash_equals($storedPassword, $password);
                    $needsPasswordUpgrade = $passwordMatches;
                }
            }
        }

        if ($passwordMatches) {
            mysqli_stmt_close($statement);

            $passwordUpgradeSucceeded = true;
            if ($needsPasswordUpgrade) {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $updateStatement = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE user_id = ?");
                mysqli_stmt_bind_param($updateStatement, "si", $passwordHash, $userId);
                $passwordUpgradeSucceeded = mysqli_stmt_execute($updateStatement);
                if (!$passwordUpgradeSucceeded) {
                    error_log("Password upgrade failed for user ID " . $userId . ": " . mysqli_stmt_error($updateStatement));
                }
                mysqli_stmt_close($updateStatement);
            }

            if ($passwordUpgradeSucceeded) {
                $roleSql = "SELECT roles.role_name FROM users INNER JOIN user_roles ON users.user_id = user_roles.user_id INNER JOIN roles ON user_roles.role_id = roles.role_id WHERE users.username = ? AND roles.role_name IN ('admin', 'user') ORDER BY CASE WHEN roles.role_name = 'admin' THEN 0 ELSE 1 END LIMIT 1";
                $roleStatement = mysqli_prepare($conn, $roleSql);
                mysqli_stmt_bind_param($roleStatement, "s", $username);
                mysqli_stmt_execute($roleStatement);
                mysqli_stmt_bind_result($roleStatement, $roleName);

                if (mysqli_stmt_fetch($roleStatement)) {
                    mysqli_stmt_close($roleStatement);

                    session_regenerate_id(true);
                    $_SESSION["username"] = $username;
                    $_SESSION["role"] = $roleName;
                    $dashboard = $roleName === "admin" ? "dashboard.php" : "user_dashboard.php";
                    header("Location: " . $dashboard);
                    exit();
                }

                mysqli_stmt_close($roleStatement);
                $message = "Your account does not have an assigned role.";
            } else {
                $message = "Could not securely update your password. Please try again.";
            }
        } else {
            mysqli_stmt_close($statement);
            $message = "Username or password did not match.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-black text-white min-vh-100 d-flex align-items-center">
    <div class="container py-5" style="max-width: 440px;">
        <div class="card bg-dark text-white border-secondary shadow">
            <div class="card-body p-4 p-sm-5">
                <img src="projectimages/cmslogo.png" alt="CMS Logo" class="d-block mx-auto mb-3" style="max-width: 200px;">
                <h1 class="h3 mb-3">Login</h1>

                <?php if ($message != "") { ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php } ?>

                <form method="post" action="login.php">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" name="username" id="username" class="form-control"
                            value="<?php echo htmlspecialchars($_POST["username"] ?? ""); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" name="password" id="password" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-primary">Login</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>