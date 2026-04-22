<?php
session_start();
include "config.php";

if(!isset($_SESSION['user'])){
    header("Location: login.php");
    exit();
}

$email = $_SESSION['user'];
$user_q = mysqli_query($conn,"SELECT id FROM users WHERE email='$email'");
$user = mysqli_fetch_assoc($user_q);
$user_id = $user['id'];

$where = "user_id='$user_id'";

if(!empty($_GET['market'])){
    $where .= " AND market='".$_GET['market']."'";
}
if(!empty($_GET['type'])){
    $where .= " AND type='".$_GET['type']."'";
}
if(!empty($_GET['search'])){
    $where .= " AND pair_name LIKE '%".$_GET['search']."%'";
}

$result = mysqli_query($conn,"SELECT * FROM trades WHERE $where");

/* STATS */
$total_profit=0; $total_trades=0; $total_pips=0; $wins=0;

while($r=mysqli_fetch_assoc($result)){
    $total_profit += $r['profit'];
    $total_trades++;
    $total_pips += $r['pips'];
    if($r['profit']>0) $wins++;
}

$win_rate = $total_trades ? ($wins/$total_trades)*100 : 0;

$best = mysqli_fetch_assoc(mysqli_query($conn,"SELECT MAX(profit) v FROM trades WHERE user_id='$user_id'"));
$worst = mysqli_fetch_assoc(mysqli_query($conn,"SELECT MIN(profit) v FROM trades WHERE user_id='$user_id'"));
$avg = mysqli_fetch_assoc(mysqli_query($conn,"SELECT AVG(profit) v FROM trades WHERE user_id='$user_id'"));

