<?php
declare(strict_types=1);

$pageTitle = 'Server SMTP Multi-Account';
$activeNav = 'smtp';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../core/SmtpManager.php';

$message = '';
$error = '';

if (isset($_GET['action']) && $_GET['action'] === 'delete' && !empty($_GET['id'])) {
    if (SmtpManager::delete((int)$_GET['id'])) {
        $message = 'Server SMTP berhasil dihapus.';
    } else {
        $error = 'Gagal menghapus server SMTP.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    $data = [
        'title' => trim($_POST['title'] ?? ''),
        'host' => trim($_POST['host'] ?? ''),
        'port' => (int)($_POST['port'] ?? 587),
        'encryption' => $_POST['encryption'] ?? 'tls',
        'username' => trim($_POST['username'] ?? ''),
        'password' => trim($_POST['password'] ?? ''),
        'from_name' => trim($_POST['from_name'] ?? ''),
        'from_email' => trim($_POST['from_email'] ?? ''),
        'reply_to' => trim($_POST['reply_to'] ?? ''),
        'daily_limit' => (int)($_POST['daily_limit'] ?? 500),
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];

    if (empty($data['title']) || empty($data['host']) || empty($data['username']) || empty($data['from_email'])) {
        $error = 'Harap isi semua kolom wajib (Label, Host, Username, From Email).';
    } elseif ($id === null && empty($data['password'])) {
        $error = 'Password SMTP wajib diisi saat menambah server baru.';
    } else {
        try {
            SmtpManager::save($data, $id);
            $message = 'Konfigurasi SMTP berhasil disimpan.';
        } catch (Throwable $e) {
            $error = 'Gagal menyimpan data: ' . $e->getMessage();
        }
    }
}

SmtpManager::resetDailyCountersIfNeeded();
$servers = SmtpManager::getAll();
$smtpStats = SmtpManager::getStatsSummary();

$totalServers = (int)$smtpStats['total_servers'];
$activeServers = (int)$smtpStats['active_servers'];
$totalDailyLimit = (int)$smtpStats['total_daily_limit'];
$totalSentToday = (int)$smtpStats['total_sent_today'];
$totalErrors = 0;
foreach ($servers as $s) {
    $totalErrors += (int)$s['fail_count'];
}
?>

<div class="page-header-bar">
  <div>
    <h5 class="page-title-heading">Klaster Server SMTP Multi-Akun</h5>
    <p class="small mb-0" style="color: var(--text-muted);">Kelola kumpulan node SMTP dengan pembagian beban round-robin dan auto-failover.</p>
  </div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#smtpModal" onclick="resetSmtpForm()">
    <i class="bi bi-plus-lg me-1"></i> Tambah Server
  </button>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card accent-blue h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Node Aktif / Total</span>
          <div class="stat-value-sm"><?= $activeServers ?> <span class="fs-6 fw-normal" style="color: var(--text-muted);">/ <?= $totalServers ?></span></div>
        </div>
        <div class="stat-icon stat-icon-blue"><i class="bi bi-hdd-network-fill"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card accent-emerald h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Kapasitas Harian</span>
          <div class="stat-value-sm text-success"><?= number_format($totalDailyLimit) ?></div>
        </div>
        <div class="stat-icon stat-icon-emerald"><i class="bi bi-lightning-charge-fill"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card accent-sky h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Terpakai Hari Ini</span>
          <div class="stat-value-sm text-info"><?= number_format($totalSentToday) ?></div>
        </div>
        <div class="stat-icon stat-icon-sky"><i class="bi bi-send-check-fill"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card <?= $totalErrors > 0 ? 'accent-rose' : 'accent-emerald' ?> h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Akumulasi Error</span>
          <div class="stat-value-sm <?= $totalErrors > 0 ? 'text-danger' : 'text-success' ?>"><?= number_format($totalErrors) ?></div>
        </div>
        <div class="stat-icon <?= $totalErrors > 0 ? 'stat-icon-rose' : 'stat-icon-emerald' ?>">
          <i class="bi <?= $totalErrors > 0 ? 'bi-exclamation-triangle-fill' : 'bi-shield-check' ?>"></i>
        </div>
      </div>
    </div>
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

