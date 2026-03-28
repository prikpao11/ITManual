<?php
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] !== "IT") {
    header("Location: login.php");
    exit();
}

$success = "";
$error   = "";

if(isset($_POST['upload'])) {
    $category = $_POST['category'] ?? '';
    $file     = $_FILES['pdf']     ?? null;

    if (empty($category)) {
        $error = "Please select a category";
    } elseif (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        $error = "An error occurred while uploading the file";
    } elseif (pathinfo($file['name'], PATHINFO_EXTENSION) !== 'pdf') {
        $error = "Only .pdf files are allowed";
    } else {
        $targetDir  = "pdf/" . $category . "/";
        $targetFile = $targetDir . basename($file["name"]);

        if (file_exists($targetFile)) {
            $error = "A file with this name already exists in that category";
        } else {
            move_uploaded_file($file["tmp_name"], $targetFile);
            $success = "Uploaded \"" . htmlspecialchars($file['name']) . "\" successfully";
        }
    }
}

// Load categories
$categories = [];
$baseDir = "pdf/";
if (is_dir($baseDir)) {
    foreach (scandir($baseDir) as $f) {
        if ($f != "." && $f != ".." && is_dir($baseDir . $f)) {
            $categories[] = $f;
        }
    }
}
sort($categories);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Upload Document - IT Manual</title>
<link rel="stylesheet" href="css/style.css">
<style>
    .upload-card {
        background: white;
        border-radius: 12px;
        padding: 30px;
        max-width: 500px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    }
    .upload-card h3 {
        margin-bottom: 24px;
        font-size: 18px;
        color: #0f172a;
        border-bottom: 2px solid #e2e8f0;
        padding-bottom: 12px;
    }
    .form-group {
        margin-bottom: 18px;
    }
    .form-group label {
        display: block;
        font-weight: 600;
        margin-bottom: 6px;
        color: #334155;
        font-size: 14px;
    }
    .form-group select {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 14px;
        font-family: inherit;
        color: #1e293b;
        background: #f8fafc;
        transition: 0.2s;
    }
    .form-group select:focus {
        outline: none;
        border-color: #2563eb;
        background: white;
        box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
    }
    .file-drop {
        border: 2px dashed #cbd5e1;
        border-radius: 10px;
        padding: 30px 20px;
        text-align: center;
        background: #f8fafc;
        cursor: pointer;
        transition: 0.2s;
        position: relative;
    }
    .file-drop:hover,
    .file-drop.dragover {
        border-color: #2563eb;
        background: #eff6ff;
    }
    .file-drop input[type="file"] {
        position: absolute;
        inset: 0;
        opacity: 0;
        cursor: pointer;
        width: 100%;
        height: 100%;
    }
    .file-drop .drop-icon { font-size: 36px; margin-bottom: 8px; }
    .file-drop .drop-text { font-size: 14px; color: #64748b; }
    .file-drop .drop-text span { color: #2563eb; font-weight: 600; }
    .file-name {
        margin-top: 8px;
        font-size: 13px;
        color: #2563eb;
        font-weight: 500;
        display: none;
    }
    .submit-btn {
        background: #2ecc71;
        color: white;
        padding: 11px 24px;
        border: none;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.2s;
        width: 100%;
        margin-top: 8px;
    }
    .submit-btn:hover { background: #27ae60; }
    .alert-success {
        background: #dcfce7;
        color: #166534;
        border: 1px solid #86efac;
        padding: 10px 14px;
        border-radius: 8px;
        margin-bottom: 16px;
        font-size: 14px;
    }
    .alert-error {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fca5a5;
        padding: 10px 14px;
        border-radius: 8px;
        margin-bottom: 16px;
        font-size: 14px;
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
            <h1>Upload Document</h1>
            <div class="top-actions">
                <a href="manage_list.php" class="manage-btn">Manage</a>
                <a href="logout.php" class="upload-btn" style="background:#e74c3c;">Logout</a>
            </div>
        </header>

        <div class="table-container" style="max-width:540px;">

            <?php if ($success): ?>
                <div class="alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert-error">❌ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="upload-card">
                <h3>📤 Upload PDF document</h3>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat; ?>"><?php echo $cat; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>PDF file</label>
                        <div class="file-drop" id="fileDrop">
                            <input type="file" name="pdf" accept=".pdf" required id="fileInput">
                            <div class="drop-icon">📄</div>
                            <div class="drop-text">Drag a file here or <span>click to choose</span></div>
                        </div>
                        <div class="file-name" id="fileName"></div>
                    </div>

                    <button type="submit" name="upload" class="submit-btn">⬆️ Upload</button>
                </form>
            </div>

        </div>
    </main>
</div>

<script>
function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("hide");
}

const fileInput = document.getElementById("fileInput");
const fileDrop  = document.getElementById("fileDrop");
const fileName  = document.getElementById("fileName");

fileInput.addEventListener("change", function() {
    if (this.files[0]) {
        fileName.textContent = "📎 " + this.files[0].name;
        fileName.style.display = "block";
    }
});

fileDrop.addEventListener("dragover", e => { e.preventDefault(); fileDrop.classList.add("dragover"); });
fileDrop.addEventListener("dragleave", () => fileDrop.classList.remove("dragover"));
fileDrop.addEventListener("drop", e => {
    e.preventDefault();
    fileDrop.classList.remove("dragover");
    if (e.dataTransfer.files[0]) {
        fileInput.files = e.dataTransfer.files;
        fileName.textContent = "📎 " + e.dataTransfer.files[0].name;
        fileName.style.display = "block";
    }
});
</script>
</body>
</html>