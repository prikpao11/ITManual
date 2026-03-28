<?php
session_start();

$categories = [];
$baseDir = "pdf/";

// If the server cannot see the pdf folder (e.g. share drive disconnected)
if (!is_dir($baseDir)) {
    die("Unable to access the documents folder. Please check the company network/file system connection");
}

if (is_dir($baseDir)) {
    $folders = scandir($baseDir);
    foreach ($folders as $folder) {
        if ($folder != "." && $folder != ".." && $folder != "word" && is_dir($baseDir . $folder)) {
            $categories[] = $folder;
        }
    }
}

sort($categories);

$allFiles = [];
foreach ($categories as $category) {
    $dir = "pdf/$category/";
    if (is_dir($dir)) {
        $files = scandir($dir);
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) == "pdf") {
              $allFiles[] = ["category" => $category, "file" => $file, "type" => "pdf"];            }
        }
    }
}

$totalFiles = count($allFiles);

// Load click totals for admin
$clickData = [];
if(file_exists("click_count.txt")){
    $clickData = json_decode(file_get_contents("click_count.txt"), true) ?? [];
}
$totalClicks = array_sum($clickData);

// Load download counts for Word files
$downloadData = [];
if (file_exists("download_count.txt")) {
    $downloadData = json_decode(file_get_contents("download_count.txt"), true) ?? [];
}

// Per-file descriptions: PDF vs Word
$pdfDescriptions = [];
if (file_exists("pdf_descriptions.json")) {
    $pdfDescriptions = json_decode(file_get_contents("pdf_descriptions.json"), true) ?? [];
}
$wordDescriptions = [];
if (file_exists("word_descriptions.json")) {
    $wordDescriptions = json_decode(file_get_contents("word_descriptions.json"), true) ?? [];
}

// Word files grouped by category (same idea as PDF)
$wordCategories = [];
$wordDir = "word/";
if (is_dir($wordDir)) {
    $wordFolders = scandir($wordDir);
    foreach ($wordFolders as $folder) {
        if ($folder === "." || $folder === "..") {
            continue;
        }

        $folderPath = $wordDir . $folder;
        if (is_dir($folderPath)) {
            $filesInCategory = [];
            foreach (scandir($folderPath) as $f) {
                $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
                if (in_array($ext, ['doc', 'docx'], true)) {
                    $filesInCategory[] = $f;
                }
            }
            sort($filesInCategory);
            $wordCategories[$folder] = $filesInCategory;
            continue;
        }

        // Files placed directly under word/
        $ext = strtolower(pathinfo($folder, PATHINFO_EXTENSION));
        if (in_array($ext, ['doc', 'docx'], true)) {
            if (!isset($wordCategories['General'])) {
                $wordCategories['General'] = [];
            }
            $wordCategories['General'][] = $folder;
        }
    }

    if (isset($wordCategories['General'])) {
        sort($wordCategories['General']);
    }
    ksort($wordCategories, SORT_NATURAL | SORT_FLAG_CASE);
}

$wordGridFiles = [];
foreach ($wordCategories as $wordCat => $files) {
    foreach ($files as $wfile) {
        $wordPath = ($wordCat === 'General')
            ? 'word/' . $wfile
            : 'word/' . $wordCat . '/' . $wfile;
        $wordGridFiles[] = [
            'category' => $wordCat,
            'file' => $wfile,
            'path' => $wordPath
        ];
    }
}

$isIT = isset($_SESSION['role']) && $_SESSION['role'] === "IT";
$isEditor = isset($_SESSION['role']) && ($_SESSION['role'] === "IT" || $_SESSION['role'] === "user");
$isLoggedIn = !empty($_SESSION['user']);
$totalFiles = count($allFiles) + ($isIT ? count($wordGridFiles) : 0);

function buildDescription($nameNoExt, $category, $typeLabel) {
    $normalized = trim(str_replace(['_', '-'], ' ', $nameNoExt));
    return $typeLabel . " - " . $category . " : " . $normalized;
}

