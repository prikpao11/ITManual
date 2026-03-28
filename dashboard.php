<?php
session_start();
date_default_timezone_set('Asia/Bangkok');
if(!isset($_SESSION['role']) || $_SESSION['role'] !== "IT"){
header("location: index.php");
exit();
}

$file = "click_count.txt";
$data = [];

if(file_exists($file)){
  $data = json_decode(file_get_contents($file), true) ?? [];
}

$downloadFile = "download_count.txt";
$downloadData = [];
if(file_exists($downloadFile)){
  $downloadData = json_decode(file_get_contents($downloadFile), true) ?? [];
}

$labels = array_keys($data);
$values = array_values($data);

$totalClick = array_sum($values);
$totalPDF = count($labels);
arsort($data);
$top5  = array_slice($data, 0, 5,  true);
$top10 = array_slice($data, 0, 10, true);

$totalDownload = array_sum(array_values($downloadData));
arsort($downloadData);
$top10Download = array_slice($downloadData, 0, 10, true);


?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
<style>
*{ box-sizing:border-box; margin:0; padding:0; }

body{
  font-family:"Segoe UI", Arial, sans-serif;
  background:#f4f6fb;
  color:#333;
}

/* ── HEADER ── */
.header{
  background:#fff;
  padding:16px 30px;
  box-shadow:0 2px 10px rgba(0,0,0,0.08);
  display:flex;
  justify-content:space-between;
  align-items:center;
  flex-wrap:wrap;
  gap:10px;
}
.header h1{ font-size:20px; font-weight:700; }
.header-actions{ display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
.back  { background:#111;    color:#fff; padding:8px 14px; border-radius:6px; text-decoration:none; font-size:13px; }

/* ── CONTAINER ── */
.container{ padding:28px 30px; max-width:1400px; margin:auto; }

/* ── STAT CARDS ── */
.cards{
  display:grid;
  grid-template-columns:repeat(4,1fr);
  gap:18px;
  margin-bottom:28px;
}
.card{
  color:#fff; padding:22px 24px; border-radius:14px;
  box-shadow:0 6px 18px rgba(0,0,0,0.10);
  transition:.2s; display:flex; align-items:center; gap:16px;
}
.card:hover{ transform:translateY(-3px); }
.card-icon{
  font-size:26px; background:rgba(255,255,255,0.2);
  border-radius:12px; width:50px; height:50px;
  display:flex; align-items:center; justify-content:center; flex-shrink:0;
}
.card-body h3{ font-size:12px; font-weight:500; opacity:.85; margin-bottom:5px; }
.card-body h2{ font-size:26px; font-weight:700; line-height:1; }
.card-body small{ font-size:11px; opacity:.75; margin-top:4px; display:block; }
.blue  { background:linear-gradient(135deg,#3b82f6,#2563eb); }
.green { background:linear-gradient(135deg,#10b981,#059669); }
.orange{ background:linear-gradient(135deg,#f59e0b,#d97706); }
.red   { background:linear-gradient(135deg,#ef4444,#dc2626); }

/* ── CHART BOX ── */
.chart-box{
  background:#fff; padding:24px; border-radius:14px;
  box-shadow:0 4px 12px rgba(0,0,0,0.06); margin-bottom:24px;
}
.chart-box h3{ font-size:15px; font-weight:700; margin-bottom:16px; color:#1e293b; }

/* Tab */
.tab-bar{ display:flex; gap:0; border-bottom:2px solid #e5e7eb; margin-bottom:20px; }
.tab-btn{
  padding:10px 26px; border:none;
  border-bottom:3px solid transparent; margin-bottom:-2px;
  cursor:pointer; font-size:13px; font-weight:600;
  background:transparent; color:#999; transition:.2s;
}
.tab-btn.active{ color:#3b82f6; border-bottom:3px solid #3b82f6; }

/* Loading */
.chart-loading{
  display:flex; align-items:center; justify-content:center;
  height:500px; color:#94a3b8; font-size:14px; gap:10px;
}
.spinner{
  width:24px; height:24px;
  border:3px solid #e2e8f0; border-top-color:#3b82f6;
  border-radius:50%; animation:spin .7s linear infinite;
}
@keyframes spin{ to{ transform:rotate(360deg); } }

/* Filter bar */
.filter-bar{
  display:flex; gap:10px; flex-wrap:wrap;
  margin-bottom:16px; align-items:center;
}
.filter-bar input{
  padding:8px 14px; border:1px solid #e2e8f0;
  border-radius:8px; font-size:13px; outline:none; width:220px; transition:.2s;
}
.filter-bar input:focus{ border-color:#3b82f6; }
.filter-bar select{
  padding:8px 14px; border:1px solid #e2e8f0;
  border-radius:8px; font-size:13px; outline:none; background:#fff; cursor:pointer;
}
.filter-label{ font-size:13px; color:#64748b; font-weight:500; }

/* Table */
.table-wrap{ overflow-x:auto; }
table{ width:100%; border-collapse:collapse; font-size:14px; }
th{
  text-align:left; padding:11px 14px;
  background:#f8fafc; font-weight:600; color:#475569; font-size:13px;
  cursor:pointer; user-select:none; white-space:nowrap;
}
th:hover{ background:#f1f5f9; }
th .sort-icon{ margin-left:4px; opacity:.4; font-size:11px; }
th.sorted .sort-icon{ opacity:1; color:#3b82f6; }
td{ padding:11px 14px; border-bottom:1px solid #f1f5f9; }
tbody tr:hover{ background:#f8fafc; }
.no-data{ text-align:center; padding:40px; color:#94a3b8; font-size:14px; }

.trend-bar{ width:100%; height:8px; background:#e5e7eb; border-radius:6px; overflow:hidden; }
.trend-fill{ height:100%; background:#3b82f6; border-radius:6px; }

.rank-badge{
  display:inline-flex; align-items:center; justify-content:center;
  width:26px; height:26px; border-radius:50%; font-size:12px; font-weight:700;
}
.rank-1{ background:#FFD700; color:#7c5900; }
.rank-2{ background:#C0C0C0; color:#444; }
.rank-3{ background:#CD7F32; color:#fff; }
.rank-n{ background:#f1f5f9; color:#64748b; }

/* Top grid */
.top-grid{ display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:0; }

/* Pagination */
.pagination{ display:flex; gap:6px; justify-content:flex-end; margin-top:14px; flex-wrap:wrap; }
.page-btn{
  padding:6px 12px; border:1px solid #e2e8f0;
  border-radius:6px; font-size:13px; cursor:pointer;
  background:#fff; color:#475569; transition:.2s;
}
.page-btn:hover{ border-color:#3b82f6; color:#3b82f6; }
.page-btn.active{ background:#3b82f6; border-color:#3b82f6; color:#fff; }

/* Responsive */
@media(max-width:1100px){
  .cards{ grid-template-columns:repeat(2,1fr); }
  .top-grid{ grid-template-columns:1fr; }
}
@media(max-width:700px){
  .header{ flex-direction:column; align-items:flex-start; }
  .cards{ grid-template-columns:repeat(2,1fr); }
  .container{ padding:16px; }
  .filter-bar input{ width:100%; }
}
@media(max-width:480px){
  .cards{ grid-template-columns:1fr; }
}
</style>
</head>
<body>

<!-- HEADER -->
<div class="header">
  <h1>📊 PDF Analytics Dashboard</h1>
  <div class="header-actions">
    <a href="index.php" class="back">← Back</a>
  </div>
</div>

<div class="container">

  <!-- STAT CARDS -->
  <div class="cards">
    <div class="card blue">
      <div class="card-icon">📄</div>
      <div class="card-body">
        <h3>Total PDF</h3>
        <h2><?php echo $totalPDF ?></h2>
        <small>All Documents</small>
      </div>
    </div>
    <div class="card green">
      <div class="card-icon">👆</div>
      <div class="card-body">
        <h3>Total Clicks</h3>
        <h2><?php echo $totalClick ?></h2>
      </div>
    </div>
    <div class="card orange">
      <div class="card-icon">⭐</div>
      <div class="card-body">
        <h3>Most Clicked</h3>
        <h2 style="font-size:14px;margin-top:4px;line-height:1.4;">
          <?php
            if($labels && $values){
              $maxIdx = array_search(max($values), $values);
              echo $maxIdx !== false ? htmlspecialchars(pathinfo(basename($labels[$maxIdx]), PATHINFO_FILENAME)) : '-';
            } else { echo '-'; }
          ?>
        </h2>
      </div>
    </div>
    <div class="card red">
      <div class="card-icon">📈</div>
      <div class="card-body">
        <h3>Max Clicks</h3>
        <h2><?php echo $values ? max($values) : 0 ?></h2>
        <small>Max Clicks / File</small>
      </div>
    </div>
  </div>

  <!-- CALENDAR DATE RANGE FILTER + EXPORT -->
  <div class="chart-box" id="calendarBox">
    <h3>📅 Filter by Date Range</h3>
    <div class="filter-bar" style="flex-wrap:wrap;gap:10px;align-items:center;">
      <span class="filter-label">From:</span>
      <input type="date" id="dateFrom" style="padding:8px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;outline:none;" oninput="applyDateFilter()">
      <span class="filter-label">To:</span>
      <input type="date" id="dateTo" style="padding:8px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;outline:none;" oninput="applyDateFilter()">
      <button onclick="setQuick('today')" style="padding:7px 13px;border:1px solid #e2e8f0;border-radius:7px;font-size:12px;cursor:pointer;background:#f8fafc;">Today</button>
      <button onclick="setQuick('7')"     style="padding:7px 13px;border:1px solid #e2e8f0;border-radius:7px;font-size:12px;cursor:pointer;background:#f8fafc;">7 Days</button>
      <button onclick="setQuick('30')"    style="padding:7px 13px;border:1px solid #e2e8f0;border-radius:7px;font-size:12px;cursor:pointer;background:#f8fafc;">30 Days</button>
      <button onclick="setQuick('month')" style="padding:7px 13px;border:1px solid #e2e8f0;border-radius:7px;font-size:12px;cursor:pointer;background:#f8fafc;">This Month</button>
      <button onclick="setQuick('all')"   style="padding:7px 13px;border:1px solid #3b82f6;border-radius:7px;font-size:12px;cursor:pointer;background:#3b82f6;color:#fff;">All</button>
      <div style="margin-left:auto;display:flex;gap:8px;align-items:center;">
        <button onclick="exportCSV()" style="padding:7px 14px;background:#10b981;color:#fff;border:none;border-radius:7px;font-size:12px;cursor:pointer;font-weight:600;">⬇ Export CSV</button>
        <button onclick="printTable()" style="padding:7px 14px;background:#3b82f6;color:#fff;border:none;border-radius:7px;font-size:12px;cursor:pointer;font-weight:600;">🖨 Print</button>
      </div>
    </div>
    <div style="display:flex;align-items:center;gap:16px;margin-top:6px;">
      <span id="calFilterInfo" style="font-size:12px;color:#94a3b8;"></span>
    </div>
    <div id="calGrid" style="margin-top:12px;"></div>
  </div>

  <!-- CHART TABS -->
  <div class="chart-box">
    <div class="tab-bar">
      <button class="tab-btn active" onclick="switchChart('bar',this)">📊 Bar Chart</button>
      <button class="tab-btn"        onclick="switchChart('pie',this)">🥧 Pie Chart</button>
      <button class="tab-btn"        onclick="switchChart('line',this)">📈 Line Chart</button>
    </div>

    <div id="wrapBar">
      <div class="chart-loading" id="loadBar"><div class="spinner"></div> Loading...</div>
      <canvas id="barChart" style="display:none;width:100%!important;height:500px!important;"></canvas>
    </div>

    <div id="wrapPie" style="display:none;">
      <div class="chart-loading" id="loadPie"><div class="spinner"></div> Loading...</div>
      <div style="display:flex;justify-content:center;">
        <canvas id="pieChart" style="display:none;width:100%!important;max-width:520px;height:440px!important;"></canvas>
      </div>
    </div>

    <div id="wrapLine" style="display:none;">
      <div style="font-size:13px;color:#b45309;margin-bottom:12px;padding:8px 12px;background:#fffbeb;border-radius:6px;border:1px solid #fde68a;">
        ⚠️ Line Chart แสดงข้อมูลจำลอง (Simulated) — ระบบยังไม่มี timestamp จริง
      </div>
      <canvas id="lineChart" style="width:100%!important;height:500px!important;"></canvas>
    </div>
  </div>

  <!-- CLICK TABLE -->
  <div class="chart-box">
    <h3>📋 Click Table</h3>
    <div class="filter-bar">
      <span class="filter-label">🔍 Search:</span>
      <input type="text" id="searchInput" placeholder="Search PDF name...">
      <span class="filter-label">Sort by:</span>
      <select id="sortSelect" onchange="onSortChange()">
        <option value="click_desc">Clicks: High → Low</option>
        <option value="click_asc">Clicks: Low → High</option>
        <option value="name_asc">Name: A → Z</option>
        <option value="name_desc">Name: Z → A</option>
      </select>
      <span id="tableCount" style="font-size:13px;color:#94a3b8;margin-left:auto;"></span>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th onclick="sortBy('name')">PDF Name <span class="sort-icon">↕</span></th>
            <th onclick="sortBy('click')">Clicks <span class="sort-icon">↕</span></th>
            <th onclick="sortBy('pct')">% <span class="sort-icon">↕</span></th>
            <th>Trend</th>
          </tr>
        </thead>
        <tbody id="tableBody"></tbody>
      </table>
    </div>
    <div class="pagination" id="pagination"></div>
  </div>

  <!-- TOP 5 / TOP 10 -->
  <div class="top-grid">
    <div class="chart-box" style="margin-bottom:0;">
      <h3>🏆 Top 5 Most Clicked</h3>
      <table>
        <tr><th>Rank</th><th>PDF Name</th><th>Clicks</th></tr>
        <?php $r=1; foreach($top5 as $f=>$c): $n=pathinfo(basename($f),PATHINFO_FILENAME); ?>
        <tr>
          <td><span class="rank-badge rank-<?php echo $r<=3?$r:'n';?>"><?php echo $r;?></span></td>
          <td><?php echo htmlspecialchars($n);?></td>
          <td><strong><?php echo $c;?></strong></td>
        </tr>
        <?php $r++; endforeach; ?>
      </table>
    </div>
    <div class="chart-box" style="margin-bottom:0;">
      <h3>📊 Top 10 Most Clicked</h3>
      <table>
        <tr><th>Rank</th><th>PDF Name</th><th>Clicks</th></tr>
        <?php $r=1; foreach($top10 as $f=>$c): $n=pathinfo(basename($f),PATHINFO_FILENAME); ?>
        <tr>
          <td><span class="rank-badge rank-<?php echo $r<=3?$r:'n';?>"><?php echo $r;?></span></td>
          <td><?php echo htmlspecialchars($n);?></td>
          <td><strong><?php echo $c;?></strong></td>
        </tr>
        <?php $r++; endforeach; ?>
      </table>
    </div>
  </div>

  <!-- TOP 10 DOWNLOAD -->
  <div class="chart-box" style="margin-top:20px;">
    <h3>⬇ Top 10 Most Downloaded</h3>
    <?php if(empty($top10Download)): ?>
      <div class="no-data">No download data yet</div>
    <?php else: ?>
    <table>
      <tr><th>Rank</th><th>File</th><th>Downloads</th></tr>
      <?php $r=1; foreach($top10Download as $f=>$c): $n=pathinfo(basename($f),PATHINFO_FILENAME); ?>
      <tr>
        <td><span class="rank-badge rank-<?php echo $r<=3?$r:'n';?>"><?php echo $r;?></span></td>
        <td><?php echo htmlspecialchars($n);?></td>
        <td><strong><?php echo $c;?></strong></td>
      </tr>
      <?php $r++; endforeach; ?>
    </table>
    <div style="margin-top:10px;font-size:12px;color:#94a3b8;">
      Total downloads: <strong style="color:#1e293b;"><?php echo $totalDownload; ?></strong>
    </div>
    <?php endif; ?>
  </div>

</div>

<script>
const rawLabels  = <?php echo json_encode(array_map(function($f){return pathinfo(basename($f),PATHINFO_FILENAME);},$labels)); ?>;
const rawValues  = <?php echo json_encode($values); ?>;
const totalClick = <?php echo $totalClick ?: 0; ?>;
const colors     = ["#3b82f6","#10b981","#f59e0b","#ef4444","#8b5cf6","#14b8a6","#f43f5e","#06b6d4","#84cc16","#f97316"];

let barReady=false, pieReady=false, lineReady=false;

function initBar(){
  if(barReady) return; barReady=true;
  let sorted = rawLabels.map((l,i)=>({label:l,value:rawValues[i]})).sort((a,b)=>b.value-a.value);
  document.getElementById('loadBar').style.display='none';
  const c=document.getElementById('barChart'); c.style.display='block';
  new Chart(c,{
    type:'bar',
    data:{
      labels:sorted.map(x=>x.label),
      datasets:[{label:'Clicks',data:sorted.map(x=>x.value),backgroundColor:colors,borderRadius:8,borderWidth:0}]
    },
    options:{
      responsive:true,
      plugins:{
        legend:{display:false},
        title:{display:true,text:'PDF Click Statistics',font:{size:14}},
        datalabels:{anchor:'end',align:'top',color:'#1e293b',font:{weight:'bold',size:12}}
      },
      scales:{
        y:{beginAtZero:true,ticks:{stepSize:1},grid:{color:'#f1f5f9'}},
        x:{grid:{display:false},ticks:{maxRotation:40,minRotation:30,font:{size:11}}}
      }
    },
    plugins:[ChartDataLabels]
  });
}

function initPie(){
  if(pieReady) return; pieReady=true;
  document.getElementById('loadPie').style.display='none';
  const c=document.getElementById('pieChart'); c.style.display='block';
  new Chart(c,{
    type:'pie',
    data:{labels:rawLabels,datasets:[{data:rawValues,backgroundColor:colors}]},
    options:{
      responsive:true,
      plugins:{
        legend:{position:'bottom',labels:{font:{size:12},padding:14}},
        title:{display:true,text:'PDF Distribution',font:{size:14}},
        datalabels:{color:'#fff',font:{weight:'bold',size:12},formatter:(v)=>v>0?v:''}
      }
    },
    plugins:[ChartDataLabels]
  });
}

function initLine(){
  if(lineReady) return; lineReady=true;
  let sorted = rawLabels.map((l,i)=>({label:l,value:rawValues[i]})).sort((a,b)=>b.value-a.value).slice(0,7);
  const days  = ['Day 1','Day 2','Day 3','Day 4','Day 5','Day 6','Day 7'];
  const datasets = sorted.map((item,i)=>({
    label:item.label,
    data:Array.from({length:7},(_,d)=>Math.max(0,Math.round(item.value*(0.5+Math.random()*0.8)/(d*0.4+1)))),
    borderColor:colors[i], backgroundColor:colors[i]+'22',
    borderWidth:2, pointRadius:5, fill:false, tension:0.4
  }));
  new Chart(document.getElementById('lineChart'),{
    type:'line',
    data:{labels:days,datasets},
    options:{
      responsive:true,
      plugins:{
        legend:{position:'bottom',labels:{font:{size:12}}},
        title:{display:true,text:'Click Trend — Top 7 PDFs',font:{size:14}},
        datalabels:{display:false}
      },
      scales:{
        y:{beginAtZero:true,grid:{color:'#f1f5f9'}},
        x:{grid:{display:false}}
      }
    },
    plugins:[ChartDataLabels]
  });
}

function switchChart(type,btn){
  document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
  btn.classList.add('active');
  document.getElementById('wrapBar').style.display  = type==='bar'  ? 'block':'none';
  document.getElementById('wrapPie').style.display  = type==='pie'  ? 'block':'none';
  document.getElementById('wrapLine').style.display = type==='line' ? 'block':'none';
  if(type==='bar')  initBar();
  if(type==='pie')  initPie();
  if(type==='line') initLine();
}

setTimeout(initBar,100);

/* ── TABLE ── */
let tableData = rawLabels.map((l,i)=>({
  name:l, click:rawValues[i],
  pct: totalClick ? +((rawValues[i]/totalClick)*100).toFixed(1) : 0
}));
let sortField='click', sortDir='desc', currentPage=1;
const PAGE_SIZE=10;

document.getElementById('searchInput').addEventListener('input',()=>{ currentPage=1; renderTable(); });

function onSortChange(){
  const v=document.getElementById('sortSelect').value;
  if(v==='click_desc'){sortField='click';sortDir='desc';}
  if(v==='click_asc') {sortField='click';sortDir='asc';}
  if(v==='name_asc')  {sortField='name'; sortDir='asc';}
  if(v==='name_desc') {sortField='name'; sortDir='desc';}
  currentPage=1; renderTable();
}

function sortBy(field){
  if(sortField===field){ sortDir=sortDir==='asc'?'desc':'asc'; }
  else { sortField=field; sortDir='desc'; }
  currentPage=1; renderTable();
}

function renderTable(){
  const q=document.getElementById('searchInput').value.toLowerCase();
  let filtered=tableData.filter(r=>r.name.toLowerCase().includes(q));
  filtered.sort((a,b)=>{
    let va=a[sortField],vb=b[sortField];
    if(typeof va==='string') return sortDir==='asc'?va.localeCompare(vb):vb.localeCompare(va);
    return sortDir==='asc'?va-vb:vb-va;
  });
  document.getElementById('tableCount').textContent=`${filtered.length} items`;
  const totalPages=Math.max(1,Math.ceil(filtered.length/PAGE_SIZE));
  if(currentPage>totalPages) currentPage=totalPages;
  const slice=filtered.slice((currentPage-1)*PAGE_SIZE,currentPage*PAGE_SIZE);
  const tbody=document.getElementById('tableBody');
  if(!slice.length){
    tbody.innerHTML=`<tr><td colspan="5" class="no-data">No data found</td></tr>`;
  } else {
    tbody.innerHTML=slice.map((r,i)=>{
      const gr=(currentPage-1)*PAGE_SIZE+i+1;
      const rc=gr===1?'rank-1':gr===2?'rank-2':gr===3?'rank-3':'rank-n';
      const bg=gr===1?'background:#fffbeb;':gr===2?'background:#f8fafc;':gr===3?'background:#fff7f0;':'';
      return `<tr style="${bg}">
        <td><span class="rank-badge ${rc}">${gr}</span></td>
        <td>${r.name}</td>
        <td><strong>${r.click}</strong></td>
        <td>${r.pct}%</td>
        <td><div class="trend-bar"><div class="trend-fill" style="width:${r.pct}%"></div></div></td>
      </tr>`;
    }).join('');
  }
  const pag=document.getElementById('pagination');
  pag.innerHTML='';
  if(totalPages>1){
    if(currentPage>1){
      const b=document.createElement('button');b.className='page-btn';b.textContent='‹';
      b.onclick=()=>{currentPage--;renderTable();};pag.appendChild(b);
    }
    for(let p=1;p<=totalPages;p++){
      const b=document.createElement('button');
      b.className='page-btn'+(p===currentPage?' active':'');
      b.textContent=p;
      b.onclick=(pp=>()=>{currentPage=pp;renderTable();})(p);
      pag.appendChild(b);
    }
    if(currentPage<totalPages){
      const b=document.createElement('button');b.className='page-btn';b.textContent='›';
      b.onclick=()=>{currentPage++;renderTable();};pag.appendChild(b);
    }
  }
}

renderTable();

/* ── CALENDAR & DATE FILTER ── */
let activeDateFrom = null, activeDateTo = null, activeQuickMode = 'all';

const quickLabels = {
  'all':   'ทั้งหมด (All)',
  'today': 'วันนี้ (Today)',
  '7':     '7 วันล่าสุด (Last 7 Days)',
  '30':    '30 วันล่าสุด (Last 30 Days)',
  'month': 'เดือนนี้ (This Month)',
  'custom':'กำหนดเอง (Custom Range)'
};

function todayStr(){
  return new Date().toISOString().slice(0,10);
}

function setQuick(mode){
  activeQuickMode = mode;
  const today = new Date();
  const fmt = d => d.toISOString().slice(0,10);
  if(mode==='all'){
    document.getElementById('dateFrom').value='';
    document.getElementById('dateTo').value='';
    activeDateFrom=null; activeDateTo=null;
    document.getElementById('calFilterInfo').textContent='Showing all data';
    renderCalGrid(null,null);
    const note=document.getElementById('dateRangeNote'); if(note) note.remove();
    return;
  }
  let from=new Date(today), to=new Date(today);
  if(mode==='7')      { from.setDate(today.getDate()-6); }
  else if(mode==='30'){ from.setDate(today.getDate()-29); }
  else if(mode==='month'){ from=new Date(today.getFullYear(),today.getMonth(),1); }
  document.getElementById('dateFrom').value=fmt(from);
  document.getElementById('dateTo').value=fmt(to);
  applyDateFilter(true); // true = called from quick button
}

function applyDateFilter(fromQuick=false){
  activeDateFrom = document.getElementById('dateFrom').value || null;
  activeDateTo   = document.getElementById('dateTo').value   || null;
  // ถ้า user พิมพ์วันที่เอง (ไม่ได้กด quick) ให้ set เป็น custom
  if(!fromQuick && (activeDateFrom || activeDateTo)){
    activeQuickMode = 'custom';
  }
  let info='';
  if(activeDateFrom && activeDateTo) info=`${activeDateFrom} → ${activeDateTo}`;
  else if(activeDateFrom) info=`From ${activeDateFrom}`;
  else if(activeDateTo)   info=`Until ${activeDateTo}`;
  else info='Showing all data';
  document.getElementById('calFilterInfo').textContent=info;
  renderCalGrid(activeDateFrom, activeDateTo);
  let note=document.getElementById('dateRangeNote');
  if(activeDateFrom||activeDateTo){
    if(!note){
      note=document.createElement('div');
      note.id='dateRangeNote';
      note.style.cssText='font-size:12px;color:#b45309;margin-bottom:12px;padding:8px 12px;background:#fffbeb;border-radius:6px;border:1px solid #fde68a;';
      note.innerHTML='⚠️ ข้อมูลปัจจุบันเป็นยอดรวม ไม่มี timestamp — ตัวกรองวันที่พร้อมใช้งานทันทีเมื่อเพิ่ม timestamp ในไฟล์ข้อมูล';
      const tb=document.getElementById('tableBody');
      tb.closest('.table-wrap').before(note);
    }
  } else {
    if(note) note.remove();
  }
}

function renderCalGrid(from, to){
  const container=document.getElementById('calGrid');
  if(!from && !to){ container.innerHTML=''; return; }
  const refDate=from?new Date(from):new Date(to);
  const year=refDate.getFullYear(), month=refDate.getMonth();
  const firstDay=new Date(year,month,1).getDay();
  const daysInMonth=new Date(year,month+1,0).getDate();
  const monthName=refDate.toLocaleString('th-TH',{month:'long',year:'numeric'});
  let html=`<div style="max-width:300px;">
    <div style="text-align:center;font-weight:600;font-size:14px;margin-bottom:10px;color:#1e293b;">${monthName}</div>
    <table style="width:100%;border-collapse:collapse;font-size:12px;">
    <tr>${['อา','จ','อ','พ','พฤ','ศ','ส'].map(d=>`<th style="padding:5px;text-align:center;color:#64748b;">${d}</th>`).join('')}</tr><tr>`;
  for(let i=0;i<firstDay;i++) html+=`<td></td>`;
  for(let d=1;d<=daysInMonth;d++){
    const ds=`${year}-${String(month+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
    const inRange=((!from||ds>=from)&&(!to||ds<=to));
    const isEnd=(ds===from||ds===to);
    let s='padding:5px;text-align:center;border-radius:50%;width:28px;height:28px;';
    if(isEnd) s+='background:#3b82f6;color:#fff;font-weight:700;';
    else if(inRange) s+='background:#dbeafe;color:#1d4ed8;';
    html+=`<td style="padding:2px;"><div style="${s}">${d}</div></td>`;
    if((firstDay+d)%7===0 && d<daysInMonth) html+=`</tr><tr>`;
  }
  html+=`</tr></table></div>`;
  container.innerHTML=html;
}

/* ── EXPORT CSV ── */
function exportCSV(){
  const q=document.getElementById('searchInput').value.toLowerCase();
  let rows=tableData.filter(r=>r.name.toLowerCase().includes(q));
  rows.sort((a,b)=>b.click-a.click);
  const from=document.getElementById('dateFrom').value;
  const to=document.getElementById('dateTo').value;
  const periodLabel = quickLabels[activeQuickMode] || quickLabels['custom'];
  let csv='';
  csv+=`"ช่วงเวลา: ${periodLabel}"\n`;
  if(from||to) csv+=`"วันที่: ${from||'All'} ~ ${to||'All'}"\n`;
  csv+=`"ส่งออกเมื่อ: ${new Date().toLocaleString('th-TH')}"\n`;
  csv+='\n';
  csv+='Rank,PDF Name,Clicks,%\n';
  rows.forEach((r,i)=>{ csv+=`${i+1},"${r.name}",${r.click},${r.pct}%\n`; });
  const blob=new Blob(['\ufeff'+csv],{type:'text/csv;charset=utf-8'});
  const a=document.createElement('a');
  a.href=URL.createObjectURL(blob);
  a.download=`pdf_analytics_${todayStr()}.csv`;
  a.click();
}

/* ── PRINT ── */
function printTable(){
  const q=document.getElementById('searchInput').value.toLowerCase();
  let rows=tableData.filter(r=>r.name.toLowerCase().includes(q));
  rows.sort((a,b)=>b.click-a.click);
  const from=document.getElementById('dateFrom').value;
  const to=document.getElementById('dateTo').value;
  const periodLabel = quickLabels[activeQuickMode] || quickLabels['custom'];
  const rangeRow = (from||to)
    ? `<tr><td style="color:#64748b;padding:4px 0;">วันที่:</td><td style="padding:4px 0;"><strong>${from||'All'} → ${to||'All'}</strong></td></tr>`
    : '';
  const range=`<table style="margin-bottom:16px;font-size:13px;border-collapse:collapse;">
    <tr><td style="color:#64748b;padding:4px 0;padding-right:16px;">ช่วงเวลา:</td><td style="padding:4px 0;"><strong>${periodLabel}</strong></td></tr>
    ${rangeRow}
    <tr><td style="color:#64748b;padding:4px 0;padding-right:16px;">ส่งออกเมื่อ:</td><td style="padding:4px 0;">${new Date().toLocaleString('th-TH')}</td></tr>
  </table>`;
  const tbl=`<table border="1" cellpadding="8" cellspacing="0" style="border-collapse:collapse;width:100%;font-size:13px;">
    <thead style="background:#f8fafc;"><tr><th>#</th><th>PDF Name</th><th>Clicks</th><th>%</th></tr></thead>
    <tbody>${rows.map((r,i)=>`<tr><td>${i+1}</td><td>${r.name}</td><td>${r.click}</td><td>${r.pct}%</td></tr>`).join('')}</tbody>
  </table>`;
  const w=window.open('','_blank');
  w.document.write(`<!DOCTYPE html><html><head><title>PDF Analytics Export</title>
    <style>body{font-family:Arial,sans-serif;padding:20px;}h2{margin-bottom:12px;}
    th,td{padding:8px;border:1px solid #ddd;text-align:left;}th{background:#f8fafc;}
    @media print{button{display:none;}}</style></head>
    <body><h2>📊 PDF Analytics Dashboard</h2>${range}
    ${tbl}<br><button onclick="window.print()">🖨 Print</button></body></html>`);
  w.document.close();
}
</script>
</body>
</html>