/* CHART */
$chart_q = mysqli_query($conn,"
SELECT DATE(created_at) d, SUM(profit) total 
FROM trades WHERE user_id='$user_id'
GROUP BY d ORDER BY d
");

$dates=[]; $profits=[];
while($c=mysqli_fetch_assoc($chart_q)){
    $dates[]=$c['d'];
    $profits[]=$c['total'];
}

/* reload */
$result = mysqli_query($conn,"SELECT * FROM trades WHERE $where");
?>

<!DOCTYPE html>
<html>
<head>
<title>Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://unpkg.com/lucide@latest"></script>

<style>
:root {
    --primary:#0f766e;
    --hover:#115e59;

    --bg:#f3f7f6;
    --surface:#ffffff;
    --surface-soft:#e6efed;
    --text:#0f172a;
    --muted:#475569;
    --stat-label:#64748b;
    --stat-value:#0f172a;
    --border:#d1ddd9;
    --sidebar:#0b2f2b;
    --sidebar-text:#cfe4e1;
}

body.dark {
    --primary:#2dd4bf;
    --hover:#14b8a6;

    --bg:#0b1220;
    --surface:#1e293b;
    --surface-soft:#0f172a;
    --text:#f1f5f9;
    --muted:#94a3b8;
    --stat-label:#a8b5c8;
    --stat-value:#f8fafc;
    --border:#334155;
    --sidebar:#020617;
    --sidebar-text:#cbd5e1;
}

body {
    background:var(--bg);
    color:var(--text);
    margin:0;
    font-family:Segoe UI, Tahoma, Geneva, Verdana, sans-serif;
}

/* SIDEBAR */
.sidebar {
    width:230px;
    height:100vh;
    background:linear-gradient(180deg,#0b2f2b,#0a2422);
    position:fixed;
}
.sidebar a {
    display:block;
    padding:12px;
    color:var(--sidebar-text);
    text-decoration:none;
    border-radius:8px;
}
.sidebar a:hover, .sidebar a.active {
    background:linear-gradient(135deg,#0f766e,#14b8a6);
    color:white;
}

/* MAIN */
.main {
    margin-left:230px;
    padding:20px;
}

/* CARD */
.card {
    background:var(--surface);
    border-radius:12px;
    padding:15px;
    border:1px solid var(--border);
    box-shadow:0 6px 20px rgba(15,23,42,0.06);
}

.stat-label {
    color:var(--stat-label) !important;
    font-weight:600;
}

.stat-value {
    color:var(--stat-value) !important;
    font-weight:700;
}

/* BUTTON */
.btn-primary {
    background:var(--primary);
    border:none;
}
.btn-primary:hover {
    background:var(--hover);
}

.btn-mode {
    background:var(--surface);
    border:1px solid var(--border);
    color:var(--text);
    width:38px;
    height:38px;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:0;
}
.btn-mode:hover {
    background:var(--surface-soft);
    color:var(--text);
}

/* INPUT */
.form-control {
    background:var(--surface);
    border:1px solid var(--border);
    color:var(--text);
}
.form-control::placeholder {
    color:var(--muted);
    opacity:1;
}
.form-control:focus {
    border-color:#14b8a6;
    box-shadow:0 0 0 .2rem rgba(20,184,166,0.15);
}

/* TABLE */
.table {
    color:var(--text);
}
.table thead.table-dark {
    --bs-table-bg:#0b2f2b;
    --bs-table-color:#ffffff;
}
.table td,
.table th {
    border-color:var(--border);
}

.top-bar {
    align-items:center;
    gap:10px;
}

.user-email {
    color:var(--muted);
    font-weight:600;
}

/* MOBILE */
@media(max-width:768px){
.sidebar { left:-230px; }
.sidebar.active { left:0; }
.main { margin-left:0; }
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar p-3">
<h4 class="text-white">TradePro</h4>

<a class="active"><i data-lucide="layout-dashboard"></i> Dashboard</a>
<a href="add_trade.php"><i data-lucide="plus-circle"></i> Add Trade</a>
<a href="export_pdf.php" target="_blank"><i data-lucide="file-text"></i> Export</a>
<a href="logout.php"><i data-lucide="log-out"></i> Logout</a>
</div>

<!-- MAIN -->
<div class="main">

<div class="d-flex justify-content-between mb-3 top-bar">
<button onclick="toggleSidebar()" class="btn btn-light d-md-none">☰</button>
<h3>Dashboard</h3>
<div class="d-flex align-items-center gap-2">
<button type="button" id="modeToggle" class="btn btn-sm btn-mode" aria-label="Toggle theme" title="Toggle theme">
<i id="modeIcon" data-lucide="moon"></i>
</button>
<span class="user-email"><?= $_SESSION['user'] ?></span>
</div>
</div>

<!-- FILTER -->
<form method="GET" class="row mb-3">
<div class="col-md-3">
<select name="market" class="form-control">
<option value="">Market</option>
<option value="forex">Forex</option>
<option value="crypto">Crypto</option>
<option value="indices">Indices</option>
</select>
</div>

<div class="col-md-3">
<select name="type" class="form-control">
<option value="">Type</option>
<option value="buy">Buy</option>
<option value="sell">Sell</option>
</select>
</div>

<div class="col-md-3">
<input name="search" class="form-control" placeholder="Pair...">
</div>

<div class="col-md-3">
<button class="btn btn-primary w-100">Filter</button>
</div>
</form>

<!-- CARDS -->
<div class="row g-3">
<?php
function card($t,$v){
echo "<div class='col-md-3'>
<div class='card text-center'>
<h6 class='stat-label'>$t</h6>
<h3 class='stat-value'>$v</h3>
</div></div>";
}
card("Profit","$".number_format($total_profit,2));
card("Trades",$total_trades);
card("Win Rate",round($win_rate,2)."%");
card("Pips",number_format($total_pips,2));
card("Best","$".number_format($best['v'],2));
card("Worst","$".number_format($worst['v'],2));
card("Avg","$".number_format($avg['v'],2));
?>
</div>

<!-- TABLE -->
<table class="table table-bordered mt-4">
<thead class="table-dark">
<tr>
<th>Pair</th><th>Type</th><th>Entry</th><th>SL</th><th>Exit</th>
<th>Lot</th><th>Pips</th><th>Profit</th><th>Action</th>
</tr>
</thead>

<tbody>
<?php while($row=mysqli_fetch_assoc($result)){ ?>
<tr>
<td><?= $row['pair_name'] ?></td>
<td><?= $row['type'] ?></td>
<td><?= $row['entry_price'] ?></td>
<td><?= $row['stop_loss'] ?></td>
<td><?= $row['exit_price'] ?></td>
<td><?= $row['lot_size'] ?></td>
<td><?= number_format($row['pips'],2) ?></td>
<td style="color:<?= ($row['profit']>=0)?'#22c55e':'#ef4444' ?>">
$<?= number_format($row['profit'],2) ?>
</td>
<td>
<a href="delete_trade.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm">Delete</a>
</td>
</tr>
<?php } ?>
</tbody>
</table>

</div>

<script>

function toggleSidebar(){
document.querySelector(".sidebar").classList.toggle("active");
}

const modeKey = 'dashboard-theme';
const modeToggle = document.getElementById('modeToggle');
const modeIcon = document.getElementById('modeIcon');

function setTheme(mode) {
if (mode === 'dark') {
document.body.classList.add('dark');
modeIcon.setAttribute('data-lucide', 'sun');
modeToggle.setAttribute('title', 'Switch to light mode');
modeToggle.setAttribute('aria-label', 'Switch to light mode');
} else {
document.body.classList.remove('dark');
modeIcon.setAttribute('data-lucide', 'moon');
modeToggle.setAttribute('title', 'Switch to dark mode');
modeToggle.setAttribute('aria-label', 'Switch to dark mode');
}
lucide.createIcons();
localStorage.setItem(modeKey, mode);
}

modeToggle.addEventListener('click', function () {
const isDark = document.body.classList.contains('dark');
setTheme(isDark ? 'light' : 'dark');
});

setTheme(localStorage.getItem(modeKey) || 'light');
</script>

</body>
</html>