function getDocDescription($path, $fallback, $descriptions) {
    if (is_array($descriptions) && isset($descriptions[$path]) && is_string($descriptions[$path])) {
        $d = trim($descriptions[$path]);
        if ($d !== "") return $d;
    }
    return $fallback;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $isIT ? 'Admin Management' : 'IT Guide Book'; ?></title>
<link rel="stylesheet" href="css/style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<style>
.doc-type-divider{
    grid-column: 1 / -1;
    display: none;
    align-items: center;
    gap: 10px;
    margin: 6px 0 2px;
    color: #6b7280;
    font-weight: 700;
    letter-spacing: .4px;
    text-transform: uppercase;
}
.doc-type-divider::after{
    content: "";
    flex: 1;
    height: 1px;
    background: rgba(107, 114, 128, .35);
}
.card-desc{
    margin-top: 4px;
    font-size: 12px;
    line-height: 1.4;
    color: #6b7280;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.card-edit-desc{
    position: absolute;
    top: 10px;
    right: 10px;
    z-index: 3;
    width: 28px;
    height: 28px;
    border-radius: 10px;
    border: 1px solid rgba(0,0,0,.08);
    background: rgba(255,255,255,.92);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    line-height: 1;
}
.card-edit-desc:hover{
    background: rgba(255,255,255,1);
}
.word-folder-empty{
    cursor: default;
    opacity: .92;
    pointer-events: none;
}
.word-folder-empty .card-overlay{
    display: none;
}
.word-folder-empty .preview-placeholder{
    color: #94a3b8;
}
.word-folder-empty .card-name{
    color: #64748b;
}
</style>
</head>
<body>

<div class="app">
  <aside class="sidebar" id="sidebar">
    <div class="logo">
      <h2>IT Manual</h2>
      <span>Document Hub</span>
    </div>
    <nav>
      <button class="nav-btn active" onclick="filterCategory('all', this)">All Documents</button>
      <hr class="nav-divider">
      <div class="nav-section-label">📘 PDF Files</div>
      <?php foreach ($categories as $cat): ?>
        <button class="nav-btn" onclick="filterCategory('pdf::<?php echo htmlspecialchars($cat); ?>', this)">
          <?php echo htmlspecialchars($cat); ?>
        </button>
      <?php endforeach; ?>

      <?php if($isIT && !empty($wordCategories)): ?>
      <hr class="nav-divider">
      <div class="nav-section-label">📝 Word Files</div>
      <?php foreach($wordCategories as $wordCat => $wordFiles): ?>
        <button class="nav-btn" onclick="filterCategory('word::<?= htmlspecialchars($wordCat) ?>', this)">
           <?= htmlspecialchars($wordCat) ?>
        </button>
      <?php endforeach; ?>
      <?php endif; ?>

      <?php if($isIT): ?>
      <hr class="nav-divider">
      <button class="nav-btn" onclick="window.location='dashboard.php'">📊Dashboard</button>
      <a class="nav-btn" href="word_manage.php">📋 Manage/Upload Docs</a>
      <a class="nav-btn" href="Managepdf.php">📋 Manage/Upload PDF</a>
      <a class="nav-btn" href="register.php">👤 Create user</a>
      <a class="nav-btn" href="edit_user.php">👤 Edit user</a>
      <?php elseif(isset($_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
      <hr class="nav-divider">
      <a class="nav-btn" href="Managepdf.php">📋 Manage / upload PDF</a>
      <?php endif; ?>
    </nav>
  </aside>

  <main class="main">
    <header class="topbar">
      <button class="menu-toggle" onclick="toggleSidebar()">☰</button>
      <h1><?php echo $isIT ? 'Admin Management' : 'Guide Book Manual'; ?></h1>
      <div class="top-actions">
        <div class="search-wrap">
        <input type="text" id="searchInput" placeholder="Search document...">
        </div>
        <?php if($isLoggedIn): ?>
          <a href="logout.php" class="btn btn-danger">Logout</a>
        <?php else: ?>
          <a href="login.php" class="btn btn-ghost">Login</a>
        <?php endif; ?>
      </div>
    </header>

    <div class="content">
      <?php if($isIT): ?>
      <div class="admin-stats">
        <div class="stat-item">
          <span class="stat-icon">📄</span>
          <div>
            <div class="stat-label">All Files</div>
            <div class="stat-value"><?= $totalFiles ?> files</div>
          </div>
        </div>
        <div class="stat-item">
          <span class="stat-icon">👁️</span>
          <div>
            <div class="stat-label">View Count</div>
            <div class="stat-value"><?= $totalClicks ?> views</div>
          </div>
        </div>
        <div class="stat-item">
          <span class="stat-icon">📁</span>
          <div>
            <div class="stat-label">Category</div>
            <div class="stat-value"><?= count($categories) + count($wordCategories) ?> categories</div>
          </div>
        </div>
        <a href="dashboard.php" class="stat-more">📊 View Statistics →</a>
      </div>
      <?php endif; ?>
      <div class="section-header">
        <span class="section-title">Documents</span>
        <span class="doc-count" id="docCount"><?php echo $totalFiles; ?> files</span>
      </div>

      <div class="card-grid" id="cardGrid">
        <?php if (empty($allFiles) && (!$isIT || empty($wordCategories))): ?>
          <div class="no-docs">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
              <path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <p>No documents found</p>
          </div>
        <?php else: ?>
          <div class="doc-type-divider" id="pdfTypeDivider">PDF Documents</div>
          <?php foreach ($allFiles as $item):
            $pdfPath   = "pdf/" . $item['category'] . "/" . $item['file'];
            $nameNoExt = pathinfo($item['file'], PATHINFO_FILENAME);
            $views     = $clickData[$pdfPath] ?? 0;
            $fallbackDesc = buildDescription($nameNoExt, $item['category'], 'PDF');
            $description = getDocDescription($pdfPath, $fallbackDesc, $pdfDescriptions);
          ?>
            <a class="pdf-card" href="count_click.php?file=<?php echo urlencode($pdfPath); ?>" target="_blank"
               data-category="<?php echo htmlspecialchars('pdf::' . $item['category']); ?>"
               data-type="pdf"
               data-label="<?php echo htmlspecialchars(strtolower($item['category'])); ?>"
               data-description="<?php echo htmlspecialchars(strtolower($description)); ?>"
               data-filepath="<?php echo htmlspecialchars($pdfPath); ?>"
               data-name="<?php echo htmlspecialchars(strtolower($nameNoExt)); ?>">
              <div class="card-preview">
                <?php if($isEditor): ?>
                  <button type="button" class="card-edit-desc" title="Edit description" onclick="event.preventDefault(); event.stopPropagation(); editDescription(this);">✎</button>
                <?php endif; ?>
                <div class="loading-spinner"></div>
                <canvas data-pdf="<?php echo htmlspecialchars($pdfPath); ?>" style="display:none;"></canvas>
                <span class="card-badge"><?php echo htmlspecialchars($item['category']); ?></span>
                <div class="card-overlay"><div class="open-icon">↗</div></div>
              </div>
              <div class="card-info">
                <div class="card-name"><?php echo htmlspecialchars($nameNoExt); ?></div>
                <div class="card-desc"><?php echo htmlspecialchars($description); ?></div>
                <div class="card-views">👁 <?= $views ?> views</div>
              </div>
            </a>
          <?php endforeach; ?>
          <?php if($isIT && !empty($wordCategories)): ?>
            <div class="doc-type-divider" id="wordTypeDivider">DOCS Documents</div>
            <?php foreach ($wordCategories as $wordCat => $wordFilesList): ?>
            
                <?php foreach ($wordFilesList as $wfile):
                  $wordPath = ($wordCat === 'General')
                      ? 'word/' . $wfile
                      : 'word/' . $wordCat . '/' . $wfile;
                  $wordNameNoExt = pathinfo($wfile, PATHINFO_FILENAME);
                  $downloads = $downloadData[$wordPath] ?? 0;
                  $wordFallbackDesc = buildDescription($wordNameNoExt, $wordCat, 'DOCS');
                  $wordDescription = getDocDescription($wordPath, $wordFallbackDesc, $wordDescriptions);
                ?>
              <a class="pdf-card" href="count_download.php?file=<?php echo urlencode($wordPath); ?>" target="_blank"
                 data-category="<?php echo htmlspecialchars('word::' . $wordCat); ?>"
                 data-type="word"
                 data-label="<?php echo htmlspecialchars(strtolower($wordCat)); ?>"
                 data-description="<?php echo htmlspecialchars(strtolower($wordDescription)); ?>"
                 data-filepath="<?php echo htmlspecialchars($wordPath); ?>"
                 data-name="<?php echo htmlspecialchars(strtolower($wordNameNoExt)); ?>">
                <div class="card-preview">
                  <button type="button" class="card-edit-desc" title="Edit description" onclick="event.preventDefault(); event.stopPropagation(); editDescription(this);">✎</button>
                  <div class="preview-placeholder">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M14 3v6h6"/></svg>
                    <span>WORD</span>
                  </div>
                  <span class="card-badge"><?php echo htmlspecialchars($wordCat); ?></span>
                  <div class="card-overlay"><div class="open-icon">↗</div></div>
                </div>
                <div class="card-info">
                  <div class="card-name"><?php echo htmlspecialchars($wordNameNoExt); ?></div>
                  <div class="card-desc"><?php echo htmlspecialchars($wordDescription); ?></div>
                  <div class="card-views">⬇ <?= $downloads ?> downloads</div>
                </div>
              </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <div class="pagination" id="pagination"></div>
    </div>
  </main>
</div>

<script>
pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("hide");
}

async function renderPreview(card) {
    const canvas = card.querySelector("canvas");
    if (!canvas || canvas.dataset.loaded) return;
    canvas.dataset.loaded = "1";
    const pdfUrl  = canvas.getAttribute("data-pdf");
    const spinner = card.querySelector(".loading-spinner");
    try {
        const pdf  = await pdfjsLib.getDocument(pdfUrl).promise;
        const page = await pdf.getPage(1);
        const vp0  = page.getViewport({ scale: 1 });
        const scale = (card.querySelector(".card-preview").clientWidth || 180) / vp0.width;
        const vp   = page.getViewport({ scale });
        canvas.width = vp.width; canvas.height = vp.height;
        await page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
        spinner.style.display = 'none';
        canvas.style.display  = 'block';
    } catch(e) {
        spinner.style.display = 'none';
        const ph = document.createElement('div');
        ph.className = 'preview-placeholder';
        ph.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg><span>PDF</span>';
        card.querySelector(".card-preview").appendChild(ph);
    }
}

const LIMIT = 18;
let currentPage = 1;
let activeCategory = 'all';
let searchTerm = '';
let allCards = [];
let filteredCards = [];
const pdfTypeDivider = document.getElementById("pdfTypeDivider");
const wordTypeDivider = document.getElementById("wordTypeDivider");

function updateTypeDividers() {
    if (!pdfTypeDivider && !wordTypeDivider) return;
    const inAllDocuments = activeCategory === 'all';
    const visiblePdf = filteredCards.some(card => (card.getAttribute("data-type") || "") === "pdf");
    const visibleWord = filteredCards.some(card => (card.getAttribute("data-type") || "") === "word");

    if (pdfTypeDivider) {
        pdfTypeDivider.style.display = inAllDocuments && visiblePdf ? "flex" : "none";
    }
    if (wordTypeDivider) {
        wordTypeDivider.style.display = inAllDocuments && visibleWord ? "flex" : "none";
    }
}

function renderPage(page) {
    currentPage = page;
    const totalPages = Math.ceil(filteredCards.length / LIMIT) || 1;
    allCards.forEach(c => c.style.display = 'none');
    const visible = filteredCards.slice((page - 1) * LIMIT, page * LIMIT);
    visible.forEach(c => { c.style.display = ''; renderPreview(c); });
    renderPagination(page, totalPages);
    const fileCount = filteredCards.filter(c => !c.dataset.emptyFolder).length;
    document.getElementById("docCount").textContent = fileCount + " files";
    updateTypeDividers();
}

function renderPagination(page, totalPages) {
    const pag = document.getElementById("pagination");
    pag.innerHTML = "";
    if (totalPages <= 1) return;
    if (page > 1) {
        const a = document.createElement("a");
        a.innerHTML = "&laquo; Prev";
        a.onclick = e => { e.preventDefault(); renderPage(page - 1); };
        pag.appendChild(a);
    }
    for (let p = 1; p <= totalPages; p++) {
        const a = document.createElement("a");
        a.textContent = p;
        if (p === page) a.classList.add("active");
        a.onclick = e => { e.preventDefault(); renderPage(p); };
        pag.appendChild(a);
    }
    if (page < totalPages) {
        const a = document.createElement("a");
        a.innerHTML = "Next &raquo;";
        a.onclick = e => { e.preventDefault(); renderPage(page + 1); };
        pag.appendChild(a);
    }
}

function applyFilter() {
    filteredCards = allCards.filter(card => {
        const name = card.getAttribute("data-name") || "";
        const cat  = card.getAttribute("data-category") || "";
        const label = card.getAttribute("data-label") || "";
        const description = card.getAttribute("data-description") || "";
        const isSearchMatch = !searchTerm || name.includes(searchTerm) || label.includes(searchTerm) || description.includes(searchTerm);
        const isCategoryMatch = activeCategory === 'all'
            || activeCategory === 'word::all' && cat.startsWith('word::')
            || cat === activeCategory;
        return isSearchMatch && isCategoryMatch;
    });
    renderPage(1);
}

document.getElementById("searchInput").addEventListener("keyup", function() {
    searchTerm = this.value.toLowerCase();
    applyFilter();
});

function filterCategory(category, btn) {
    document.querySelectorAll(".nav-btn").forEach(b => b.classList.remove("active"));
    btn.classList.add("active");
    activeCategory = category;
    applyFilter();
}

allCards = Array.from(document.querySelectorAll("#cardGrid .pdf-card"));
filteredCards = [...allCards];
renderPage(1);
</script>
<?php if($isEditor): ?>
<script>
async function editDescription(btn) {
    const card = btn.closest(".pdf-card");
    if (!card) return;
    const filePath = card.getAttribute("data-filepath") || "";
    const current = card.getAttribute("data-description") || "";

    const input = prompt("Description (short summary for search/cards)\nLeave empty to clear:", current);
    if (input === null) return;
    const newDesc = (input || "").trim().replace(/\s+/g, " ");

    try {
        const res = await fetch("save_description.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ file: filePath, description: newDesc })
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.ok) throw new Error(data.error || "save_failed");

        card.setAttribute("data-description", newDesc.toLowerCase());
        const descEl = card.querySelector(".card-desc");
        if (descEl) descEl.textContent = newDesc || "";
        applyFilter();
    } catch (e) {
        alert("Save description failed: " + (e && e.message ? e.message : e));
    }
}
</script>
<?php endif; ?>
<script>

document.querySelectorAll(".pdf-card").forEach(card => {

const name = card.getAttribute("data-name");

const preview = card.querySelector(".card-preview");

if(!preview) return;

const imgJpg = "cover/" + name + ".jpg";
const imgPng = "cover/" + name + ".png";

const img = document.createElement("img");

img.className = "cover-img"

img.onerror = function(){
img.src = imgPng;
img.onerror = function(){
img.remove();
};
};

img.src = imgJpg;

preview.prepend(img);

});

</script>
</body>
</html>