<div class="card card-pro">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Label Server &amp; Akun</th>
          <th>Endpoint Host &amp; Port</th>
          <th>Identitas Pengirim</th>
          <th>Utilisasi Kuota Hari Ini</th>
          <th>Status &amp; Kesehatan</th>
          <th class="text-end">Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($servers)): ?>
          <tr>
            <td colspan="6" class="text-center py-5" style="color: var(--text-muted);">
              <i class="bi bi-hdd-network fs-1 d-block mb-2"></i>
              <div class="fw-bold mb-1" style="color: var(--text-heading);">Belum Ada Konfigurasi Server SMTP</div>
              <p class="small mb-3">Tambahkan akun SMTP (cPanel, Amazon SES, Mailgun, Gmail, dll.) untuk mulai mengirim kampanye.</p>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($servers as $srv):
            $usagePercent = $srv['daily_limit'] > 0 ? min(100, round(($srv['sent_today'] / $srv['daily_limit']) * 100)) : 0;
          ?>
            <tr>
              <td>
                <div class="fw-bold" style="color: var(--text-heading);"><?= htmlspecialchars($srv['title']) ?></div>
                <small class="font-monospace" style="color: var(--text-muted); font-size: 0.72rem;">
                  <i class="bi bi-key me-1"></i><?= htmlspecialchars($srv['username']) ?>
                </small>
              </td>
              <td>
                <div class="fw-semibold"><code><?= htmlspecialchars($srv['host']) ?>:<?= $srv['port'] ?></code></div>
                <span class="badge badge-primary-custom font-monospace mt-1" style="font-size: 0.62rem;">
                  <i class="bi bi-lock-fill"></i><?= strtoupper(htmlspecialchars($srv['encryption'])) ?>
                </span>
              </td>
              <td>
                <div class="fw-semibold" style="color: var(--text-heading);"><?= htmlspecialchars($srv['from_name']) ?></div>
                <small class="font-monospace" style="color: var(--text-muted); font-size: 0.72rem;"><?= htmlspecialchars($srv['from_email']) ?></small>
              </td>
              <td style="min-width: 160px;">
                <div class="d-flex justify-content-between small font-monospace fw-semibold mb-1" style="font-size: 0.73rem;">
                  <span><?= number_format((int)$srv['sent_today']) ?> / <?= number_format((int)$srv['daily_limit']) ?></span>
                  <span><?= $usagePercent ?>%</span>
                </div>
                <div class="progress" style="height: 6px;">
                  <div class="progress-bar <?= $usagePercent >= 90 ? 'bg-danger' : ($usagePercent >= 75 ? 'bg-warning' : '') ?>"
                       style="width: <?= $usagePercent ?>%; <?= $usagePercent < 75 ? 'background-color: var(--primary);' : '' ?>"></div>
                </div>
              </td>
              <td>
                <?php if ($srv['is_active']): ?>
                  <span class="badge badge-active">Aktif</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Nonaktif</span>
                <?php endif; ?>
                <?php if ($srv['fail_count'] > 0): ?>
                  <div class="small text-danger fw-semibold font-monospace mt-1" style="font-size: 0.7rem;" title="<?= htmlspecialchars($srv['last_error_message'] ?? '') ?>">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i><?= $srv['fail_count'] ?> error
                  </div>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <button type="button" class="btn btn-outline-info btn-test-smtp" data-id="<?= $srv['id'] ?>" title="Uji Koneksi SMTP">
                    <i class="bi bi-plug-fill"></i> Test
                  </button>
                  <button type="button" class="btn btn-outline-secondary" onclick='editSmtp(<?= json_encode($srv, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)' title="Edit Konfigurasi">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <a href="smtp.php?action=delete&id=<?= $srv['id'] ?>" class="btn btn-outline-danger btn-confirm-delete" data-item="Server SMTP <?= htmlspecialchars($srv['title']) ?>" title="Hapus Server">
                    <i class="bi bi-trash"></i>
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="smtpModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="smtp.php">
        <input type="hidden" name="id" id="smtp_id" value="">
        <div class="modal-header">
          <div>
            <h5 class="modal-title fw-bold mb-0" id="modalTitle">Tambah Server SMTP</h5>
            <small style="color: var(--text-muted);">Konfigurasi kredensial relay dan batas kuota pengiriman harian.</small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body row g-3 p-4">
          <div class="col-md-7">
            <label class="form-label small fw-semibold">Label Pengenal Server <span class="text-danger">*</span></label>
            <input type="text" name="title" id="smtp_title" class="form-control" placeholder="Contoh: Amazon SES Primary Node" required>
          </div>
          <div class="col-md-5">
            <label class="form-label small fw-semibold">Batas Kuota Harian (Email/Hari) <span class="text-danger">*</span></label>
            <input type="number" name="daily_limit" id="smtp_daily_limit" class="form-control font-monospace" value="500" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">SMTP Host <span class="text-danger">*</span></label>
            <input type="text" name="host" id="smtp_host" class="form-control font-monospace" placeholder="smtp.mailprovider.com" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Port <span class="text-danger">*</span></label>
            <input type="number" name="port" id="smtp_port" class="form-control font-monospace" value="587" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-semibold">Enkripsi <span class="text-danger">*</span></label>
            <select name="encryption" id="smtp_encryption" class="form-select">
              <option value="tls">TLS (587)</option>
              <option value="ssl">SSL (465)</option>
              <option value="none">None (25)</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Username SMTP <span class="text-danger">*</span></label>
            <input type="text" name="username" id="smtp_username" class="form-control font-monospace" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Password SMTP <span id="pwdReqStar" class="text-danger">*</span></label>
            <div class="input-group">
              <input type="password" name="password" id="smtp_password" class="form-control" placeholder="••••••••">
              <button class="btn btn-outline-secondary" type="button" data-toggle-password="smtp_password" tabindex="-1">
                <i class="bi bi-eye"></i>
              </button>
            </div>
            <small id="pwdHint" style="display: none; color: var(--text-muted); font-size: 0.72rem;">Kosongkan bila tidak ingin mengubah password tersimpan.</small>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Nama Pengirim (From Name) <span class="text-danger">*</span></label>
            <input type="text" name="from_name" id="smtp_from_name" class="form-control" placeholder="Contoh: Tim Official Brand" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Email Pengirim (From Email) <span class="text-danger">*</span></label>
            <input type="email" name="from_email" id="smtp_from_email" class="form-control font-monospace" placeholder="noreply@domain.com" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Reply-To Email</label>
            <input type="email" name="reply_to" id="smtp_reply_to" class="form-control font-monospace" placeholder="support@domain.com">
          </div>
          <div class="col-md-6 d-flex align-items-center pt-3">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" name="is_active" id="smtp_is_active" value="1" checked>
              <label class="form-check-label fw-bold" for="smtp_is_active">Sertakan dalam Rotasi Aktif</label>
            </div>
          </div>
        </div>
        <div class="modal-footer p-3">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check2-circle me-1"></i>Simpan Konfigurasi</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function resetSmtpForm() {
  document.getElementById('modalTitle').innerText = 'Tambah Server SMTP';
  document.getElementById('smtp_id').value = '';
  document.getElementById('smtp_title').value = '';
  document.getElementById('smtp_host').value = '';
  document.getElementById('smtp_port').value = '587';
  document.getElementById('smtp_encryption').value = 'tls';
  document.getElementById('smtp_username').value = '';
  document.getElementById('smtp_password').value = '';
  document.getElementById('smtp_password').required = true;
  document.getElementById('pwdReqStar').style.display = 'inline';
  document.getElementById('pwdHint').style.display = 'none';
  document.getElementById('smtp_from_name').value = '';
  document.getElementById('smtp_from_email').value = '';
  document.getElementById('smtp_reply_to').value = '';
  document.getElementById('smtp_daily_limit').value = '500';
  document.getElementById('smtp_is_active').checked = true;
}

