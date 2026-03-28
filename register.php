<?php
session_start();

require_once __DIR__ . '/users_txt.php';

if (!isset($_SESSION['user'], $_SESSION['role']) || $_SESSION['role'] !== 'IT') {
    header('Location: login.php');
    exit;
}

$success = false;
$error = '';

if (isset($_POST['register'])) {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');
    $accountType = (string) ($_POST['account_type'] ?? 'user');

    if ($username === '' || $password === '' || $confirm === '') {
        $error = 'Please fill in all fields';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,32}$/', $username)) {
        $error = 'Username must be 3–32 characters (a-z, 0-9, underscore only)';
    } elseif (strlen($password) < 4) {
        $error = 'Password must be at least 4 characters';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match';
    } elseif (!in_array($accountType, ['user', 'admin'], true)) {
        $error = 'Invalid account type';
    } else {
        $registered = itguide_users_load();
        $lower = strtolower($username);
        foreach (array_keys($registered) as $existing) {
            if (strtolower((string) $existing) === $lower) {
                $error = 'This username is already taken';
                break;
            }
        }
        if ($error === '') {
            $role = $accountType === 'admin' ? 'IT' : 'user';
            $registered[$username] = [
                'hash' => password_hash($password, PASSWORD_DEFAULT),
                'role' => $role,
            ];
            if (itguide_users_save($registered)) {
                $success = true;
            } else {
                $error = 'Could not save data. Please try again';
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
<title>Create user</title>
<link rel="stylesheet" href="css/loginstyle.css">
<style>
body { min-height: 100vh; height: auto; padding: 24px 16px; align-items: flex-start; }
.container { width: 850px; max-width: 100%; min-height: 500px; height: auto; }
.right { padding: 28px 20px; }
.login-form { max-width: 380px; }
select.account-type {
    width: 100%;
    padding: 14px;
    margin-bottom: 15px;
    border: 1px solid var(--border-color);
    border-radius: 8px;
    background: #121212;
    color: white;
    outline: none;
    transition: var(--transition);
    cursor: pointer;
}
select.account-type:focus { border: 1px solid #ffffff; }
.field-label {
    display: block;
    font-size: 13px;
    color: #aaa;
    margin-bottom: 6px;
}
.hint { font-size: 12px; color: #888; margin: -8px 0 14px; line-height: 1.4; }
.msg-ok { color: #86efac; margin-bottom: 14px; font-size: 14px; }
.msg-err { color: #fca5a5; margin-bottom: 14px; font-size: 14px; }
</style>
</head>
<body>

<div class="container">
    <div class="left">
        <img src="Photo/admin.jpg" alt="">
        <h1>Create user</h1>
        <p>Administrators only — create standard or admin accounts</p>
    </div>

    <div class="right">
        <div class="login-form">
            <h2>Create user account</h2>

            <?php if ($success): ?>
                <p class="msg-ok">User account created successfully</p>
            <?php elseif ($error !== ''): ?>
                <p class="msg-err"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>

            <?php if (!$success): ?>
            <form method="POST" action="">
                <input type="text" name="username" placeholder="Username" required
                    value="<?php echo isset($_POST['username']) ? htmlspecialchars((string) $_POST['username'], ENT_QUOTES, 'UTF-8') : ''; ?>"
                    autocomplete="username" minlength="3" maxlength="32" pattern="[a-zA-Z0-9_]{3,32}">

                <input type="password" name="password" placeholder="Password" required minlength="4" autocomplete="new-password">
                <input type="password" name="confirm" placeholder="Confirm password" required minlength="4" autocomplete="new-password">

                <label class="field-label" for="account_type">Account type</label>
                <select class="account-type" id="account_type" name="account_type" required>
                    <option value="user" <?php echo (!isset($_POST['account_type']) || $_POST['account_type'] === 'user') ? 'selected' : ''; ?>>Standard user</option>
                    <option value="admin" <?php echo (isset($_POST['account_type']) && $_POST['account_type'] === 'admin') ? 'selected' : ''; ?>>Administrator (IT)</option>
                </select>
                <p class="hint">Administrators get IT access: manage documents and Word files</p>

                <div class="button-row">
                    <a class="btn btn-secondary" href="index.php">Back to home</a>
                    <button class="btn btn-primary" type="submit" name="register">Create user</button>
                </div>
            </form>
            <?php else: ?>
                <div class="button-row">
                    <a class="btn btn-secondary" href="index.php">Back to home</a>
                    <a class="btn btn-primary" href="register.php">Create another user</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
