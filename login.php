<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';


// Handle language switch on login page
if (isset($_GET['setlang'])) {
    $allowed = ['sw', 'en'];
    if (in_array($_GET['setlang'], $allowed)) {
        $_SESSION['lang'] = $_GET['setlang'];
    }
    header('Location: login.php'); exit;
}
if (isLoggedIn()) { header('Location: dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $error = 'Tafadhali jaza Username na Password.';
    } elseif (attemptLogin($username, $password)) {
        header('Location: dashboard.php'); exit;
    } else {
        $error = 'Username au Password sio sahihi. Jaribu tena.';
    }
}

$_farmName = FARM_NAME;
try {
    $__s = getDB()->query("SELECT setting_value FROM farm_settings WHERE setting_key='farm_name' LIMIT 1");
    if ($__s) { $__v = $__s->fetchColumn(); if ($__v) $_farmName = $__v; }
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — <?= h($_farmName) ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="login-wrap">
  <div class="login-card">
    <div class="login-logo">MM</div>
    <h1><?= h($_farmName) ?></h1>
    <p class="sub">Farm Management System — Ingia kwenye akaunti yako</p>

    <?php if ($error): ?>
      <div class="error-box d-flex align-items-center gap-2">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <?= h($error) ?>
      </div>
    <?php endif; ?>

    <form method="post" action="login.php" autocomplete="off">
      <div class="field">
        <label for="username">Jina la Mtumiaji (Username)</label>
        <input type="text" id="username" name="username" required autofocus
               value="<?= h($_POST['username'] ?? '') ?>" placeholder="admin">
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required placeholder="••••••••">
      </div>
      <button type="submit" class="btn-login">Ingia (Login)</button>
    </form>

    <div class="demo-creds">
      <strong>Akaunti za mfano:</strong><br>
      Admin &nbsp;→&nbsp; admin / Admin@2026<br>
      Manager → manager / Manager@2026<br>
      Cashier &nbsp;→&nbsp; cashier / Cashier@2026
    </div>
  </div>

    <div class="text-center mt-3">
      <a href="?setlang=sw" class="text-muted text-decoration-none me-2" style="font-size:12.5px;">🇹🇿 Kiswahili</a>
      <span class="text-muted">|</span>
      <a href="?setlang=en" class="text-muted text-decoration-none ms-2" style="font-size:12.5px;">🇬🇧 English</a>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
</body>
</html>
