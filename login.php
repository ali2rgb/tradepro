<?php
session_start();
include "config.php";

ini_set('display_errors', 1);
error_reporting(E_ALL);

if(isset($_POST['login'])){

    $email = $_POST['email'];
    $password = $_POST['password'];

    $query = mysqli_query($conn, "SELECT * FROM users WHERE email='$email' AND password='$password'");

    if(mysqli_num_rows($query) > 0){

        $_SESSION['user'] = $email;

        header("Location: dashboard.php");
        exit();

    } else {
        $error = "Invalid login";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Login</title>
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
}

body {
    margin:0;
    min-height:100vh;
    font-family:Segoe UI, Tahoma, Geneva, Verdana, sans-serif;
    background:radial-gradient(circle at top right, rgba(20,184,166,0.18), transparent 45%), var(--bg);
    color:var(--text);
    display:flex;
    align-items:center;
    justify-content:center;
    padding:20px;
}

.auth-card {
    width:100%;
    max-width:420px;
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:16px;
    padding:24px;
    box-shadow:0 10px 35px rgba(15,23,42,0.12);
}

.brand {
    font-size:1.8rem;
    font-weight:700;
    margin-bottom:4px;
}

.auth-subtitle {
    color:var(--muted);
    margin-bottom:18px;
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

.text-link {
    color:var(--primary);
    text-decoration:none;
    font-weight:600;
}

.text-link:hover {
    text-decoration:underline;
}

.top-actions {
    display:flex;
    justify-content:flex-end;
    margin-bottom:8px;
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
</style>
</head>
<body>

<div class="auth-card">
<div class="top-actions">
<button type="button" id="modeToggle" class="btn btn-sm btn-mode" aria-label="Toggle theme" title="Toggle theme">
<i id="modeIcon" data-lucide="moon"></i>
</button>
</div>

<div class="brand">TradePro</div>
<div class="auth-subtitle">Welcome back. Login to continue.</div>

<?php if(!empty($error)){ ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php } ?>

<form method="POST">
<input class="form-control mb-3" type="email" name="email" placeholder="Email" required>
<input class="form-control mb-3" type="password" name="password" placeholder="Password" required>
<button class="btn btn-primary w-100" name="login">Login</button>
</form>

<div class="mt-3 text-center">
<span style="color:var(--muted)">No account?</span>
<a href="register.php" class="text-link">Create one</a>
</div>
</div>

<script>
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