<?php
session_start();

require_once __DIR__ . '/users_txt.php';

// IT only
if (!isset($_SESSION['user'], $_SESSION['role']) || $_SESSION['role'] !== 'IT') {
    header('Location: login.php');
    exit;
}

$currentUser = $_SESSION['user'];
$success = '';
$error   = '';

// ── Load users ──
$users = itguide_users_load();

// ── Handle DELETE ──
if (isset($_POST['action']) && $_POST['action'] === 'delete') {
    $target = (string) ($_POST['target_user'] ?? '');

    if ($target === '') {
        $error = 'No user specified.';
    } elseif ($target === $currentUser) {
        $error = 'You cannot delete your own account.';
    } elseif (!isset($users[$target])) {
        $error = 'User not found.';
    } else {
        unset($users[$target]);
        if (itguide_users_save($users)) {
            $success = "User \"" . htmlspecialchars($target, ENT_QUOTES, 'UTF-8') . "\" has been deleted.";
        } else {
            $error = 'Could not save data. Please try again.';
        }
        $users = itguide_users_load(); // reload
    }
}

// ── Handle EDIT (role / password) ──
if (isset($_POST['action']) && $_POST['action'] === 'edit') {
    $target      = (string) ($_POST['target_user'] ?? '');
    $newRole     = (string) ($_POST['role']         ?? 'user');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPw   = (string) ($_POST['confirm_password'] ?? '');

    if ($target === '') {
        $error = 'No user specified.';
    } elseif (!isset($users[$target])) {
        $error = 'User not found.';
    } elseif (!in_array($newRole, ['IT', 'user'], true)) {
        $error = 'Invalid role.';
    } elseif ($newPassword !== '' && strlen($newPassword) < 4) {
        $error = 'New password must be at least 4 characters.';
    } elseif ($newPassword !== '' && $newPassword !== $confirmPw) {
        $error = 'Passwords do not match.';
    } elseif ($target === $currentUser && $newRole !== 'IT') {
        $error = 'You cannot remove admin rights from your own account.';
    } else {
        $users[$target]['role'] = $newRole;
        if ($newPassword !== '') {
            $users[$target]['hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }
        if (itguide_users_save($users)) {
            $success = "User \"" . htmlspecialchars($target, ENT_QUOTES, 'UTF-8') . "\" updated successfully.";
            // Update session role if editing self
            if ($target === $currentUser) {
                $_SESSION['role'] = $newRole;
            }
        } else {
            $error = 'Could not save data. Please try again.';
        }
        $users = itguide_users_load(); // reload
    }
}

// ── Pre-fill edit form ──
$editTarget = (string) ($_GET['edit'] ?? '');
$editUser   = isset($users[$editTarget]) ? $editTarget : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Users</title>
<link rel="stylesheet" href="css/loginstyle.css">
<style>
/* ── Layout overrides ── */
body {
    height: auto;
    min-height: 100vh;
    padding: 30px 16px;
    align-items: flex-start;
}

/* ── Page wrapper ── */
.page-wrap {
    width: 100%;
    max-width: 900px;
    margin: 0 auto;
}

/* ── Card ── */
.card {
    background: #1a1a1a;
    border: 1px solid #2a2a2a;
    border-radius: 14px;
    padding: 28px 30px;
    margin-bottom: 24px;
}

.card-title {
    font-size: 16px;
    font-weight: 700;
    margin-bottom: 20px;
    color: #f2f2f2;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* ── Alert messages ── */
.msg-ok {
    background: #052e16;
    border: 1px solid #166534;
    color: #86efac;
    padding: 12px 16px;
    border-radius: 8px;
    font-size: 14px;
    margin-bottom: 20px;
}
.msg-err {
    background: #2d0a0a;
    border: 1px solid #7f1d1d;
    color: #fca5a5;
    padding: 12px 16px;
    border-radius: 8px;
    font-size: 14px;
    margin-bottom: 20px;
}

/* ── User table ── */
.user-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}
.user-table th {
    text-align: left;
    padding: 10px 14px;
    border-bottom: 1px solid #2a2a2a;
    color: #aaa;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.user-table td {
    padding: 13px 14px;
    border-bottom: 1px solid #222;
    color: #e5e5e5;
    vertical-align: middle;
}
.user-table tbody tr:last-child td {
    border-bottom: none;
}
.user-table tbody tr:hover td {
    background: #1f1f1f;
}

/* Role badge */
.badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}
.badge-it   { background: #1d3a6e; color: #93c5fd; }
.badge-user { background: #1c1c1c; color: #9ca3af; border: 1px solid #374151; }

/* Action buttons */
.btn-sm {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    border: none;
    transition: 0.2s;
}
.btn-edit   { background: #1e3a5f; color: #93c5fd; }
.btn-edit:hover { background: #2563eb; color: #fff; }
.btn-delete { background: #3b0a0a; color: #fca5a5; }
.btn-delete:hover { background: #dc2626; color: #fff; }
.btn-self   { opacity: 0.35; cursor: not-allowed; }

.action-gap { display: flex; gap: 8px; }

/* ── Edit form ── */
.field-label {
    display: block;
    font-size: 12px;
    color: #888;
    margin-bottom: 6px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.form-group {
    margin-bottom: 16px;
}
select.form-select {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #2a2a2a;
    border-radius: 8px;
    background: #121212;
    color: #f2f2f2;
    outline: none;
    transition: 0.2s;
    font-size: 14px;
    cursor: pointer;
}
select.form-select:focus { border-color: #fff; }

.hint {
    font-size: 12px;
    color: #666;
    margin-top: -10px;
    margin-bottom: 14px;
    line-height: 1.5;
}

.form-row {
    display: flex;
    gap: 12px;
}
.form-row .form-group { flex: 1; }

.btn-row {
    display: flex;
    gap: 12px;
    margin-top: 8px;
}

/* Back link */
.top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}
.top-bar h1 {
    font-size: 20px;
    font-weight: 700;
}

/* Self indicator */
.you-tag {
    font-size: 11px;
    color: #6b7280;
    margin-left: 6px;
    font-style: italic;
}

/* Responsive */
@media (max-width: 600px) {
    .form-row { flex-direction: column; }
    .card { padding: 20px 16px; }
}
</style>
</head>
<body>

<div class="page-wrap">

    <!-- Top bar -->
    <div class="top-bar">
        <h1>👥 Manage Users</h1>
        <a class="btn btn-secondary" href="index.php" style="flex:0; padding:10px 18px;">← Back</a>
    </div>

    <!-- Alert -->
    <?php if ($success !== ''): ?>
        <div class="msg-ok">✓ <?php echo $success; ?></div>
    <?php elseif ($error !== ''): ?>
        <div class="msg-err">✗ <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <!-- ── Edit form (shown when ?edit=username) ── -->
    <?php if ($editUser !== null): ?>
    <div class="card">
        <div class="card-title">✏️ Edit User: <span style="color:#93c5fd;"><?php echo htmlspecialchars($editUser, ENT_QUOTES, 'UTF-8'); ?></span></div>

        <form method="POST" action="edit_user.php">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="target_user" value="<?php echo htmlspecialchars($editUser, ENT_QUOTES, 'UTF-8'); ?>">

            <!-- Role -->
            <div class="form-group">
                <label class="field-label" for="role">Role</label>
                <select class="form-select" id="role" name="role" <?php echo $editUser === $currentUser ? 'disabled' : ''; ?>>
                    <option value="user" <?php echo $users[$editUser]['role'] === 'user' ? 'selected' : ''; ?>>Standard User</option>
                    <option value="IT"   <?php echo $users[$editUser]['role'] === 'IT'   ? 'selected' : ''; ?>>Administrator (IT)</option>
                </select>
                <?php if ($editUser === $currentUser): ?>
                    <!-- keep value when select is disabled -->
                    <input type="hidden" name="role" value="<?php echo htmlspecialchars($users[$editUser]['role'], ENT_QUOTES, 'UTF-8'); ?>">
                    <p class="hint">⚠ You cannot change your own role.</p>
                <?php endif; ?>
            </div>

            <!-- New password (optional) -->
            <div class="form-row">
                <div class="form-group">
                    <label class="field-label" for="new_password">New Password <span style="font-weight:400;text-transform:none;color:#555;">(leave blank to keep current)</span></label>
                    <input type="password" id="new_password" name="new_password" placeholder="New password" minlength="4" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label class="field-label" for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" minlength="4" autocomplete="new-password">
                </div>
            </div>
            <p class="hint">Password must be at least 4 characters. Leave both fields empty to keep the existing password.</p>

            <div class="btn-row">
                <a class="btn btn-secondary" href="edit_user.php" style="flex:0; padding:12px 20px;">Cancel</a>
                <button class="btn btn-primary" type="submit" style="flex:1;">Save Changes</button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <!-- ── User list ── -->
    <div class="card">
        <div class="card-title">📋 All Users <span style="font-size:13px;font-weight:400;color:#666;">(<?php echo count($users); ?> total)</span></div>

        <?php if (empty($users)): ?>
            <p style="color:#666;font-size:14px;text-align:center;padding:30px 0;">No users found.</p>
        <?php else: ?>
        <table class="user-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; foreach ($users as $username => $data): ?>
                <?php
                    $isSelf = $username === $currentUser;
                    $role   = $data['role'] ?? 'user';
                    $safeUsername = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
                ?>
                <tr>
                    <td style="color:#555;"><?php echo $i++; ?></td>
                    <td>
                        <?php echo $safeUsername; ?>
                        <?php if ($isSelf): ?>
                            <span class="you-tag">(you)</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?php echo $role === 'IT' ? 'badge-it' : 'badge-user'; ?>">
                            <?php echo $role === 'IT' ? '⚙ IT Admin' : '👤 User'; ?>
                        </span>
                    </td>
                    <td>
                        <div class="action-gap">
                            <!-- Edit -->
                            <a class="btn-sm btn-edit"
                               href="edit_user.php?edit=<?php echo urlencode($username); ?>">
                                ✏️ Edit
                            </a>

                            <!-- Delete — disabled for self -->
                            <?php if ($isSelf): ?>
                                <span class="btn-sm btn-delete btn-self" title="Cannot delete your own account">🗑 Delete</span>
                            <?php else: ?>
                                <form method="POST" action="edit_user.php" style="margin:0;"
                                      onsubmit="return confirm('Delete user «<?php echo $safeUsername; ?>»? This cannot be undone.');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="target_user" value="<?php echo $safeUsername; ?>">
                                    <button class="btn-sm btn-delete" type="submit">🗑 Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Quick-create shortcut -->
    <div style="text-align:right;">
        <a class="btn btn-primary" href="register.php" style="display:inline-flex;align-items:center;gap:8px;padding:12px 22px;text-decoration:none;">
            ＋ Create New User
        </a>
    </div>

</div><!-- /page-wrap -->

</body>
</html>