<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../core/Auth.php';

Auth::requireAuth();
$currentUser = Auth::user();

if (!isset($pageTitle)) {
    $pageTitle = 'Dashboard';
}
if (!isset($activeNav)) {
    $activeNav = 'dashboard';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> - <?= htmlspecialchars(getSetting('app_title', 'Multi-SMTP Blaster')) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <script>
    (function(){var t=localStorage.getItem('theme');if(t==='light')document.documentElement.setAttribute('data-theme','light');})();
  </script>
</head>
<body>

<div class="app-wrapper">
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <aside class="app-sidebar" id="appSidebar">
    <div class="sidebar-brand">
      <div class="brand-logo">
        <i class="fa-solid fa-paper-plane"></i>
      </div>
      <div class="brand-text">
        <span class="brand-name"><?= htmlspecialchars(getSetting('app_title', 'SMTP Blaster')) ?></span>
        <span class="brand-version">v1.0 &middot; Pro</span>
      </div>
      <button class="btn btn-sm text-white d-lg-none p-1 border-0 ms-auto" id="sidebarCloseBtn" aria-label="Tutup Menu">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>

    <ul class="sidebar-nav">
      <li class="sidebar-section-title">Menu Utama</li>
      <li>
        <a href="index.php" class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
          <i class="bi bi-grid-1x2-fill"></i>
          <span class="nav-label">Dashboard</span>
        </a>
      </li>
      <li>
        <a href="campaigns.php" class="nav-link <?= $activeNav === 'campaigns' ? 'active' : '' ?>">
          <i class="bi bi-megaphone-fill"></i>
          <span class="nav-label">Kampanye</span>
        </a>
      </li>
      <li>
        <a href="queue.php" class="nav-link <?= $activeNav === 'queue' ? 'active' : '' ?>">
          <i class="bi bi-send-check-fill"></i>
          <span class="nav-label">Live Blast</span>
        </a>
      </li>

      <li class="sidebar-section-title">Data & Konfigurasi</li>
      <li>
        <a href="subscribers.php" class="nav-link <?= $activeNav === 'subscribers' ? 'active' : '' ?>">
          <i class="bi bi-people-fill"></i>
          <span class="nav-label">Subscribers</span>
        </a>
      </li>
      <li>
        <a href="smtp.php" class="nav-link <?= $activeNav === 'smtp' ? 'active' : '' ?>">
          <i class="bi bi-server"></i>
          <span class="nav-label">Server SMTP</span>
        </a>
      </li>
      <li>
        <a href="settings.php" class="nav-link <?= $activeNav === 'settings' ? 'active' : '' ?>">
          <i class="bi bi-gear-fill"></i>
          <span class="nav-label">Pengaturan</span>
        </a>
      </li>

      <li style="margin-top: auto; padding-top: 0.5rem; border-top: 1px solid var(--sidebar-border);">
        <a href="logout.php" class="nav-link" style="color: var(--danger);">
          <i class="bi bi-box-arrow-right"></i>
          <span class="nav-label">Logout</span>
        </a>
      </li>
    </ul>
  </aside>

  <div class="app-main">
    <header class="app-header">
      <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-light d-lg-none" id="sidebarToggle" aria-label="Buka Menu">
          <i class="bi bi-list fs-5"></i>
        </button>
        <h6 class="mb-0 fw-bold" style="color: var(--text-heading);"><?= htmlspecialchars($pageTitle) ?></h6>
      </div>

      <div class="d-flex align-items-center gap-2">
        <button class="theme-toggle" id="themeToggle" title="Ganti Tema">
          <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
        </button>
        <div class="d-none d-md-block text-end" style="line-height: 1.2;">
          <div class="fw-semibold" style="font-size: 0.8rem; color: var(--text-primary);"><?= htmlspecialchars($currentUser['username']) ?></div>
          <small style="font-size: 0.65rem; color: var(--text-muted);">Administrator</small>
        </div>
        <div class="user-avatar">
          <?= strtoupper(substr($currentUser['username'], 0, 1)) ?>
        </div>
      </div>
    </header>

    <?php if ($currentUser['is_default_password'] === 1): ?>
      <div class="security-banner">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-shield-exclamation flex-shrink-0"></i>
          <span><strong>Keamanan:</strong> Anda masih menggunakan kata sandi default. Segera ganti.</span>
        </div>
        <a href="settings.php" class="btn btn-sm btn-outline-danger fw-bold py-0 px-2">Ganti Password</a>
      </div>
    <?php endif; ?>

    <main class="app-body">
