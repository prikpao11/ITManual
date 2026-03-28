<?php
session_start();

require_once __DIR__ . '/users_txt.php';

$registeredUsers = itguide_users_load();

if (isset($_POST['login'])) {

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (isset($registeredUsers[$username])
        && password_verify($password, $registeredUsers[$username]['hash'])) {
        $role = $registeredUsers[$username]['role'] ?? 'user';
        if ($role !== 'IT' && $role !== 'user') {
            $role = 'user';
        }
        $_SESSION['user'] = $username;
        $_SESSION['role'] = $role;
        header("Location: index.php");
        exit();
    }

    $error = "Username or Password is incorrect";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login</title>
<link rel="stylesheet" href="css/loginstyle.css">
</head>

<body>

<div class="container">

    <div class="left">
        <img src="Photo/admin.jpg" alt="Admin Image">
        <h1>ADMIN PANEL</h1>
        <p>Login to your account</p>
    </div>

    <div class="right">
        <div class="login-form">
            <h2>Sign in</h2>

            <?php if(isset($error)) echo "<p style='color:red'>$error</p>"; ?>

            <form method="POST">
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <div class="button-row">
                    <a class="btn btn-secondary" href="index.php">&larr; Back to Home</a>
                    <button class="btn btn-primary" type="submit" name="login">Sign in</button>
                </div>
            </form>

        </div>
    </div>

</div>

</body>
</html>
