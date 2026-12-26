<?php
session_start();

if (!isset($_SESSION["username"])) {
    header("Location: login.php");
    exit();
}

require_once "connection.php";

$message = "";
$messageType = "danger";
$roleName = "user";

$adminSql = "SELECT users.user_id FROM users INNER JOIN user_roles ON users.user_id = user_roles.user_id INNER JOIN roles ON user_roles.role_id = roles.role_id WHERE users.username = ? AND roles.role_name = 'admin' LIMIT 1";
$adminStatement = mysqli_prepare($conn, $adminSql);
mysqli_stmt_bind_param($adminStatement, "s", $_SESSION["username"]);
mysqli_stmt_execute($adminStatement);
mysqli_stmt_bind_result($adminStatement, $createdBy);
$isAdmin = mysqli_stmt_fetch($adminStatement);
mysqli_stmt_close($adminStatement);

if (!$isAdmin) {
    $userSql = "SELECT roles.role_name FROM users INNER JOIN user_roles ON users.user_id = user_roles.user_id INNER JOIN roles ON user_roles.role_id = roles.role_id WHERE users.username = ? AND roles.role_name = 'user' LIMIT 1";
    $userStatement = mysqli_prepare($conn, $userSql);
    mysqli_stmt_bind_param($userStatement, "s", $_SESSION["username"]);
    mysqli_stmt_execute($userStatement);
    mysqli_stmt_bind_result($userStatement, $userRoleName);
    $isUser = mysqli_stmt_fetch($userStatement);
    mysqli_stmt_close($userStatement);

    if ($isUser) {
        header("Location: user_dashboard.php");
        exit();
    }

    http_response_code(403);
} else {
    $userRoleCheck = mysqli_prepare($conn, "SELECT role_id FROM roles WHERE role_name = 'user' LIMIT 1");
    mysqli_stmt_execute($userRoleCheck);
    mysqli_stmt_bind_result($userRoleCheck, $userRoleId);
    $userRoleExists = mysqli_stmt_fetch($userRoleCheck);
    mysqli_stmt_close($userRoleCheck);

    if (!$userRoleExists) {
        $userRoleInsert = mysqli_prepare($conn, "INSERT INTO roles (role_name, created_by) VALUES ('user', ?)");
        mysqli_stmt_bind_param($userRoleInsert, "i", $createdBy);
        mysqli_stmt_execute($userRoleInsert);
        mysqli_stmt_close($userRoleInsert);
    }
}

if ($isAdmin && $_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $fullName = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $mobileNo = trim($_POST["mobile_no"] ?? "");
    $roleName = $_POST["role"] ?? "user";

    if ($username == "" || $password == "" || $fullName == "" || $email == "" || $mobileNo == "") {
        $message = "Please complete all fields.";
    } elseif (!in_array($roleName, ["user", "admin"], true)) {
        $message = "Please select a valid role.";
    } else {
        $checkSql = "SELECT user_id FROM users WHERE username = ? LIMIT 1";
        $checkStatement = mysqli_prepare($conn, $checkSql);
        mysqli_stmt_bind_param($checkStatement, "s", $username);
        mysqli_stmt_execute($checkStatement);
        mysqli_stmt_bind_result($checkStatement, $existingUserId);
        $usernameExists = mysqli_stmt_fetch($checkStatement);
        mysqli_stmt_close($checkStatement);

        if ($usernameExists) {
            $message = "That username is already in use.";
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $roleSql = "SELECT role_id FROM roles WHERE role_name = ? LIMIT 1";
            $roleStatement = mysqli_prepare($conn, $roleSql);
            mysqli_stmt_bind_param($roleStatement, "s", $roleName);
            mysqli_stmt_execute($roleStatement);
            mysqli_stmt_bind_result($roleStatement, $roleId);

            if (mysqli_stmt_fetch($roleStatement)) {
                mysqli_stmt_close($roleStatement);

                try {
                    mysqli_begin_transaction($conn);

                    // The current users table requires a city, but the registration form does not collect one.
                    $insertSql = "INSERT INTO users (username, email, password, fullname, mobile_no, city, created_by) VALUES (?, ?, ?, ?, ?, '', ?)";
                    $insertStatement = mysqli_prepare($conn, $insertSql);
                    mysqli_stmt_bind_param($insertStatement, "sssssi", $username, $email, $passwordHash, $fullName, $mobileNo, $createdBy);
                    mysqli_stmt_execute($insertStatement);
                    $newUserId = mysqli_insert_id($conn);
                    mysqli_stmt_close($insertStatement);

                    $assignRoleSql = "INSERT INTO user_roles (user_id, role_id, assigned_by) VALUES (?, ?, ?)";
                    $assignRoleStatement = mysqli_prepare($conn, $assignRoleSql);
                    mysqli_stmt_bind_param($assignRoleStatement, "iii", $newUserId, $roleId, $createdBy);
                    mysqli_stmt_execute($assignRoleStatement);
                    mysqli_stmt_close($assignRoleStatement);

                    mysqli_commit($conn);
                    $message = "User account created successfully.";
                    $messageType = "success";
                } catch (mysqli_sql_exception $error) {
                    mysqli_rollback($conn);
                    error_log("User registration failed: " . $error->getMessage());
                    $message = "Could not create the user account. Please try again.";
                }
            } else {
                mysqli_stmt_close($roleStatement);
                $message = "The selected role is not available.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <span class="navbar-brand mb-0 h1">Admin Dashboard</span>
            <div class="d-flex align-items-center gap-3">
                <span class="text-white">Welcome, <?php echo htmlspecialchars($_SESSION["username"], ENT_QUOTES, "UTF-8"); ?></span>
                <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <?php if (!$isAdmin) { ?>
                            <h1 class="h3 mb-4">Access Denied</h1>
                            <div class="alert alert-danger" role="alert">
                                Only an admin can register new users.
                            </div>
                        <?php } ?>

                        <?php if ($isAdmin) { ?>
                            <h1 class="h3 mb-4">Create User Account</h1>

                            <?php if ($message != "") { ?>
                                <div class="alert alert-<?php echo $messageType; ?>" role="alert">
                                    <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
                                </div>
                            <?php } ?>

                            <form method="post" action="dashboard.php">
                                <div class="mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" name="username" id="username" class="form-control" maxlength="100" required>
                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" name="password" id="password" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label for="full_name" class="form-label">Full Name</label>
                                    <input type="text" name="full_name" id="full_name" class="form-control" maxlength="61" required>
                                </div>
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" name="email" id="email" class="form-control" maxlength="100" required>
                                </div>
                                <div class="mb-3">
                                    <label for="mobile_no" class="form-label">Mobile No</label>
                                    <input type="tel" name="mobile_no" id="mobile_no" class="form-control" maxlength="15" required>
                                </div>
                                <div class="mb-4">
                                    <label for="role" class="form-label">Role</label>
                                    <select name="role" id="role" class="form-select" required>
                                        <option value="user" <?php echo $roleName == "user" ? "selected" : ""; ?>>User</option>
                                        <option value="admin" <?php echo $roleName == "admin" ? "selected" : ""; ?>>Admin</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary">Create User Account</button>
                            </form>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>