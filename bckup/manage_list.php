<?php
session_start();

if(!isset($_SESSION['role']) || $_SESSION['role'] !== "IT") {
    header("Location: login.php");
    exit();
}

$allFiles = [];
$categories = [];
$baseDir = "pdf/";

if (is_dir($baseDir)) {
    $folders = scandir($baseDir);

    foreach ($folders as $folder) {
        if ($folder != "." && $folder != ".." && is_dir($baseDir . $folder)) {
            $categories[] = $folder;

            $dir = $baseDir . $folder . "/";
            $files = scandir($dir);

            foreach ($files as $file) {
                if (pathinfo($file, PATHINFO_EXTENSION) == "pdf") {
                    $allFiles[] = [
                        "category" => $folder,
                        "file" => $file
                    ];
                }
            }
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
<title>Manage Documents - IT Manual</title>
<link rel="stylesheet" href="css/style.css">
<style>
    .manage-btn {
        background: #f59e0b;
        color: white;
        padding: 8px 14px;
        border-radius: 6px;
        text-decoration: none;
        font-weight: 500;
        transition: 0.2s;
    }
    .manage-btn:hover {
        background: #d97706;
    }
    .edit-btn {
        background: #f59e0b;
        color: white;
        padding: 5px 10px;
        border-radius: 5px;
        text-decoration: none;
        font-size: 13px;
        transition: 0.2s;
        margin-right: 5px;
    }
    .edit-btn:hover { background: #d97706; }

    .delete-btn {
        background: #e74c3c;
        color: white;
        padding: 5px 10px;
        border-radius: 5px;
        text-decoration: none;
        font-size: 13px;
        transition: 0.2s;
    }
    .delete-btn:hover { background: #c0392b; }

    .back-btn {
        background: #64748b;
        color: white;
        padding: 8px 14px;
        border-radius: 6px;
        text-decoration: none;
        font-weight: 500;
        transition: 0.2s;
    }
    .back-btn:hover { background: #475569; }
</style>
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
            <h1>Manage Documents</h1>

            <div class="top-actions">
                <input type="text" id="searchInput" placeholder="Search document...">
                <a href="upload.php" class="upload-btn">+ Upload</a>
                <a href="index.php" class="back-btn">← Back</a>
                <a href="logout.php" class="upload-btn" style="background:#e74c3c;">Logout</a>
            </div>
        </header>

        <div class="table-container">
            <table id="manageTable">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Category</th>
                        <th>Document Name</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php $i = 1; foreach($allFiles as $item): ?>
                <tr data-category="<?php echo $item['category']; ?>">
                    <td><?php echo $i++; ?></td>
                    <td><?php echo $item['category']; ?></td>
                    <td class="doc-name"><?php echo $item['file']; ?></td>
                    <td>
                        <a class="edit-btn"
                           href="edit.php?category=<?php echo urlencode($item['category']); ?>&file=<?php echo urlencode($item['file']); ?>">
                           Edit
                        </a>
                        <a class="delete-btn"
                           href="delete.php?delete=1&category=<?php echo urlencode($item['category']); ?>&file=<?php echo urlencode($item['file']); ?>"
                           onclick="return confirm('Delete this file?');">
                           Delete
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <div class="pagination" id="pagination"></div>
        </div>

    </main>
</div>

<script>
const LIMIT = 10;
let currentPage = 1;
let allRows = [];
let filteredRows = [];

function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("hide");
}

function init() {
    allRows = Array.from(document.querySelectorAll("#manageTable tbody tr"));
    filteredRows = [...allRows];
    renderPage(1);
}

function renderPage(page) {
    currentPage = page;
    const totalPages = Math.ceil(filteredRows.length / LIMIT) || 1;

    // Hide all rows
    allRows.forEach(r => r.style.display = "none");

    // Show only current page rows
    const start = (page - 1) * LIMIT;
    const end = start + LIMIT;
    filteredRows.slice(start, end).forEach(r => r.style.display = "");

    // Update row numbers
    filteredRows.slice(start, end).forEach((r, idx) => {
        r.querySelector("td:first-child").textContent = start + idx + 1;
    });

    renderPagination(page, totalPages);
}

function renderPagination(page, totalPages) {
    const pag = document.getElementById("pagination");
    pag.innerHTML = "";

    if (page > 1) {
        const a = document.createElement("a");
        a.href = "#";
        a.innerHTML = "&laquo; Prev";
        a.onclick = (e) => { e.preventDefault(); renderPage(page - 1); };
        pag.appendChild(a);
    }

    for (let p = 1; p <= totalPages; p++) {
        const a = document.createElement("a");
        a.href = "#";
        a.textContent = p;
        if (p === page) a.classList.add("active");
        a.onclick = (e) => { e.preventDefault(); renderPage(p); };
        pag.appendChild(a);
    }

    if (page < totalPages) {
        const a = document.createElement("a");
        a.href = "#";
        a.innerHTML = "Next &raquo;";
        a.onclick = (e) => { e.preventDefault(); renderPage(page + 1); };
        pag.appendChild(a);
    }
}

// Search
document.getElementById("searchInput").addEventListener("keyup", function() {
    const filter = this.value.toLowerCase();
    const activeCategory = document.querySelector(".nav-btn.active")?.dataset.category || "all";

    filteredRows = allRows.filter(row => {
        const name = row.querySelector(".doc-name").textContent.toLowerCase();
        const cat = row.getAttribute("data-category").toLowerCase();
        const matchSearch = name.includes(filter) || cat.includes(filter);
        const matchCategory = activeCategory === "all" || cat === activeCategory;
        return matchSearch && matchCategory;
    });

    renderPage(1);
});

// Filter by category
function filterCategory(category, btn) {
    document.querySelectorAll(".nav-btn").forEach(b => b.classList.remove("active"));
    btn.classList.add("active");
    btn.dataset.category = category;

    const searchFilter = document.getElementById("searchInput").value.toLowerCase();

    filteredRows = allRows.filter(row => {
        const name = row.querySelector(".doc-name").textContent.toLowerCase();
        const cat = row.getAttribute("data-category").toLowerCase();
        const matchSearch = name.includes(searchFilter) || cat.includes(searchFilter);
        const matchCategory = category === "all" || cat === category;
        return matchSearch && matchCategory;
    });

    renderPage(1);
}

init();
</script>

</body>
</html>