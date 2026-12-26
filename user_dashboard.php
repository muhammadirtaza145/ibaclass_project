<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}

require_once "connection.php";

$roleSql = "SELECT roles.role_name FROM users INNER JOIN user_roles ON users.user_id = user_roles.user_id INNER JOIN roles ON user_roles.role_id = roles.role_id WHERE users.username = ? AND roles.role_name IN ('admin', 'user') ORDER BY CASE WHEN roles.role_name = 'admin' THEN 0 ELSE 1 END LIMIT 1";
$roleStatement = mysqli_prepare($conn, $roleSql);
mysqli_stmt_bind_param($roleStatement, "s", $_SESSION["username"]);
mysqli_stmt_execute($roleStatement);
mysqli_stmt_bind_result($roleStatement, $roleName);
$hasRole = mysqli_stmt_fetch($roleStatement);
mysqli_stmt_close($roleStatement);

if ($hasRole && $roleName === "admin") {
    header("Location: dashboard.php");
    exit();
}

if (!$hasRole || $roleName !== "user") {
    http_response_code(403);
    exit("Access denied.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <span class="navbar-brand mb-0 h1">User Dashboard</span>
            <div class="d-flex align-items-center gap-3">
                <span class="text-white">Welcome, <?php echo htmlspecialchars($_SESSION["username"], ENT_QUOTES, "UTF-8"); ?></span>
                <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <h1 class="h3">Welcome to your dashboard</h1>
    </main>
</body>
</html>
