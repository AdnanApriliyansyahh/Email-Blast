<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../core/Auth.php';

if (Auth::check()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        if (Auth::login($username, $password)) {
            header('Location: index.php');
            exit;
        } else {
            $error = 'Kredensial login tidak cocok.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - <?= htmlspecialchars(getSetting('app_title', 'Multi-SMTP Blaster')) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <script>
    (function(){var t=localStorage.getItem('theme');if(t==='light')document.documentElement.setAttribute('data-theme','light');})();
  </script>
</head>
<body class="page-standalone">

<div class="position-fixed top-0 end-0 p-3">
  <button class="theme-toggle" id="loginThemeToggle" title="Ganti Tema" aria-label="Ganti Tema">
    <i class="bi bi-moon-stars-fill" id="loginThemeIcon"></i>
  </button>
</div>

<div class="standalone-card">
  <div class="p-4 p-md-5">
    <div class="text-center mb-4">
      <div class="brand-logo mx-auto mb-3" style="width: 54px; height: 54px; font-size: 1.3rem;">
        <i class="fa-solid fa-paper-plane"></i>
      </div>
      <span class="badge badge-primary-custom font-monospace mb-2">COMMAND PORTAL</span>
      <h5 class="fw-bold mb-1" style="color: var(--text-heading); letter-spacing: -0.02em;"><?= htmlspecialchars(getSetting('app_title', 'Multi-SMTP Blaster')) ?></h5>
      <p class="small mb-0" style="color: var(--text-muted);">Autentikasi untuk mengakses pusat kendali pengiriman</p>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger py-2 small d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-octagon-fill"></i>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <div class="mb-3">
        <label class="form-label small fw-semibold">Username</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-person"></i></span>
          <input type="text" name="username" class="form-control" placeholder="admin" required autofocus autocomplete="username">
        </div>
      </div>
      <div class="mb-4">
        <label class="form-label small fw-semibold">Password</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-lock"></i></span>
          <input type="password" name="password" id="login_password" class="form-control" placeholder="••••••••" required autocomplete="current-password">
          <button class="btn btn-outline-secondary" type="button" id="toggleLoginPwd" tabindex="-1" aria-label="Tampilkan Password">
            <i class="bi bi-eye"></i>
          </button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">
        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Sistem
      </button>
    </form>

    <div class="text-center mt-4 pt-3 border-top">
      <small class="font-monospace" style="color: var(--text-muted); font-size: 0.7rem;">
        <i class="bi bi-shield-check me-1" style="color: var(--primary);"></i>Multi-SMTP Rotation &amp; Auto-Failover Engine
      </small>
    </div>
  </div>
</div>

<script>
(function() {
  var btn = document.getElementById('loginThemeToggle');
  var icon = document.getElementById('loginThemeIcon');
  function syncIcon() {
    var isLight = document.documentElement.getAttribute('data-theme') === 'light';
    if (icon) icon.className = isLight ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
  }
  syncIcon();
  if (btn) {
    btn.addEventListener('click', function() {
      var isLight = document.documentElement.getAttribute('data-theme') === 'light';
      if (isLight) {
        document.documentElement.removeAttribute('data-theme');
        localStorage.setItem('theme', 'dark');
      } else {
        document.documentElement.setAttribute('data-theme', 'light');
        localStorage.setItem('theme', 'light');
      }
      syncIcon();
    });
  }

  var pwdBtn = document.getElementById('toggleLoginPwd');
  var pwdInput = document.getElementById('login_password');
  if (pwdBtn && pwdInput) {
    pwdBtn.addEventListener('click', function() {
      var ic = this.querySelector('i');
      if (pwdInput.type === 'password') {
        pwdInput.type = 'text';
        if (ic) ic.className = 'bi bi-eye-slash';
      } else {
        pwdInput.type = 'password';
        if (ic) ic.className = 'bi bi-eye';
      }
    });
  }
})();
</script>
</body>
</html>
