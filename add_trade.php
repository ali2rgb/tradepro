<?php
session_start();
include "config.php";

ini_set('display_errors', 1);
error_reporting(E_ALL);

if(!isset($_SESSION['user'])){
    die("Please login first");
}

if(isset($_POST['submit'])){

    if(empty($_POST['market']) || empty($_POST['pair']) || empty($_POST['type'])){
        die("<div class='alert alert-danger'>All fields required</div>");
    }

    $email = $_SESSION['user'];

    $user_query = mysqli_query($conn, "SELECT id FROM users WHERE email='$email'");
    $user = mysqli_fetch_assoc($user_query);
    $user_id = $user['id'];

    $entry = $_POST['entry'];
    $exit = $_POST['exit'];
    $stop_loss = $_POST['stop_loss'];
    $lot = $_POST['lot'];
    $type = $_POST['type'];
    $market = $_POST['market'];
    $pair = $_POST['pair'];
    $notes = $_POST['notes'];

    // MOVE
    if($type == "buy"){
        $move = $exit - $entry;
    } else {
        $move = $entry - $exit;
    }

    // PROFIT
    if($pair == "XAU/USD" || $pair == "XAU/USD (Gold)"){
        $profit = $move * 100 * $lot;
    } 
    elseif($market == "forex"){
        $profit = $move * 100000 * $lot;
    } 
    elseif($market == "indices"){
        $profit = $move * $lot;
    } 
    else{
        $profit = $move * $lot;
    }

    // PIPS
    if($pair == "XAU/USD" || $pair == "XAU/USD (Gold)"){
        $pips = $move * 10;
    } 
    elseif($market == "forex"){
        $pips = $move * 10000;
    } 
    elseif($market == "crypto"){
        $pips = $move / 10;
    } 
    else{
        $pips = $move;
    }

    $query = "INSERT INTO trades 
    (user_id, entry_price, exit_price, stop_loss, lot_size, profit, notes, type, market, pair_name, pips)
    VALUES 
    ('$user_id','$entry','$exit','$stop_loss','$lot','$profit','$notes','$type','$market','$pair','$pips')";

    if(mysqli_query($conn, $query)){
        header("Location: dashboard.php");
        exit();
    } else {
        echo "<div class='alert alert-danger'>Error: ".mysqli_error($conn)."</div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Add Trade</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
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

.sidebar a:hover,
.sidebar a.active {
    background:linear-gradient(135deg,#0f766e,#14b8a6);
    color:white;
}

.main {
    margin-left:230px;
    padding:20px;
}

.card {
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:14px;
    box-shadow:0 6px 20px rgba(15,23,42,0.06);
}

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
    background:var(--surface);
    color:var(--text);
}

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

.top-bar {
    align-items:center;
    gap:10px;
}

@media(max-width:768px){
    .sidebar { left:-230px; }
    .sidebar.active { left:0; }
    .main { margin-left:0; }
}
</style>
</head>

<body>

<div class="sidebar p-3">
<h4 class="text-white">TradePro</h4>

<a href="dashboard.php"><i data-lucide="layout-dashboard"></i> Dashboard</a>
<a class="active"><i data-lucide="plus-circle"></i> Add Trade</a>
<a href="export_pdf.php" target="_blank"><i data-lucide="file-text"></i> Export</a>
<a href="logout.php"><i data-lucide="log-out"></i> Logout</a>
</div>

<div class="main">

<div class="d-flex justify-content-between mb-3 top-bar">
<button onclick="toggleSidebar()" class="btn btn-light d-md-none">☰</button>
<h2>Add Trade</h2>
<div class="d-flex align-items-center gap-2">
<button type="button" id="modeToggle" class="btn btn-sm btn-mode" aria-label="Toggle theme" title="Toggle theme">
<i id="modeIcon" data-lucide="moon"></i>
</button>
<a href="dashboard.php" class="btn btn-primary">Back</a>
</div>
</div>

<div class="card p-3 p-md-4">
<form method="POST">

<select class="form-control mb-2" id="market" name="market" required onchange="updatePairs()">
<option value="">Where to trade</option>
<option value="forex">Forex</option>
<option value="crypto">Crypto</option>
<option value="indices">Indices</option>
</select>

<select class="form-control mb-2" id="pair" name="pair" required>
<option value="">Select Pair</option>
</select>

<select class="form-control mb-2" name="type" required>
<option value="">Type</option>
<option value="buy">Buy</option>
<option value="sell">Sell</option>
</select>

<input class="form-control mb-2" type="number" step="0.0001" name="entry" placeholder="Entry Price" required>
<input class="form-control mb-2" type="number" step="0.0001" name="stop_loss" placeholder="Stop Loss" required>
<input class="form-control mb-2" type="number" step="0.0001" name="exit" placeholder="Exit Price" required>
<input class="form-control mb-2" type="number" step="0.01" name="lot" placeholder="Lot Size" required>

<textarea class="form-control mb-2" name="notes" placeholder="Notes"></textarea>

<button class="btn btn-primary" type="submit" name="submit">Add Trade</button>

</form>
</div>

</div>

<script>
lucide.createIcons();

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

function updatePairs() {
    var market = document.getElementById("market").value;
    var pairSelect = document.getElementById("pair");

    pairSelect.innerHTML = "<option value=''>Select Pair</option>";

    var pairs = [];

    if (market === "forex") {
        pairs = ["EUR/USD","USD/JPY","GBP/USD","AUD/USD","USD/CAD","XAU/USD"];
    } 
    else if (market === "crypto") {
        pairs = ["BTC/USDT","ETH/USDT","BNB/USDT","SOL/USDT"];
    } 
    else if (market === "indices") {
        pairs = ["XAU/USD (Gold)","US30","NAS100","SPX500"];
    }

    pairs.forEach(function(pair) {
        var option = document.createElement("option");
        option.value = pair;
        option.text = pair;
        pairSelect.appendChild(option);
    });
}
</script>

</body>
</html>