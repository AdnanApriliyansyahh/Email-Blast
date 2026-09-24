<?php
declare(strict_types=1);

$pageTitle = 'Pengaturan Akun & Sistem';
$activeNav = 'settings';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../config/app.php';

$message = '';
$error = '';
$user = Auth::user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $currentPwd = $_POST['current_password'] ?? '';
    $newPwd = $_POST['new_password'] ?? '';
    $confirmPwd = $_POST['confirm_password'] ?? '';

    if (empty($newPwd) || strlen($newPwd) < 6) {
        $error = 'Password baru minimal 6 karakter.';
    } elseif ($newPwd !== $confirmPwd) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = :id");
        $stmt->execute(['id' => $user['id']]);
        $row = $stmt->fetch();

        if ($row && password_verify($currentPwd, $row['password'])) {
            if (Auth::changePassword((int)$user['id'], $newPwd)) {
                $message = 'Kata sandi berhasil diperbarui.';
                $user = Auth::user();
            } else {
                $error = 'Gagal menyimpan kata sandi baru.';
            }
        } else {
            $error = 'Password saat ini salah.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_settings') {
    $appTitle = trim($_POST['app_title'] ?? 'Multi-SMTP Blaster');
    $batchSize = max(1, min(100, (int)($_POST['global_batch_size'] ?? 15)));
    $delaySec = max(0, min(60, (int)($_POST['batch_delay_seconds'] ?? 2)));

    updateSetting('app_title', $appTitle);
    updateSetting('global_batch_size', (string)$batchSize);
    updateSetting('batch_delay_seconds', (string)$delaySec);

    $message = 'Pengaturan sistem berhasil disimpan.';
}
?>

<div class="mb-4">
  <h5 class="fw-bold mb-1" style="color: var(--text-heading);">Pengaturan Sistem</h5>
  <p class="small mb-0" style="color: var(--text-muted);">Kelola kredensial admin dan parameter performa blast.</p>
</div>

<?php if (!empty($message)): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card card-pro h-100">
      <div class="card-header py-3 px-4">
        <h6 class="mb-0 fw-bold" style="color: var(--text-heading);"><i class="bi bi-shield-lock me-2" style="color: var(--primary);"></i>Keamanan Akun</h6>
      </div>
      <div class="card-body p-4">
        <form method="POST" action="settings.php">
          <input type="hidden" name="action" value="change_password">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Username</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled style="opacity: 0.6;">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Sandi Saat Ini <span class="text-danger">*</span></label>
            <input type="password" name="current_password" class="form-control" placeholder="••••••••" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Sandi Baru <span class="text-danger">*</span></label>
            <input type="password" name="new_password" class="form-control" placeholder="Min 6 karakter" required>
          </div>
          <div class="mb-4">
            <label class="form-label small fw-semibold">Ulangi Sandi Baru <span class="text-danger">*</span></label>
            <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
          </div>
          <button type="submit" class="btn btn-primary w-100 py-2">Perbarui Sandi</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card card-pro h-100">
      <div class="card-header py-3 px-4">
        <h6 class="mb-0 fw-bold" style="color: var(--text-heading);"><i class="bi bi-sliders me-2" style="color: var(--primary);"></i>Parameter Blast</h6>
      </div>
      <div class="card-body p-4">
        <form method="POST" action="settings.php">
          <input type="hidden" name="action" value="save_settings">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Nama Aplikasi (Brand)</label>
            <input type="text" name="app_title" class="form-control" value="<?= htmlspecialchars(getSetting('app_title', 'Multi-SMTP Blaster Pro')) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Batch Size (Email per putaran)</label>
            <input type="number" name="global_batch_size" class="form-control" min="1" max="100" value="<?= htmlspecialchars(getSetting('global_batch_size', '15')) ?>" required>
            <small style="color: var(--text-muted);">Rekomendasi cPanel: 10-25 email per request.</small>
          </div>
          <div class="mb-4">
            <label class="form-label small fw-semibold">Jeda Antar Batch (Detik)</label>
            <input type="number" name="batch_delay_seconds" class="form-control" min="0" max="60" value="<?= htmlspecialchars(getSetting('batch_delay_seconds', '2')) ?>" required>
            <small style="color: var(--text-muted);">Throttling delay untuk menjaga reputasi IP.</small>
          </div>
          <button type="submit" class="btn btn-primary w-100 py-2">Simpan Parameter</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