function editSmtp(data) {
  document.getElementById('modalTitle').innerText = 'Edit Server SMTP';
  document.getElementById('smtp_id').value = data.id;
  document.getElementById('smtp_title').value = data.title;
  document.getElementById('smtp_host').value = data.host;
  document.getElementById('smtp_port').value = data.port;
  document.getElementById('smtp_encryption').value = data.encryption;
  document.getElementById('smtp_username').value = data.username;
  document.getElementById('smtp_password').value = '';
  document.getElementById('smtp_password').required = false;
  document.getElementById('pwdReqStar').style.display = 'none';
  document.getElementById('pwdHint').style.display = 'block';
  document.getElementById('smtp_from_name').value = data.from_name;
  document.getElementById('smtp_from_email').value = data.from_email;
  document.getElementById('smtp_reply_to').value = data.reply_to || '';
  document.getElementById('smtp_daily_limit').value = data.daily_limit;
  document.getElementById('smtp_is_active').checked = parseInt(data.is_active) === 1;

  var modal = new bootstrap.Modal(document.getElementById('smtpModal'));
  modal.show();
}

document.querySelectorAll('.btn-test-smtp').forEach(btn => {
  btn.addEventListener('click', function() {
    var id = this.dataset.id;
    var originalText = this.innerHTML;
    this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Menguji...';
    this.disabled = true;
    var self = this;
    var swalOpts = {
      background: getComputedStyle(document.documentElement).getPropertyValue('--surface').trim() || '#0b1120',
      color: getComputedStyle(document.documentElement).getPropertyValue('--text-primary').trim() || '#f1f5f9'
    };

    fetch('ajax/test_smtp.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'smtp_id=' + encodeURIComponent(id)
    })
    .then(r => r.json())
    .then(res => {
      self.innerHTML = originalText;
      self.disabled = false;
      if (res.success) {
        Swal.fire(Object.assign({ icon: 'success', title: 'Koneksi Berhasil!', text: res.message, confirmButtonColor: '#3b82f6' }, swalOpts));
      } else {
        Swal.fire(Object.assign({ icon: 'error', title: 'Koneksi Gagal', text: res.message, confirmButtonColor: '#ef4444' }, swalOpts));
      }
    })
    .catch(function() {
      self.innerHTML = originalText;
      self.disabled = false;
      Swal.fire(Object.assign({ icon: 'error', title: 'Error Jaringan', text: 'Gagal menghubungi server.', confirmButtonColor: '#ef4444' }, swalOpts));
    });
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
