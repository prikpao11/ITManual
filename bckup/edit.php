<?php
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] !== "IT") {
    header("Location: login.php");
    exit();
}

$category = isset($_GET['category']) ? $_GET['category'] : '';
$file     = isset($_GET['file'])     ? $_GET['file']     : '';
$baseDir  = "pdf/";
$oldPath  = $baseDir . $category . "/" . $file;

$errors  = [];
$success = "";

// Load all categories
$categories = [];
if (is_dir($baseDir)) {
    foreach (scandir($baseDir) as $f) {
        if ($f != "." && $f != ".." && is_dir($baseDir . $f)) {
            $categories[] = $f;
        }
    }
}
sort($categories);

// POST: save edits
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newCategory = trim($_POST['new_category'] ?? '');
    $newFile     = trim($_POST['new_file']     ?? '');
    $oldCategory = $_POST['old_category'] ?? '';
    $oldFile     = $_POST['old_file']     ?? '';

    $oldFilePath = $baseDir . $oldCategory . "/" . $oldFile;

    // Validation
    if (empty($newCategory)) $errors[] = "Please select a category";
    if (empty($newFile))     $errors[] = "Please enter a file name";
    if (!str_ends_with(strtolower($newFile), '.pdf')) $newFile .= '.pdf';

    if (empty($errors)) {
        $newDir      = $baseDir . $newCategory . "/";
        $newFilePath = $newDir . $newFile;

        // Create folder if missing
        if (!is_dir($newDir)) mkdir($newDir, 0755, true);

        if ($oldFilePath !== $newFilePath) {
            if (file_exists($newFilePath)) {
                $errors[] = "A file with this name already exists in that category";
            } else if (!file_exists($oldFilePath)) {
                $errors[] = "Original file not found";
            } else {
                rename($oldFilePath, $newFilePath);
                $success = "Saved successfully";
                // Refresh current values
                $category = $newCategory;
                $file     = $newFile;
                $oldPath  = $newFilePath;
            }
        } else {
            $success = "No changes";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Document - IT Manual</title>
<link rel="stylesheet" href="css/style.css">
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
            <h1>Edit Document</h1>
            <div class="top-actions">
                <a href="manage_list.php" class="manage-btn">Manage</a>
                <a href="logout.php" class="upload-btn" style="background:#e74c3c;">Logout</a>
            </div>
        </header>

        <div class="table-container" style="max-width:560px;">

            <?php if ($success): ?>
                <div class="alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert-error">
                    <strong>Error:</strong>
                    <ul><?php foreach($errors as $e): ?><li><?php echo $e; ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <div class="edit-card">
                <h3>✏️ Edit document</h3>

                <div class="current-info">
                    📁 Current category: <span><?php echo htmlspecialchars($category); ?></span><br>
                    📄 Current file name: <span><?php echo htmlspecialchars($file); ?></span>
                </div>

                <form method="POST">
                    <input type="hidden" name="old_category" value="<?php echo htmlspecialchars($category); ?>">
                    <input type="hidden" name="old_file"     value="<?php echo htmlspecialchars($file); ?>">

                    <div class="form-group">
                        <label>New category</label>
                        <select name="new_category">
                            <?php foreach($categories as $cat): ?>
                                <option value="<?php echo $cat; ?>"
                                    <?php echo ($cat === $category) ? 'selected' : ''; ?>>
                                    <?php echo $cat; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>New file name (.pdf)</label>
                        <input type="text" name="new_file"
                               value="<?php echo htmlspecialchars($file); ?>"
                               placeholder="filename.pdf">
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="save-btn">💾 Save</button>
                        <a href="manage_list.php" class="back-btn">← Cancel</a>
                    </div>
                </form>
            </div>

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
