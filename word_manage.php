<?php
session_start();
date_default_timezone_set('Asia/Bangkok');
if(!isset($_SESSION['role']) || $_SESSION['role'] !== "IT"){
    header("Location: login.php");
    exit();
}

function logWordActivity($action, $detail){
    $logFile = __DIR__ . "/activity_log.json";
    $logs = file_exists($logFile) ? (json_decode(file_get_contents($logFile), true) ?? []) : [];
    $logs[] = ["time" => date("Y-m-d H:i:s"), "user" => $_SESSION['user'] ?? "unknown", "action" => $action, "detail" => $detail, "ip" => $_SERVER['REMOTE_ADDR'] ?? "-"];
    if(count($logs) > 500) $logs = array_slice($logs, -500);
    file_put_contents($logFile, json_encode($logs, JSON_UNESCAPED_UNICODE));
}

$wordMetaFile = __DIR__ . "/word_descriptions.json";
function loadWordDescriptions($filePath){
    if(!file_exists($filePath)) return [];
    $raw = file_get_contents($filePath);
    $json = json_decode($raw, true);
    return is_array($json) ? $json : [];
}
function saveWordDescriptions($filePath, $data){
    $dir = dirname($filePath);
    if(!is_dir($dir)) @mkdir($dir, 0755, true);
    file_put_contents($filePath, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}
function wordKey($cat, $fileName){
    $cat = trim((string)$cat);
    $fileName = trim((string)$fileName);
    return $cat === "" ? ("word/" . $fileName) : ("word/" . $cat . "/" . $fileName);
}
function cleanDescription($text, $maxLen = 500){
    $text = trim((string)$text);
    $text = preg_replace('/\s+/u', ' ', $text);
    if(function_exists('mb_substr')){
        if(mb_strlen($text, 'UTF-8') > $maxLen) $text = mb_substr($text, 0, $maxLen, 'UTF-8');
    } else {
        if(strlen($text) > $maxLen) $text = substr($text, 0, $maxLen);
    }
    return $text;
}

$wordDirReal = null;
function safeRealpath($path){
    $rp = realpath($path);
    return $rp === false ? null : $rp;
}

function deleteDirRecursive($dir){
    if(!is_dir($dir)) return false;
    $items = array_diff(scandir($dir), ['.','..']);
    foreach($items as $item){
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if(is_dir($path)){
            if(!deleteDirRecursive($path)) return false;
        } else {
            if(!@unlink($path)) return false;
        }
    }
    return @rmdir($dir);
}

$wordDir = "word/";
$success = "";
$error   = "";

if(!is_dir($wordDir)) mkdir($wordDir, 0755, true);
$wordDirReal = safeRealpath($wordDir);
if($wordDirReal === null){
    $error = "Word directory not found";
}

$wordDescriptions = loadWordDescriptions($wordMetaFile);

/* Load categories */
$categories = [];
foreach(scandir($wordDir) as $f){
    if($f != "." && $f != ".." && is_dir($wordDir . $f)){
        $categories[] = $f;
    }
}
sort($categories);

/* Create category */
if(isset($_POST['create_cat'])){
    $newCat = trim(preg_replace('/[^a-zA-Z0-9\x{0E00}-\x{0E7F}_\- ]/u', '', $_POST['cat_name'] ?? ''));
    if(empty($newCat)){
        $error = "Please enter a category name";
    } elseif(is_dir($wordDir . $newCat)){
        $error = "Category \"$newCat\" already exists";
    } else {
        mkdir($wordDir . $newCat, 0755, true);
        logWordActivity("CREATE_WORD_CAT", "Create Word Category: $newCat");
        $success = "Create Category \"$newCat\" Success";
        $categories[] = $newCat;
        sort($categories);
    }
}

/* Delete category */
if(isset($_POST['delete_cat']) && empty($error)){
    $delCat = trim(preg_replace('/[^a-zA-Z0-9\x{0E00}-\x{0E7F}_\- ]/u', '', $_POST['del_category'] ?? ''));
    $force  = isset($_POST['force_delete_cat']);

    if(empty($delCat)){
        $error = "Select Category";
    } else {
        $targetDir = $wordDir . $delCat;
        $targetReal = safeRealpath($targetDir);

        if($targetReal === null || !is_dir($targetDir)){
            $error = "Category not found";
        } elseif($wordDirReal === null || strpos($targetReal, $wordDirReal) !== 0){
            $error = "Invalid category path";
        } else {
            $items = array_diff(scandir($targetDir), ['.','..']);
            if(!$force && count($items) > 0){
                $error = "Category \"$delCat\" is not empty";
            } else {
                $ok = $force ? deleteDirRecursive($targetDir) : @rmdir($targetDir);
                if($ok){
                    logWordActivity("DELETE_WORD_CAT", "Delete Word Category: $delCat" . ($force ? " (force)" : ""));
                    $success = "Delete Category \"$delCat\" Success";
                    $categories = array_values(array_filter($categories, fn($c) => $c !== $delCat));
                } else {
                    $error = "Delete Category \"$delCat\" Failed";
                }
            }
        }
    }
}

/* Upload */
if(isset($_POST['upload'])){
    $cat        = $_POST['category'] ?? '';
    $file       = $_FILES['wordfile'] ?? null;
    $customName = trim($_POST['customname'] ?? '');
    $desc       = cleanDescription($_POST['description'] ?? '');
    $overwrite  = isset($_POST['overwrite']);
    if(empty($cat)){
        $error = "Select Category";
    } elseif(!$file || $file['error'] !== UPLOAD_ERR_OK){
        $error = "An error occurred while uploading the file";
    } else {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if(!in_array($ext, ['doc','docx'])){
            $error = "Only .doc / .docx files are allowed";
        } else {
            $fileName  = !empty($customName)
                ? preg_replace('/[^a-zA-Z0-9\x{0E00}-\x{0E7F}_\-\. ]/u', '', $customName) . '.' . $ext
                : basename($file['name']);
            $targetDir = $wordDir . $cat . "/";
            if(!is_dir($targetDir)) mkdir($targetDir, 0755, true);
            $target = $targetDir . $fileName;
            if(file_exists($target) && !$overwrite){
                $error = "A file with this name already exists — check \"overwrite original file\" if you want to overwrite";
            } else {
                if(file_exists($target) && $overwrite){
                    unlink($target);
                    logWordActivity("OVERWRITE_WORD", "Overwrite: $fileName in $cat");
                }
                move_uploaded_file($file['tmp_name'], $target);
                $k = wordKey($cat, $fileName);
                if($desc !== ""){
                    $wordDescriptions[$k] = $desc;
                } else {
                    unset($wordDescriptions[$k]);
                }
                saveWordDescriptions($wordMetaFile, $wordDescriptions);
                logWordActivity("UPLOAD_WORD", "Upload: $fileName → $cat");
                $success = "Upload \"$fileName\" to \"$cat\" Success" . ($overwrite ? " (overwrite original file)" : "");
            }
        }
    }
}

/* Delete file */
if(isset($_POST['delete'])){
    $cat     = $_POST['del_cat']  ?? '';
    $delFile = basename($_POST['del_file'] ?? '');
    $delPath = $wordDir . $cat . "/" . $delFile;
    if($delFile && file_exists($delPath)){
        unlink($delPath);
        unset($wordDescriptions[wordKey($cat, $delFile)]);
        saveWordDescriptions($wordMetaFile, $wordDescriptions);
        logWordActivity("DELETE_WORD", "Delete: $delFile from $cat");
        $success = "Delete \"$delFile\" Success";
    } else {
        $error = "File not found";
    }
}

/* Edit file (rename and/or replace with new upload) */
if(isset($_POST['edit_save'])){
    $cat        = $_POST['ren_cat'] ?? '';
    $oldFile    = basename($_POST['ren_old'] ?? '');
    $newName    = trim(preg_replace('/[^a-zA-Z0-9\x{0E00}-\x{0E7F}_\-\. ]/u', '', $_POST['ren_new'] ?? ''));
    $oldPath    = $wordDir . $cat . "/" . $oldFile;
    $newFileUp  = $_FILES['replace_file'] ?? null;
    $hasNewFile = $newFileUp && $newFileUp['error'] === UPLOAD_ERR_OK;
    $newDesc    = cleanDescription($_POST['ren_desc'] ?? '');

    if(empty($newName)){
        $error = "Please enter the file name";
    } elseif(!file_exists($oldPath)){
        $error = "Original file not found";
    } else {
        if($hasNewFile){
            $newExt = strtolower(pathinfo($newFileUp['name'], PATHINFO_EXTENSION));
            if(!in_array($newExt, ['doc','docx'])){
                $error = "Only .doc / .docx files are allowed";
            }
        } else {
            $newExt = strtolower(pathinfo($oldFile, PATHINFO_EXTENSION));
        }

        if(empty($error)){
            $finalName = $newName . '.' . $newExt;
            $finalPath = $wordDir . $cat . "/" . $finalName;
            $oldKey = wordKey($cat, $oldFile);
            $newKey = wordKey($cat, $finalName);

            if($finalPath !== $oldPath && file_exists($finalPath)){
                $error = "A file named \"$finalName\" already exists";
            } else {
                if($hasNewFile){
                    unlink($oldPath);
                    move_uploaded_file($newFileUp['tmp_name'], $finalPath);
                    if($newDesc !== ""){
                        $wordDescriptions[$newKey] = $newDesc;
                    } else {
                        unset($wordDescriptions[$newKey]);
                    }
                    if($newKey !== $oldKey) unset($wordDescriptions[$oldKey]);
                    saveWordDescriptions($wordMetaFile, $wordDescriptions);
                    logWordActivity("EDIT_WORD", "Overwrite file: $oldFile → $finalName in $cat");
                    $success = "Update file to \"$finalName\" Success";
                } else {
                    if($finalPath !== $oldPath){
                        rename($oldPath, $finalPath);
                        if(isset($wordDescriptions[$oldKey])){
                            $wordDescriptions[$newKey] = $wordDescriptions[$oldKey];
                            unset($wordDescriptions[$oldKey]);
                        }
                        if($newDesc !== ""){
                            $wordDescriptions[$newKey] = $newDesc;
                        } elseif(array_key_exists($newKey, $wordDescriptions)) {
                            unset($wordDescriptions[$newKey]);
                        }
                        saveWordDescriptions($wordMetaFile, $wordDescriptions);
                        logWordActivity("RENAME_WORD", "Rename: $oldFile → $finalName in $cat");
                        $success = "Rename to \"$finalName\" Success";
                    } else {
                        if($newDesc !== ""){
                            $wordDescriptions[$newKey] = $newDesc;
                        } else {
                            unset($wordDescriptions[$newKey]);
                        }
                        saveWordDescriptions($wordMetaFile, $wordDescriptions);
                        $success = "No changes";
                    }
                }
            }
        }
    }
}

/* Load files grouped by category */
$allFiles = [];
foreach($categories as $cat){
    $dir = $wordDir . $cat . "/";
    if(!is_dir($dir)) continue;
    foreach(scandir($dir) as $f){
        $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
        if(in_array($ext, ['doc','docx'])){
            $path = $dir . $f;
            $allFiles[$cat][] = ['name' => $f, 'size' => filesize($path), 'modified' => filemtime($path)];
        }
    }
    if(isset($allFiles[$cat])) usort($allFiles[$cat], fn($a,$b) => $b['modified'] - $a['modified']);
}

/* Uncategorized files (word/ root) */
$uncategorized = [];
foreach(scandir($wordDir) as $f){
    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
    if(in_array($ext, ['doc','docx'])){
        $path = $wordDir . $f;
        $uncategorized[] = ['name' => $f, 'size' => filesize($path), 'modified' => filemtime($path)];
    }
}

function formatSize($bytes){
    if($bytes >= 1048576) return round($bytes/1048576, 1) . " MB";
    if($bytes >= 1024)    return round($bytes/1024, 1)    . " KB";
    return $bytes . " B";
}

$activeFilter = $_GET['cat'] ?? 'all';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Word Files - IT Manual</title>
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/style-word.css">

</head>
<body>
<div class="app">
  <aside class="sidebar" id="sidebar">
    <div class="logo"><h2>IT Manual</h2><span>Word Files</span></div>
    <nav>
      <a class="nav-btn" href="index.php">← Main Page</a>
      <a class="nav-btn" href="managepdf.php">📄Manage PDF</a>
      <a class="nav-btn" href="dashboard.php">📊Dashboard</a>
      <?php if(!empty($categories)): ?>
      <div class="nav-section-label">📁 Categories</div>
      <a class="nav-btn <?= $activeFilter==='all'?'active':'' ?>" href="?cat=all">All</a>
      <?php foreach($categories as $cat): ?>
        <a class="nav-btn <?= $activeFilter===$cat?'active':'' ?>" href="?cat=<?= urlencode($cat) ?>">
          <?= htmlspecialchars($cat) ?>
        </a>
      <?php endforeach; ?>
      <?php endif; ?>
    </nav>
  </aside>

  <main class="main">
    <header class="topbar">
      <button class="menu-toggle" onclick="toggleSidebar()">☰</button>
      <h1>Word Files</h1>
      <div class="top-actions">
        <a href="index.php" class="btn btn-ghost">← Back</a>
        <a href="logout.php" class="btn btn-danger">Logout</a>
      </div>
    </header>

    <div class="content">
      <div class="word-wrap">

        <?php if($success): ?>
        <div class="alert alert-success" style="margin-bottom:16px;"><span class="alert-icon">✓</span> <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if($error): ?>
        <div class="alert alert-error" style="margin-bottom:16px;"><span class="alert-icon">✕</span> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php $totalWordFiles = array_sum(array_map('count', $allFiles)) + count($uncategorized); ?>
        <div class="top-cards">
          <div class="top-card">
            <div class="top-card-icon">📝</div>
            <div><div class="top-card-label">All files</div><div class="top-card-value"><?= $totalWordFiles ?></div></div>
          </div>
          <div class="top-card">
            <div class="top-card-icon">📁</div>
            <div><div class="top-card-label">Category</div><div class="top-card-value"><?= count($categories) ?></div></div>
          </div>
        </div>

        <!-- Create category -->
        <div class="section-card">
          <div class="section-card-header"><h3>➕ Create New Category</h3></div>
          <form method="POST">
            <div class="upload-row">
              <input type="text" name="cat_name" placeholder="Category name like EDC, Network">
              <button type="submit" name="create_cat" class="btn-new-cat">+ Create</button>
            </div>
          </form>
        </div>

        <!-- Delete category -->
        <div class="section-card">
          <div class="section-card-header"><h3>🗑 Delete Category</h3></div>
          <form method="POST" onsubmit="return confirm('Delete category? This may remove files if force delete is checked.')">
            <div class="upload-row">
              <select name="del_category" required>
                <option value="">— Select Category —</option>
                <?php foreach($categories as $cat): ?>
                <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                <?php endforeach; ?>
              </select>
              <label class="overwrite-label">
                <input type="checkbox" name="force_delete_cat"> Force delete (delete all files inside)
              </label>
              <button type="submit" name="delete_cat" class="btn btn-danger">🗑 Delete</button>
            </div>
          </form>
        </div>

        <!-- Upload -->
<div class="section-card">
  <div class="section-card-header">
    <h3>⬆ Upload Word File</h3>
  </div>

  <form method="POST" enctype="multipart/form-data">
    <div class="upload-row">

    <div class="section-card">
  <form method="POST" enctype="multipart/form-data">
    <div class="upload-row">

      <select name="category" required>
        <option value="">— Select Category —</option>
        <?php foreach($categories as $cat): ?>
        <option value="<?= htmlspecialchars($cat) ?>">
          <?= htmlspecialchars($cat) ?>
        </option>
        <?php endforeach; ?>
      </select>

      <input type="file" name="wordfile" accept=".doc,.docx" required>

      <input type="text" name="customname" placeholder="File name (optional)">

      <input type="text" name="description" placeholder="Short description">

      <label class="overwrite-label">
        <input type="checkbox" name="overwrite"> Overwrite
      </label>

      <button type="submit" name="upload" class="btn-upload">⬆ Upload</button>

    </div>
  </form>
</div>

        <!-- Filter -->
        <div class="filter-bar">
          <a href="?cat=all" class="filter-btn <?= $activeFilter==='all'?'active':'' ?>">📋 All</a>
          <?php foreach($categories as $cat): ?>
          <a href="?cat=<?= urlencode($cat) ?>" class="filter-btn <?= $activeFilter===$cat?'active':'' ?>">📁 <?= htmlspecialchars($cat) ?></a>
          <?php endforeach; ?>
        </div>

        <!-- Files by category -->
        <?php foreach($categories as $cat):
          if($activeFilter !== 'all' && $activeFilter !== $cat) continue;
        ?>
        <div class="section-card">
          <div class="section-card-header">
            <h3>📁 <?= htmlspecialchars($cat) ?></h3>
            <span class="badge-count"><?= isset($allFiles[$cat]) ? count($allFiles[$cat]) : 0 ?> files</span>
          </div>
          <?php if(empty($allFiles[$cat])): ?>
            <div class="no-files">No files in this category</div>
          <?php else: ?>
          <table>
            <thead><tr><th style="width:36px">#</th><th>File name</th><th>Description</th><th style="width:72px">Size</th><th style="width:155px">Last modified</th><th style="width:330px">Manage</th></tr></thead>
            <tbody>
            <?php foreach($allFiles[$cat] as $i => $f): ?>
              <tr>
                <td style="color:var(--text-muted);font-size:12px;"><?= $i+1 ?></td>
                <td>📝 <span class="file-name"><?= htmlspecialchars(pathinfo($f['name'], PATHINFO_FILENAME)) ?></span><span class="file-ext">.<?= pathinfo($f['name'], PATHINFO_EXTENSION) ?></span></td>
                <td style="color:var(--text-muted);font-size:12px;"><?= htmlspecialchars($wordDescriptions[wordKey($cat, $f['name'])] ?? '') ?></td>
                <td class="file-size"><?= formatSize($f['size']) ?></td>
                <td class="file-date"><?= date('d/m/Y  H:i', $f['modified']) ?></td>
                <td>
                  <a href="count_download.php?file=<?= urlencode('word/' . $cat . '/' . $f['name']) ?>" class="btn-dl">⬇ Download</a>
                  <button class="btn-edit" onclick="openEdit('<?= htmlspecialchars($cat, ENT_QUOTES) ?>','<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>','<?= htmlspecialchars(pathinfo($f['name'], PATHINFO_FILENAME), ENT_QUOTES) ?>','<?= htmlspecialchars($wordDescriptions[wordKey($cat, $f['name'])] ?? '', ENT_QUOTES) ?>')">✏ Edit</button>
                  <form method="POST" style="display:inline;" onsubmit="return confirm('Delete \'<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>\' ?')">
                    <input type="hidden" name="del_cat"  value="<?= htmlspecialchars($cat) ?>">
                    <input type="hidden" name="del_file" value="<?= htmlspecialchars($f['name']) ?>">
                    <button type="submit" name="delete" class="btn-del">🗑 Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>

        <!-- Uncategorized files -->
        <?php if(!empty($uncategorized) && $activeFilter === 'all'): ?>
        <div class="section-card">
          <div class="section-card-header">
            <h3>📂 Not categorized</h3>
            <span class="badge-count" style="background:#f59e0b;"><?= count($uncategorized) ?> files</span>
          </div>
          <table>
            <thead><tr><th>#</th><th>File name</th><th>Size</th><th>Last modified</th><th>Download</th></tr></thead>
            <tbody>
            <?php foreach($uncategorized as $i => $f): ?>
              <tr>
                <td style="color:var(--text-muted);font-size:12px;"><?= $i+1 ?></td>
                <td>📝 <span class="file-name"><?= htmlspecialchars(pathinfo($f['name'], PATHINFO_FILENAME)) ?></span><span class="file-ext">.<?= pathinfo($f['name'], PATHINFO_EXTENSION) ?></span></td>
                <td class="file-size"><?= formatSize($f['size']) ?></td>
                <td class="file-date"><?= date('d/m/Y  H:i', $f['modified']) ?></td>
                <td><a href="count_download.php?file=<?= urlencode('word/' . $f['name']) ?>" class="btn-dl">⬇ Download</a></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>

        <?php if(empty($categories) && empty($uncategorized)): ?>
        <div class="section-card"><div class="no-files">No Word files — create a category and upload</div></div>
        <?php endif; ?>

      </div>
    </div>
  </main>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal">
  <div class="modal-box">
    <h3>✏ Edit File</h3>
    <p class="modal-sub" id="edit_label"></p>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="ren_cat" id="ren_cat">
      <input type="hidden" name="ren_old" id="ren_old">

      <div class="modal-field">
        <label>File name (no need to add extension)</label>
        <input type="text" name="ren_new" id="ren_new" placeholder="New file name like IT manual-2026">
      </div>

      <div class="modal-field">
        <label>Description <span style="color:var(--text-muted);font-weight:400;">(optional)</span></label>
        <input type="text" name="ren_desc" id="ren_desc" placeholder="Short description for this file">
      </div>

      <hr class="modal-divider">

      <div class="modal-field">
        <label>📂 Upload new file to replace the original <span style="color:var(--text-muted);font-weight:400;">(optional)</span></label>
        <input type="file" name="replace_file" accept=".doc,.docx">
        <span class="modal-file-hint">If you select a new file — the original file will be deleted and replaced automatically</span>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn-modal-cancel" onclick="closeEdit()">Cancel</button>
        <button type="submit" name="edit_save" class="btn-modal-save">💾 Save</button>
      </div>
    </form>
  </div>
</div>

<script>
function toggleSidebar(){ document.getElementById("sidebar").classList.toggle("hide"); }

function openEdit(cat, file, name, desc){
    document.getElementById('ren_cat').value   = cat;
    document.getElementById('ren_old').value   = file;
    document.getElementById('ren_new').value   = name;
    document.getElementById('ren_desc').value  = desc || '';
    document.getElementById('edit_label').textContent = file + '  |  ' + cat;
    document.getElementById('editModal').classList.add('show');
    setTimeout(() => document.getElementById('ren_new').focus(), 100);
}

function closeEdit(){
    document.getElementById('editModal').classList.remove('show');
}

document.getElementById('editModal').addEventListener('click', function(e){
    if(e.target === this) closeEdit();
});

document.addEventListener('keydown', function(e){
    if(e.key === 'Escape') closeEdit();
});
</script>
</body>
</html>
