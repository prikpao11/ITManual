<?php
session_start();

$categories = [];

$baseDir = "pdf/";

if (is_dir($baseDir)) {
    $folders = scandir($baseDir);

    foreach ($folders as $folder) {
        if ($folder != "." && $folder != ".." && is_dir($baseDir . $folder)) {
            $categories[] = $folder;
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
<title>IT Guide Book</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="app">

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="logo">
            <h2>IT Manual</h2>
        </div>

        <nav>
            <button class="nav-btn active" onclick="filterCategory('all', this)">All Documents</button>
            <?php foreach ($categories as $cat): ?>
                <button class="nav-btn" onclick="filterCategory('<?php echo $cat; ?>', this)">
                    <?php echo $cat; ?>
                </button>
            <?php endforeach; ?>
        </nav>
    </aside>

    <!-- Main -->
    <main class="main">

        <header class="topbar">
            <button class="menu-toggle" onclick="toggleSidebar()">☰</button>
            <h1>Guide Book Manual</h1>

            <div class="top-actions">
                <input type="text" id="searchInput" placeholder="Search document...">

                <?php if(isset($_SESSION['role']) && $_SESSION['role'] === "IT"): ?>
                    <a href="upload.php" class="upload-btn">+ Upload</a>
                    <a href="manage_list.php" class="manage-btn">Manage</a>
                    <a href="logout.php" class="upload-btn" style="background:#e74c3c;">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="upload-btn">Login</a>
                <?php endif; ?>
            </div>
        </header>

        <div class="table-container">
            <table id="manualTable">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Category</th>
                        <th>Document Name</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
<?php
$allFiles = [];

foreach ($categories as $category) {
    $dir = "pdf/$category/";
    if (is_dir($dir)) {
        $files = scandir($dir);
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) == "pdf") {
                $allFiles[] = [
                    "category" => $category,
                    "file" => $file
                ];
            }
        }
    }
}

$limit = 10;
$totalFiles = count($allFiles);
$totalPages = ($totalFiles > 0) ? ceil($totalFiles / $limit) : 1;

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
if ($page > $totalPages) $page = $totalPages;

$start = ($page - 1) * $limit;
$filesToShow = array_slice($allFiles, $start, $limit);

$i = $start + 1;

foreach ($filesToShow as $item) {
    echo "<tr data-category='{$item['category']}'>
            <td>$i</td>
            <td>{$item['category']}</td>
            <td class='doc-name'>{$item['file']}</td>
            <td>
              <a class='view-btn' href='pdf/{$item['category']}/{$item['file']}' target='_blank'>Open</a>
            </td>
          </tr>";
    $i++;
}
?>
                </tbody>
            </table>

            <div class="pagination">
                <?php if($page > 1): ?>
                    <a href="?page=<?php echo $page-1; ?>">&laquo; Prev</a>
                <?php endif; ?>

                <?php for($p = 1; $p <= $totalPages; $p++): ?>
                    <a href="?page=<?php echo $p; ?>"
                       class="<?php echo ($p == $page) ? 'active' : ''; ?>">
                       <?php echo $p; ?>
                    </a>
                <?php endfor; ?>

                <?php if($page < $totalPages): ?>
                    <a href="?page=<?php echo $page+1; ?>">Next &raquo;</a>
                <?php endif; ?>
            </div>
        </div>

    </main>
</div>

<script>
function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("hide");
}

document.getElementById("searchInput").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll("#manualTable tbody tr");

    rows.forEach(row => {
        let text = row.querySelector(".doc-name").textContent.toLowerCase();
        let category = row.getAttribute("data-category").toLowerCase();

        row.style.display =
            text.includes(filter) || category.includes(filter)
            ? ""
            : "none";
    });
});

function filterCategory(category, btn) {
    document.querySelectorAll(".nav-btn").forEach(b => b.classList.remove("active"));
    btn.classList.add("active");

    let rows = document.querySelectorAll("#manualTable tbody tr");

    rows.forEach(row => {
        if(category === "all") {
            row.style.display = "";
        } else {
            row.style.display =
                row.getAttribute("data-category") === category ? "" : "none";
        }
    });
}
</script>

</body>
</html>