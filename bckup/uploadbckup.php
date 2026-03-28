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
    $cover    = $_FILES['cover']   ?? null; 

    if (empty($category)) {
        $error = "Select Category";
    } elseif (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        $error = "An error occurred while uploading the file";
    } elseif (pathinfo($file['name'], PATHINFO_EXTENSION) !== 'pdf') {
        $error = "Only .pdf files are allowed";
    } else {

        $targetDir  = "pdf/" . $category . "/";

        $customName = trim($_POST['customname'] ?? '');

        if (!empty($customName)) {
            $fileName = preg_replace('/[^a-zA-Z0-9\x{0E00}-\x{0E7F}_\-\. ]/u', '', $customName) . '.pdf';
        } else {
            $fileName = basename($file["name"]);
        }

        $targetFile = $targetDir . $fileName;

        if (file_exists($targetFile)) {

            $error = "A file with this name already exists in this category";

        } else {

            move_uploaded_file($file["tmp_name"], $targetFile);

            /* ===== Upload Cover Image ===== */

            if($cover && $cover['error'] === UPLOAD_ERR_OK){

                $coverDir = "cover/";

                if(!is_dir($coverDir)){
                    mkdir($coverDir,0777,true);
                }

                $coverExt = strtolower(pathinfo($cover['name'], PATHINFO_EXTENSION));

                if(in_array($coverExt,['jpg','jpeg','png'])){

                    $coverName = pathinfo($fileName, PATHINFO_FILENAME) . "." . $coverExt;

                    move_uploaded_file($cover['tmp_name'],$coverDir.$coverName);

                }

            }

            $success = "Upload \"" . htmlspecialchars($fileName) . "\" Success!";

        }
    }
}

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

</head>

<body>

<div class="app">

<aside class="sidebar" id="sidebar">

<div class="logo">
<h2>IT Manual</h2>
<span>Upload Mode</span>
</div>

<nav>
<a class="nav-btn" href="index.php">← Back to Docs</a>
<a class="nav-btn" href="manage_list.php">Manage</a>
</nav>

</aside>


<main class="main">

<header class="topbar">

<button class="menu-toggle" onclick="toggleSidebar()">☰</button>

<h1>Upload Document</h1>

<div class="top-actions">

<a href="manage_list.php" class="btn btn-manage">Manage</a>
<a href="index.php" class="btn btn-ghost">← Back</a>
<a href="logout.php" class="btn btn-danger">Logout</a>

</div>

</header>


<div class="content-center">

<div class="upload-wrap">

<div class="upload-card">

<div class="card-header">

<div class="card-header-icon">📄</div>

<div>
<h3>Upload PDF Document</h3>
<p>Select category and choose a PDF file to upload</p>
</div>

</div>


<div class="card-body">

<?php if($success): ?>

<div class="alert alert-success">
<span class="alert-icon">✓</span>
<?php echo $success; ?>
</div>

<?php endif; ?>


<?php if($error): ?>

<div class="alert alert-error">
<span class="alert-icon">✕</span>
<?php echo $error; ?>
</div>

<?php endif; ?>


<form method="POST" enctype="multipart/form-data">

<div class="form-group" style="margin-bottom:20px;">

<label class="form-label">Category <span>*</span></label>

<select name="category" required>

<option value="">— Select Category —</option>

<?php foreach($categories as $cat): ?>

<option value="<?php echo htmlspecialchars($cat); ?>">
<?php echo htmlspecialchars($cat); ?>
</option>

<?php endforeach; ?>

</select>

</div>


<div class="form-group" style="margin-bottom:20px;">

<label class="form-label">File name <span>no need to add .pdf</span></label>

<input type="text" name="customname" id="customname" placeholder="ex. IT manual-2026">

<small>If left blank, the original name will be used</small>

</div>


<div class="form-group" style="margin-bottom:20px;">

<label class="form-label">Upload PDF</label>

<div class="file-drop" id="fileDrop">

<input type="file" name="pdf" accept=".pdf" id="fileInput" required>

<div class="drop-icon" id="dropIcon">📁</div>

<div class="drop-title">Drop PDF here or click to browse</div>

<div class="drop-sub">Supports <strong>.pdf</strong> files only</div>

<div class="file-name-display" id="fileNameDisplay"></div>

</div>

</div>


<div class="form-group" style="margin-bottom:20px;">

<label class="form-label">Upload Cover Image </label>

<input type="file" name="cover" accept="image/png,image/jpeg">

<small>Supports jpg / png (optional)</small>

</div>


<button type="submit" name="upload" class="btn-submit">

⬆ Upload Document

</button>

</form>

</div>

</div>

</div>

</div>

</main>

</div>


<script>

function toggleSidebar() {
document.getElementById("sidebar").classList.toggle("hide");
}

const fileInput   = document.getElementById("fileInput");
const fileDrop    = document.getElementById("fileDrop");
const dropIcon    = document.getElementById("dropIcon");
const fileDisplay = document.getElementById("fileNameDisplay");


fileInput.addEventListener("change", function() {

if (this.files[0]) {

fileDrop.classList.add("has-file");
dropIcon.textContent = "✅";
fileDisplay.textContent = this.files[0].name;

const nameWithoutExt = this.files[0].name.replace(/\.pdf$/i, '');
document.getElementById("customname").value = nameWithoutExt;

}

});


fileDrop.addEventListener("dragover", e => {
e.preventDefault();
fileDrop.classList.add("dragover");
});

fileDrop.addEventListener("dragleave", () => {
fileDrop.classList.remove("dragover");
});

fileDrop.addEventListener("drop", e => {

e.preventDefault();

fileDrop.classList.remove("dragover");

if (e.dataTransfer.files[0]) {

fileInput.files = e.dataTransfer.files;

fileDrop.classList.add("has-file");

dropIcon.textContent = "✅";

fileDisplay.textContent = e.dataTransfer.files[0].name;

}

});

</script>

</body>
</html>
