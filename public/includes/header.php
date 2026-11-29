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

$navGroups = [
    'dashboard'    => 'Operasional',
    'campaigns'    => 'Operasional Email',
    'queue'        => 'Operasional Email',
    'wa_campaigns' => 'Operasional WhatsApp',
    'wa_queue'     => 'Operasional WhatsApp',
    'subscribers'  => 'Data & Konfigurasi',
    'smtp'         => 'Data & Konfigurasi',
    'wa_gateways'  => 'Data & Konfigurasi',
    'settings'     => 'Data & Konfigurasi',
];
$currentGroup = $navGroups[$activeNav] ?? 'Panel Kontrol';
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
    (function(){
      var t = localStorage.getItem('theme');
      if (t === 'light') document.documentElement.setAttribute('data-theme', 'light');
      var sb = localStorage.getItem('sidebar_collapsed');
      if (sb === '1') document.documentElement.setAttribute('data-sidebar', 'collapsed');
    })();
  </script>
</head>
<body>

<div class="app-wrapper">
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <aside class="app-sidebar" id="appSidebar" aria-label="Navigasi Utama">
    <div class="sidebar-brand">
      <div class="brand-logo" aria-hidden="true">
        <i class="fa-solid fa-paper-plane"></i>
      </div>
      <div class="brand-text">
        <span class="brand-name"><?= htmlspecialchars(getSetting('app_title', 'SMTP Blaster')) ?></span>
        <span class="brand-version">COMMAND &middot; v2.0</span>
      </div>
      <button class="btn btn-sm text-white d-lg-none p-1 border-0 ms-auto" id="sidebarCloseBtn" aria-label="Tutup Menu">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>

    <ul class="sidebar-nav">
      <li class="sidebar-section-title">Operasional Email</li>
      <li>
        <a href="index.php" class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>" title="Dashboard">
          <i class="bi bi-grid-1x2-fill" aria-hidden="true"></i>
          <span class="nav-label">Dashboard</span>
        </a>
      </li>
      <li>
        <a href="campaigns.php" class="nav-link <?= $activeNav === 'campaigns' ? 'active' : '' ?>" title="Kampanye Email">
          <i class="bi bi-envelope-paper-fill" aria-hidden="true"></i>
          <span class="nav-label">Kampanye Email</span>
        </a>
      </li>
      <li>
        <a href="queue.php" class="nav-link <?= $activeNav === 'queue' ? 'active' : '' ?>" title="Live Email Blast Console">
          <i class="bi bi-terminal-fill" aria-hidden="true"></i>
          <span class="nav-label">Live Email Blast</span>
        </a>
      </li>

      <li class="sidebar-section-title">Operasional WhatsApp</li>
      <li>
        <a href="wa_campaigns.php" class="nav-link <?= $activeNav === 'wa_campaigns' ? 'active' : '' ?>" title="Kampanye WhatsApp">
          <i class="bi bi-whatsapp" aria-hidden="true" style="color: #22c55e;"></i>
          <span class="nav-label">Kampanye WA</span>
        </a>
      </li>
      <li>
        <a href="wa_queue.php" class="nav-link <?= $activeNav === 'wa_queue' ? 'active' : '' ?>" title="Live WhatsApp Blast Console">
          <i class="bi bi-broadcast-pin" aria-hidden="true" style="color: #22c55e;"></i>
          <span class="nav-label">Live WA Blast</span>
        </a>
      </li>

      <li class="sidebar-section-title">Data &amp; Konfigurasi</li>
      <li>
        <a href="subscribers.php" class="nav-link <?= $activeNav === 'subscribers' ? 'active' : '' ?>" title="Kontak Subscribers (Email & WA)">
          <i class="bi bi-people-fill" aria-hidden="true"></i>
          <span class="nav-label">Subscribers</span>
        </a>
      </li>
      <li>
        <a href="smtp.php" class="nav-link <?= $activeNav === 'smtp' ? 'active' : '' ?>" title="Server SMTP Multi-Account">
          <i class="bi bi-hdd-network-fill" aria-hidden="true"></i>
          <span class="nav-label">Server SMTP</span>
        </a>
      </li>
      <li>
        <a href="wa_gateways.php" class="nav-link <?= $activeNav === 'wa_gateways' ? 'active' : '' ?>" title="Gateway WhatsApp Multi-Provider">
          <i class="bi bi-phone-vibrate-fill" aria-hidden="true"></i>
          <span class="nav-label">Gateway WA</span>
        </a>
      </li>
      <li>
        <a href="settings.php" class="nav-link <?= $activeNav === 'settings' ? 'active' : '' ?>" title="Pengaturan Sistem">
          <i class="bi bi-sliders2-vertical" aria-hidden="true"></i>
          <span class="nav-label">Pengaturan</span>
        </a>
      </li>

      <li style="margin-top: auto; padding-top: 0.5rem; border-top: 1px solid var(--sidebar-border);">
        <a href="logout.php" class="nav-link" style="color: #f87171;" title="Keluar dari Sesi">
          <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
          <span class="nav-label">Logout</span>
        </a>
      </li>
    </ul>

    <div class="sidebar-footer-box">
      <div class="d-flex align-items-center justify-content-between mb-1">
        <div class="d-flex align-items-center gap-2">
          <span class="pulse-indicator"></span>
          <span class="small fw-bold text-white" style="font-size: 0.72rem;">Engine Ready</span>
        </div>
        <span class="font-monospace" style="font-size: 0.65rem; color: #60a5fa;">WIB</span>
      </div>
      <div class="font-monospace" style="font-size: 0.68rem; color: #94a3b8;">
        Batch: <?= htmlspecialchars(getSetting('global_batch_size', '15')) ?> &middot; Jeda: <?= htmlspecialchars(getSetting('batch_delay_seconds', '2')) ?>s
      </div>
    </div>
  </aside>

  <div class="app-main">
    <header class="app-header">
      <div class="d-flex align-items-center gap-3">
        <button class="icon-action-btn d-lg-none" id="sidebarToggle" aria-label="Buka Menu">
          <i class="bi bi-list fs-5"></i>
        </button>
        <button class="icon-action-btn d-none d-lg-inline-flex" id="sidebarPinToggle" title="Sembunyikan / Tampilkan Sidebar" aria-label="Toggle Sidebar">
          <i class="bi bi-layout-sidebar-inset" id="sidebarPinIcon"></i>
        </button>
        <div>
          <span class="header-breadcrumb"><?= htmlspecialchars($currentGroup) ?></span>
          <h6 class="mb-0 fw-bold" style="color: var(--text-heading); font-size: 0.95rem;"><?= htmlspecialchars($pageTitle) ?></h6>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2">
        <a href="queue.php" class="btn btn-sm btn-outline-primary d-none d-md-inline-flex py-1 px-2" title="Buka Live Email Console">
          <i class="bi bi-envelope-fill"></i>
          <span>Email Blast</span>
        </a>
        <a href="wa_queue.php" class="btn btn-sm btn-outline-success d-none d-md-inline-flex py-1 px-2" title="Buka Live WhatsApp Console">
          <i class="bi bi-whatsapp"></i>
          <span>WA Blast</span>
        </a>
        <button class="theme-toggle" id="themeToggle" title="Ganti Tema Gelap / Terang" aria-label="Ganti Tema">
          <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
        </button>
        <div class="vr mx-1 d-none d-sm-block" style="opacity: 0.15;"></div>
        <div class="d-none d-md-block text-end" style="line-height: 1.2;">
          <div class="fw-bold" style="font-size: 0.8rem; color: var(--text-primary);"><?= htmlspecialchars($currentUser['username']) ?></div>
          <small class="font-monospace" style="font-size: 0.64rem; color: var(--text-muted);">ADMIN</small>
        </div>
        <div class="user-avatar" title="<?= htmlspecialchars($currentUser['username']) ?>">
          <?= strtoupper(substr($currentUser['username'], 0, 1)) ?>
        </div>
      </div>
    </header>

    <?php if ($currentUser['is_default_password'] === 1): ?>
      <div class="security-banner">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-shield-exclamation flex-shrink-0 fs-6"></i>
          <span><strong>Peringatan Keamanan:</strong> Akun Anda masih menggunakan kata sandi bawaan sistem. Segera perbarui untuk mengamankan akses panel.</span>
        </div>
        <a href="settings.php" class="btn btn-sm btn-danger fw-bold py-1 px-3">Ganti Password</a>
      </div>
    <?php endif; ?>

    <main class="app-body">
