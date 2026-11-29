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
    $appTitle = trim($_POST['app_title'] ?? 'Multi-SMTP & WA Blaster');
    $batchSize = max(1, min(100, (int)($_POST['global_batch_size'] ?? 15)));
    $delaySec = max(0, min(60, (int)($_POST['batch_delay_seconds'] ?? 2)));
    $waBatchSize = max(1, min(30, (int)($_POST['wa_batch_size'] ?? 5)));
    $waMinDelay = max(1, min(120, (int)($_POST['wa_min_delay_seconds'] ?? 4)));
    $waMaxDelay = max($waMinDelay, min(180, (int)($_POST['wa_max_delay_seconds'] ?? 9)));

    updateSetting('app_title', $appTitle);
    updateSetting('global_batch_size', (string)$batchSize);
    updateSetting('batch_delay_seconds', (string)$delaySec);
    updateSetting('wa_batch_size', (string)$waBatchSize);
    updateSetting('wa_min_delay_seconds', (string)$waMinDelay);
    updateSetting('wa_max_delay_seconds', (string)$waMaxDelay);

    $message = 'Pengaturan sistem Email & WhatsApp berhasil disimpan.';
}

$curBatchSize = (int)getSetting('global_batch_size', '15');
$curDelaySec = (int)getSetting('batch_delay_seconds', '2');
$curWaBatchSize = (int)getSetting('wa_batch_size', '5');
$curWaMinDelay = (int)getSetting('wa_min_delay_seconds', '4');
$curWaMaxDelay = (int)getSetting('wa_max_delay_seconds', '9');
?>

<div class="page-header-bar">
  <div>
    <h5 class="page-title-heading">Pengaturan Akun &amp; Parameter Engine</h5>
    <p class="small mb-0" style="color: var(--text-muted);">Kelola kredensial keamanan administrator dan parameter throttling pengiriman email.</p>
  </div>
</div>

