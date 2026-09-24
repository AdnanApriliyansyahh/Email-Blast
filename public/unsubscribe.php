<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../core/SubscriberManager.php';

$token = trim($_GET['token'] ?? '');
$success = false;
$message = '';

if (!empty($token)) {
    if (SubscriberManager::unsubscribeByToken($token)) {
        $success = true;
        $message = 'Anda telah berhasil berhenti berlangganan dari milis kami. Anda tidak akan menerima email promosi lagi.';
    } else {
        $message = 'Tautan berhenti langganan tidak valid atau Anda telah berhenti berlangganan sebelumnya.';
    }
} else {
    $message = 'Token konfirmasi tidak ditemukan.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Berhenti Berlangganan - <?= htmlspecialchars(getSetting('app_title', 'Email Service')) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <script>
    (function(){var t=localStorage.getItem('theme');if(t==='light')document.documentElement.setAttribute('data-theme','light');})();
  </script>
</head>
<body class="page-standalone">

<div class="standalone-card text-center">
  <div class="p-4 p-md-5">
    <?php if ($success): ?>
      <div class="stat-icon stat-icon-emerald mx-auto mb-3" style="width: 56px; height: 56px;">
        <i class="bi bi-check2-circle fs-3"></i>
      </div>
      <h5 class="fw-bold mb-2" style="color: var(--text-heading);">Berhenti Berlangganan Berhasil</h5>
      <p style="color: var(--text-muted);" class="small mb-4"><?= htmlspecialchars($message) ?></p>
    <?php else: ?>
      <div class="stat-icon stat-icon-amber mx-auto mb-3" style="width: 56px; height: 56px;">
        <i class="bi bi-exclamation-triangle fs-3"></i>
      </div>
      <h5 class="fw-bold mb-2" style="color: var(--text-heading);">Permintaan Tidak Dapat Diproses</h5>
      <p style="color: var(--text-muted);" class="small mb-4"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>
    <div class="small pt-3" style="border-top: 1px solid var(--border-color); color: var(--text-muted);">
      <?= htmlspecialchars(getSetting('app_title', 'Multi-SMTP Email Blaster')) ?>
    </div>
  </div>
</div>

</body>
</html>
