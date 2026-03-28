<?php
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] !== "IT") {
    header("Location: login.php");
    exit();
}

$baseDir  = "pdf/";
$category = isset($_GET['category']) ? $_GET['category'] : '';
$file     = isset($_GET['file'])     ? $_GET['file']     : '';
$filePath = $baseDir . $category . "/" . $file;

$error   = "";
$success = "";

// Load categories
$categories = [];
if (is_dir($baseDir)) {
    foreach (scandir($baseDir) as $f) {
        if ($f != "." && $f != ".." && is_dir($baseDir . $f)) {
            $categories[] = $f;
        }
    }
}
sort($categories);

// POST: confirm delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    $delCategory = $_POST['category'] ?? '';
    $delFile     = $_POST['file']     ?? '';
    $delPath     = $baseDir . $delCategory . "/" . $delFile;

    if (!file_exists($delPath)) {
        $error = "File not found";
    } else {
        unlink($delPath);
        $success = "Deleted file \"" . htmlspecialchars($delFile) . "\" successfully";
        $category = "";
        $file     = "";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Delete Document - IT Manual</title>
<link rel="stylesheet" href="css/style.css">
<style>
    .delete-card {
        background: white;
        border-radius: 12px;
        padding: 30px;
        max-width: 480px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        text-align: center;
    }
    .delete-icon {
        font-size: 52px;
        margin-bottom: 16px;
    }
    .delete-card h3 {
        font-size: 20px;
        color: #0f172a;
        margin-bottom: 10px;
    }
    .delete-card p {
        color: #64748b;
        font-size: 14px;
        margin-bottom: 6px;
    }
    .file-info {
        background: #fef2f2;
        border: 1px solid #fca5a5;
        border-radius: 8px;
        padding: 12px 16px;
        margin: 20px 0;
        text-align: left;
        font-size: 14px;
        color: #7f1d1d;
    }
    .file-info span { font-weight: 700; }
    .form-actions {
        display: flex;
        gap: 10px;
        justify-content: center;
        margin-top: 20px;
    }
    .confirm-btn {
        background: #e74c3c;
        color: white;
        padding: 10px 24px;
        border: none;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.2s;
    }
    .confirm-btn:hover { background: #c0392b; }
    .cancel-btn {
        background: #64748b;
        color: white;
        padding: 10px 24px;
        border-radius: 8px;
        text-decoration: none;
        font-size: 14px;
        font-weight: 600;
        transition: 0.2s;
    }
    .cancel-btn:hover { background: #475569; }
    .alert-success {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #86efac;
        padding: 10px 14px;
        border-radius: 8px;
        margin-bottom: 16px;
        font-size: 14px;
        text-align: center;
    }
    .alert-error {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fca5a5;
        padding: 10px 14px;
        border-radius: 8px;
        margin-bottom: 16px;
        font-size: 14px;
        text-align: center;
    }
    .manage-btn {
        background: #f59e0b; color: white;
        padding: 8px 14px; border-radius: 6px;
        text-decoration: none; font-weight: 500; transition: 0.2s;
    }
    .manage-btn:hover { background: #d97706; }
</style>
</head>
<body>
<div class="app">

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="logo"><h2>IT Manual</h2></div>
        <nav>
            <button class="nav-btn" onclick="window.location='index.php'">All Documents</button>
            <?php foreach ($categories as $cat): ?>
                <button class="nav-btn"><?php echo $cat; ?></button>
            <?php endforeach; ?>
        </nav>
    </aside>

    <main class="main">
        <header class="topbar">
            <button class="menu-toggle" onclick="toggleSidebar()">☰</button>
            <h1>Delete Document</h1>
            <div class="top-actions">
                <a href="manage_list.php" class="manage-btn">Manage</a>
                <a href="logout.php" class="upload-btn" style="background:#e74c3c;">Logout</a>
            </div>
        </header>

        <div class="table-container" style="max-width:520px;">

            <?php if ($success): ?>
                <div class="alert-success">✅ <?php echo $success; ?></div>
                <div style="text-align:center; margin-top:10px;">
                    <a href="manage_list.php" class="cancel-btn">← Back to Manage</a>
                </div>

            <?php elseif ($error): ?>
                <div class="alert-error">❌ <?php echo $error; ?></div>
                <div style="text-align:center; margin-top:10px;">
                    <a href="manage_list.php" class="cancel-btn">← Back to Manage</a>
                </div>

            <?php elseif ($category && $file && file_exists($filePath)): ?>
                <div class="delete-card">
                    <div class="delete-icon">🗑️</div>
                    <h3>Confirm delete</h3>
                    <p>Are you sure you want to delete this file?</p>
                    <p style="color:#e74c3c; font-size:13px;">⚠️ This action cannot be undone</p>

                    <div class="file-info">
                        📁 Category: <span><?php echo htmlspecialchars($category); ?></span><br>
                        📄 File: <span><?php echo htmlspecialchars($file); ?></span>
                    </div>

                    <form method="POST">
                        <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                        <input type="hidden" name="file"     value="<?php echo htmlspecialchars($file); ?>">
                        <div class="form-actions">
                            <button type="submit" name="confirm_delete" class="confirm-btn">🗑️ Delete</button>
                            <a href="manage_list.php" class="cancel-btn">← Cancel</a>
                        </div>
                    </form>
                </div>

            <?php else: ?>
                <div class="alert-error">❌ File not found</div>
                <div style="text-align:center; margin-top:10px;">
                    <a href="manage_list.php" class="cancel-btn">← Back to Manage</a>
                </div>
            <?php endif; ?>

        </div>
    </main>
</div>

<script>
function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("hide");
}
</script>
</body>
</html>