<?php if (!empty($message)): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="bi bi-exclamation-octagon-fill me-2"></i><?= htmlspecialchars($error) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card card-pro h-100">
      <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center">
        <div>
          <h6 class="mb-0 fw-bold" style="color: var(--text-heading);">
            <i class="bi bi-shield-lock-fill me-2" style="color: var(--primary);"></i>Keamanan Akun Administrator
          </h6>
          <small style="color: var(--text-muted);">Perbarui kata sandi akses panel</small>
        </div>
        <?php if ($user['is_default_password'] === 1): ?>
          <span class="badge badge-unsubscribed">Sandi Default</span>
        <?php else: ?>
          <span class="badge badge-active">Sandi Aman</span>
        <?php endif; ?>
      </div>
      <div class="card-body p-4">
        <form method="POST" action="settings.php">
          <input type="hidden" name="action" value="change_password">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Username Aktif</label>
            <input type="text" class="form-control font-monospace" value="<?= htmlspecialchars($user['username']) ?>" disabled style="opacity: 0.65;">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Kata Sandi Saat Ini <span class="text-danger">*</span></label>
            <div class="input-group">
              <input type="password" name="current_password" id="pwd_current" class="form-control" placeholder="••••••••" required>
              <button class="btn btn-outline-secondary" type="button" data-toggle-password="pwd_current" tabindex="-1">
                <i class="bi bi-eye"></i>
              </button>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Kata Sandi Baru <span class="text-danger">*</span></label>
            <div class="input-group">
              <input type="password" name="new_password" id="pwd_new" class="form-control" placeholder="Minimal 6 karakter" required>
              <button class="btn btn-outline-secondary" type="button" data-toggle-password="pwd_new" tabindex="-1">
                <i class="bi bi-eye"></i>
              </button>
            </div>
          </div>
          <div class="mb-4">
            <label class="form-label small fw-semibold">Konfirmasi Kata Sandi Baru <span class="text-danger">*</span></label>
            <div class="input-group">
              <input type="password" name="confirm_password" id="pwd_confirm" class="form-control" placeholder="Ulangi kata sandi baru" required>
              <button class="btn btn-outline-secondary" type="button" data-toggle-password="pwd_confirm" tabindex="-1">
                <i class="bi bi-eye"></i>
              </button>
            </div>
          </div>
          <button type="submit" class="btn btn-primary w-100 py-2">
            <i class="bi bi-key-fill me-1"></i> Perbarui Kata Sandi
          </button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card card-pro h-100">
      <div class="card-header py-3 px-4">
        <h6 class="mb-0 fw-bold" style="color: var(--text-heading);">
          <i class="bi bi-sliders2-vertical me-2" style="color: var(--primary);"></i>Parameter Performa &amp; Throttling Blast
        </h6>
        <small style="color: var(--text-muted);">Sesuaikan kecepatan kirim dengan batas resource cPanel</small>
      </div>
      <div class="card-body p-4">
        <form method="POST" action="settings.php">
          <input type="hidden" name="action" value="save_settings">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Nama Aplikasi (Identitas Panel)</label>
            <input type="text" name="app_title" class="form-control" value="<?= htmlspecialchars(getSetting('app_title', 'Multi-SMTP Blaster Pro')) ?>" required>
          </div>
          <div class="row g-3 mb-3">
            <div class="col-sm-6">
              <label class="form-label small fw-semibold"><i class="bi bi-envelope me-1" style="color: var(--primary);"></i>Batch Size Email</label>
              <input type="number" name="global_batch_size" id="inp_batch_size" class="form-control font-monospace" min="1" max="100" value="<?= $curBatchSize ?>" required oninput="calcThroughputEstimate()">
              <small style="color: var(--text-muted); font-size: 0.72rem;">Rekomendasi cPanel: 10–25 email/batch.</small>
            </div>
            <div class="col-sm-6">
              <label class="form-label small fw-semibold">Jeda Antar Batch Email (Detik)</label>
              <input type="number" name="batch_delay_seconds" id="inp_batch_delay" class="form-control font-monospace" min="0" max="60" value="<?= $curDelaySec ?>" required oninput="calcThroughputEstimate()">
              <small style="color: var(--text-muted); font-size: 0.72rem;">Menjaga reputasi IP &amp; limit SMTP.</small>
            </div>
          </div>

          <hr class="my-3" style="opacity: 0.15;">

          <div class="row g-3 mb-3">
            <div class="col-sm-4">
              <label class="form-label small fw-semibold"><i class="bi bi-whatsapp text-success me-1"></i>Batch Size WA</label>
              <input type="number" name="wa_batch_size" class="form-control font-monospace" min="1" max="30" value="<?= $curWaBatchSize ?>" required>
              <small style="color: var(--text-muted); font-size: 0.7rem;">Aman: 3–10 pesan.</small>
            </div>
            <div class="col-sm-4">
              <label class="form-label small fw-semibold">Jeda Min WA (Dtk)</label>
              <input type="number" name="wa_min_delay_seconds" class="form-control font-monospace" min="1" max="120" value="<?= $curWaMinDelay ?>" required>
              <small style="color: var(--text-muted); font-size: 0.7rem;">Jeda acak minimum.</small>
            </div>
            <div class="col-sm-4">
              <label class="form-label small fw-semibold">Jeda Maks WA (Dtk)</label>
              <input type="number" name="wa_max_delay_seconds" class="form-control font-monospace" min="1" max="180" value="<?= $curWaMaxDelay ?>" required>
              <small style="color: var(--text-muted); font-size: 0.7rem;">Jeda acak maksimum.</small>
            </div>
          </div>

          <div class="p-3 rounded-3 mb-4" style="background: var(--bg-elevated); border: 1px solid var(--border-color);">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="small fw-bold" style="color: var(--text-secondary);"><i class="bi bi-speedometer2 me-1" style="color: var(--primary);"></i>Estimasi Kecepatan Kirim:</span>
              <span class="badge badge-primary-custom font-monospace" id="estHourlyRate">~0 email/jam</span>
            </div>
            <small class="d-block" style="color: var(--text-muted); font-size: 0.72rem;">
              Perhitungan mengasumsikan rata-rata latensi jaringan SMTP ~0.35 detik per email ditambah jeda antar batch.
            </small>
          </div>

          <button type="submit" class="btn btn-primary w-100 py-2">
            <i class="bi bi-check2-circle me-1"></i> Simpan Parameter Sistem
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function calcThroughputEstimate() {
  var bInput = document.getElementById('inp_batch_size');
  var dInput = document.getElementById('inp_batch_delay');
  var badge = document.getElementById('estHourlyRate');
  if (!bInput || !dInput || !badge) return;

  var batch = Math.max(1, parseInt(bInput.value, 10) || 15);
  var delay = Math.max(0, parseInt(dInput.value, 10) || 0);
  // Estimate ~0.35s SMTP handshake/send overhead per email + batch delay
  var cycleSeconds = (batch * 0.35) + delay;
  var perHour = Math.round((3600 / Math.max(1, cycleSeconds)) * batch);
  badge.textContent = '~' + perHour.toLocaleString() + ' email/jam';
}
document.addEventListener('DOMContentLoaded', calcThroughputEstimate);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
