<?php
declare(strict_types=1);

$pageTitle = 'Gateway WhatsApp Multi-Provider';
$activeNav = 'wa_gateways';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../core/WaGatewayManager.php';

$message = '';
$error = '';

if (isset($_GET['action']) && $_GET['action'] === 'delete' && !empty($_GET['id'])) {
    if (WaGatewayManager::delete((int)$_GET['id'])) {
        $message = 'Gateway WhatsApp berhasil dihapus.';
    } else {
        $error = 'Gagal menghapus gateway WhatsApp.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    $data = [
        'title' => trim($_POST['title'] ?? ''),
        'provider' => trim($_POST['provider'] ?? 'fonnte'),
        'api_url' => trim($_POST['api_url'] ?? ''),
        'api_token' => trim($_POST['api_token'] ?? ''),
        'sender_number' => trim($_POST['sender_number'] ?? ''),
        'extra_config' => trim($_POST['extra_config'] ?? ''),
        'daily_limit' => max(1, (int)($_POST['daily_limit'] ?? 300)),
        'is_active' => isset($_POST['is_active']) ? 1 : 0
    ];

    if (empty($data['title']) || empty($data['api_url'])) {
        $error = 'Harap isi Label Gateway dan Endpoint API URL.';
    } else {
        try {
            WaGatewayManager::save($data, $id);
            $message = 'Konfigurasi Gateway WhatsApp berhasil disimpan.';
        } catch (Throwable $e) {
            $error = 'Gagal menyimpan gateway: ' . $e->getMessage();
        }
    }
}

WaGatewayManager::resetDailyCountersIfNeeded();
$gateways = WaGatewayManager::getAll();
$waStats = WaGatewayManager::getStatsSummary();

$totalGateways = (int)$waStats['total_gateways'];
$activeGateways = (int)$waStats['active_gateways'];
$totalDailyLimit = (int)$waStats['total_daily_limit'];
$totalSentToday = (int)$waStats['total_sent_today'];
$totalErrors = 0;
foreach ($gateways as $gw) {
    $totalErrors += (int)$gw['fail_count'];
}

$providerLabels = [
    'fonnte' => 'Fonnte API',
    'wablas' => 'Wablas API',
    'waha'   => 'Self-Hosted WAHA',
    'gowa'   => 'Go-WA Multi-Device',
    'meta'   => 'Official Meta Cloud API',
    'custom' => 'Custom HTTP JSON API'
];
?>

<div class="page-header-bar">
  <div>
    <h5 class="page-title-heading">Klaster Gateway WhatsApp Multi-Provider</h5>
    <p class="small mb-0" style="color: var(--text-muted);">Rotasi nomor/device WhatsApp secara round-robin dengan pembatasan kuota harian anti-banned &amp; auto-failover.</p>
  </div>
  <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#waGatewayModal" onclick="resetWaGatewayForm()">
    <i class="bi bi-plus-lg me-1"></i> Tambah Gateway WA
  </button>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card accent-emerald h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Device Aktif / Total</span>
          <div class="stat-value-sm text-success"><?= $activeGateways ?> <span class="fs-6 fw-normal" style="color: var(--text-muted);">/ <?= $totalGateways ?></span></div>
        </div>
        <div class="stat-icon stat-icon-emerald"><i class="bi bi-whatsapp"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card accent-blue h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Kapasitas WA Harian</span>
          <div class="stat-value-sm"><?= number_format($totalDailyLimit) ?></div>
        </div>
        <div class="stat-icon stat-icon-blue"><i class="bi bi-lightning-charge-fill"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card accent-sky h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">WA Terkirim Hari Ini</span>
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
          <th>Label Device &amp; Nomor</th>
          <th>Provider &amp; Endpoint</th>
          <th>Utilisasi Kuota Hari Ini</th>
          <th>Status &amp; Kesehatan</th>
          <th class="text-end">Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($gateways)): ?>
          <tr>
            <td colspan="5" class="text-center py-5" style="color: var(--text-muted);">
              <i class="bi bi-whatsapp fs-1 d-block mb-2 text-success"></i>
              <div class="fw-bold mb-1" style="color: var(--text-heading);">Belum Ada Gateway WhatsApp</div>
              <p class="small mb-3">Tambahkan koneksi API Fonnte, WAHA, Go-WA, Wablas, Meta Cloud API, atau Custom HTTP Gateway.</p>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($gateways as $gw):
            $usagePercent = $gw['daily_limit'] > 0 ? min(100, round(($gw['sent_today'] / $gw['daily_limit']) * 100)) : 0;
            $pLabel = $providerLabels[$gw['provider']] ?? strtoupper($gw['provider']);
          ?>
            <tr>
              <td>
                <div class="fw-bold" style="color: var(--text-heading);">
                  <i class="bi bi-whatsapp text-success me-1"></i><?= htmlspecialchars($gw['title']) ?>
                </div>
                <small class="font-monospace" style="color: var(--text-muted); font-size: 0.72rem;">
                  ID/Nomor: <?= htmlspecialchars($gw['sender_number'] ?: 'Default') ?>
                </small>
              </td>
              <td>
                <span class="badge badge-primary-custom font-monospace mb-1"><?= htmlspecialchars($pLabel) ?></span>
                <div class="small font-monospace text-truncate" style="max-width: 280px; color: var(--text-muted);">
                  <?= htmlspecialchars($gw['api_url']) ?>
                </div>
              </td>
              <td style="min-width: 170px;">
                <div class="d-flex justify-content-between small font-monospace fw-semibold mb-1" style="font-size: 0.73rem;">
                  <span><?= number_format((int)$gw['sent_today']) ?> / <?= number_format((int)$gw['daily_limit']) ?></span>
                  <span><?= $usagePercent ?>%</span>
                </div>
                <div class="progress" style="height: 6px;">
                  <div class="progress-bar <?= $usagePercent >= 90 ? 'bg-danger' : ($usagePercent >= 75 ? 'bg-warning' : 'bg-success') ?>"
                       style="width: <?= $usagePercent ?>%;"></div>
                </div>
              </td>
              <td>
                <?php if ($gw['is_active']): ?>
                  <span class="badge badge-active">Aktif</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Nonaktif</span>
                <?php endif; ?>
                <?php if ($gw['fail_count'] > 0): ?>
                  <div class="small text-danger fw-semibold font-monospace mt-1" style="font-size: 0.7rem;" title="<?= htmlspecialchars($gw['last_error_message'] ?? '') ?>">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i><?= $gw['fail_count'] ?> error
                  </div>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <button type="button" class="btn btn-outline-success btn-test-wa" data-id="<?= $gw['id'] ?>" data-title="<?= htmlspecialchars($gw['title']) ?>" title="Test Kirim Pesan WhatsApp">
                    <i class="bi bi-send-check"></i> Test WA
                  </button>
                  <button type="button" class="btn btn-outline-secondary" onclick='editWaGateway(<?= json_encode($gw, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)' title="Edit Konfigurasi">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <a href="wa_gateways.php?action=delete&id=<?= $gw['id'] ?>" class="btn btn-outline-danger btn-confirm-delete" data-item="Gateway WA <?= htmlspecialchars($gw['title']) ?>" title="Hapus Gateway">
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

<div class="modal fade" id="waGatewayModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="wa_gateways.php">
        <input type="hidden" name="id" id="wag_id" value="">
        <div class="modal-header">
          <div>
            <h5 class="modal-title fw-bold mb-0" id="wagModalTitle">Tambah Gateway WhatsApp</h5>
            <small style="color: var(--text-muted);">Mendukung Fonnte, Wablas, WAHA, Go-WA, Meta Cloud API, dan Custom REST API.</small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body row g-3 p-4">
          <div class="col-md-7">
            <label class="form-label small fw-semibold">Label Device / Nomor WA <span class="text-danger">*</span></label>
            <input type="text" name="title" id="wag_title" class="form-control" placeholder="Contoh: CS Marketing 1 (Fonnte)" required>
          </div>
          <div class="col-md-5">
            <label class="form-label small fw-semibold">Batas Aman Harian (Pesan/Hari) <span class="text-danger">*</span></label>
            <input type="number" name="daily_limit" id="wag_daily_limit" class="form-control font-monospace" value="300" required>
          </div>
          <div class="col-md-5">
            <label class="form-label small fw-semibold">Tipe Provider Gateway <span class="text-danger">*</span></label>
            <select name="provider" id="wag_provider" class="form-select" onchange="onProviderChange()">
              <option value="fonnte">Fonnte API (Rekomendasi Lokal)</option>
              <option value="waha">Self-Hosted WAHA (WhatsApp HTTP API)</option>
              <option value="gowa">Self-Hosted Go-WA Multi-Device</option>
              <option value="wablas">Wablas API</option>
              <option value="meta">Official Meta WhatsApp Cloud API</option>
              <option value="custom">Custom HTTP JSON API</option>
            </select>
          </div>
          <div class="col-md-7">
            <label class="form-label small fw-semibold">Endpoint API URL <span class="text-danger">*</span></label>
            <input type="text" name="api_url" id="wag_api_url" class="form-control font-monospace" value="https://api.fonnte.com/send" required>
            <small id="urlHint" style="color: var(--text-muted); font-size: 0.71rem;">Endpoint resmi Fonnte: <code>https://api.fonnte.com/send</code></small>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">API Token / Key / Bearer Token</label>
            <div class="input-group">
              <input type="password" name="api_token" id="wag_api_token" class="form-control font-monospace" placeholder="Token API Gateway">
              <button class="btn btn-outline-secondary" type="button" data-toggle-password="wag_api_token" tabindex="-1">
                <i class="bi bi-eye"></i>
              </button>
            </div>
            <small id="tokenHint" style="display: none; color: var(--text-muted); font-size: 0.71rem;">Kosongkan bila tidak ingin mengubah token tersimpan.</small>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold" id="senderLabel">Nomor Pengirim / Session / Phone ID</label>
            <input type="text" name="sender_number" id="wag_sender_number" class="form-control font-monospace" placeholder="Contoh: 62812xxx / default / Phone ID">
            <small id="senderHint" style="color: var(--text-muted); font-size: 0.71rem;">Untuk WAHA isi nama session (misal: <code>default</code>). Untuk Meta isi <code>Phone Number ID</code>.</small>
          </div>
          <div class="col-12" id="extraConfigWrap">
            <label class="form-label small fw-semibold">Secret Key Wablas / Custom JSON Payload Template (Opsional)</label>
            <textarea name="extra_config" id="wag_extra_config" class="form-control font-monospace" rows="2" placeholder='Untuk Custom API opsional: {"phone":"{{phone}}","message":"{{message}}","media_url":"{{media_url}}"}'></textarea>
          </div>
          <div class="col-12 pt-1">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" name="is_active" id="wag_is_active" value="1" checked>
              <label class="form-check-label fw-bold" for="wag_is_active">Sertakan Device ini dalam Rotasi Pengiriman Aktif</label>
            </div>
          </div>
        </div>
        <div class="modal-footer p-3">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success px-4"><i class="bi bi-check2-circle me-1"></i>Simpan Gateway</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
const defaultUrls = {
  fonnte: 'https://api.fonnte.com/send',
  wablas: 'https://pati.wablas.com/api/send-message',
  waha: 'http://127.0.0.1:3000',
  gowa: 'http://127.0.0.1:3000',
  meta: 'https://graph.facebook.com/v20.0/{{phone_number_id}}/messages',
  custom: 'https://gateway-anda.com/api/send'
};

const providerHints = {
  fonnte: 'Endpoint resmi Fonnte: https://api.fonnte.com/send (Isi Token Device Fonnte)',
  wablas: 'Endpoint Wablas: https://[domain].wablas.com/api/send-message (Secret key bisa diisi di kolom bawah)',
  waha: 'Base URL server WAHA Anda, misal: http://IP_VPS:3000 (Session default: default)',
  gowa: 'Base URL Go-WhatsApp-Web-Multi-Device, misal: http://IP_VPS:3000',
  meta: 'Isi Permanent Access Token di kolom Token dan Phone Number ID di kolom Nomor/ID Pengirim.',
  custom: 'Endpoint HTTP POST kustom. Mendukung placeholder {{phone}}, {{message}}, {{media_url}}.'
};

function onProviderChange() {
  var prov = document.getElementById('wag_provider').value;
  var urlInput = document.getElementById('wag_api_url');
  var hint = document.getElementById('urlHint');
  if (hint) hint.innerText = providerHints[prov] || '';

  var currentVal = urlInput.value.trim();
  var isDefault = Object.values(defaultUrls).includes(currentVal) || currentVal === '';
  if (isDefault && defaultUrls[prov]) {
    urlInput.value = defaultUrls[prov];
  }
}

function resetWaGatewayForm() {
  document.getElementById('wagModalTitle').innerText = 'Tambah Gateway WhatsApp';
  document.getElementById('wag_id').value = '';
  document.getElementById('wag_title').value = '';
  document.getElementById('wag_provider').value = 'fonnte';
  document.getElementById('wag_api_url').value = defaultUrls.fonnte;
  document.getElementById('wag_api_token').value = '';
  document.getElementById('wag_sender_number').value = '';
  document.getElementById('wag_extra_config').value = '';
  document.getElementById('wag_daily_limit').value = '300';
  document.getElementById('wag_is_active').checked = true;
  document.getElementById('tokenHint').style.display = 'none';
  onProviderChange();
}

function editWaGateway(data) {
  document.getElementById('wagModalTitle').innerText = 'Edit Gateway WhatsApp';
  document.getElementById('wag_id').value = data.id;
  document.getElementById('wag_title').value = data.title;
  document.getElementById('wag_provider').value = data.provider || 'fonnte';
  document.getElementById('wag_api_url').value = data.api_url || '';
  document.getElementById('wag_api_token').value = '';
  document.getElementById('wag_sender_number').value = data.sender_number || '';
  document.getElementById('wag_extra_config').value = data.extra_config || '';
  document.getElementById('wag_daily_limit').value = data.daily_limit || 300;
  document.getElementById('wag_is_active').checked = parseInt(data.is_active) === 1;
  document.getElementById('tokenHint').style.display = 'block';
  onProviderChange();

  var modal = new bootstrap.Modal(document.getElementById('waGatewayModal'));
  modal.show();
}

document.querySelectorAll('.btn-test-wa').forEach(btn => {
  btn.addEventListener('click', function() {
    var id = this.dataset.id;
    var title = this.dataset.title;
    var swalOpts = {
      background: getComputedStyle(document.documentElement).getPropertyValue('--surface').trim() || '#0b1120',
      color: getComputedStyle(document.documentElement).getPropertyValue('--text-primary').trim() || '#f1f5f9'
    };

    Swal.fire(Object.assign({
      title: 'Test Kirim WhatsApp',
      html: '<p class="small mb-2">Masukkan nomor WhatsApp tujuan untuk mengetes pengiriman via <strong>' + title + '</strong>:</p>',
      input: 'text',
      inputPlaceholder: '081234567890 atau 6281234567890',
      showCancelButton: true,
      confirmButtonText: 'Kirim Pesan Uji',
      cancelButtonText: 'Batal',
      confirmButtonColor: '#10b981',
      showLoaderOnConfirm: true,
      preConfirm: (phone) => {
        if (!phone || !phone.trim()) {
          Swal.showValidationMessage('Masukkan nomor tujuan terlebih dahulu');
          return false;
        }
        return fetch('ajax/test_wa_gateway.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: 'gateway_id=' + encodeURIComponent(id) + '&test_phone=' + encodeURIComponent(phone.trim())
        })
        .then(r => r.json())
        .catch(() => ({ success: false, message: 'Gagal menghubungi server aplikasi.' }));
      },
      allowOutsideClick: () => !Swal.isLoading()
    }, swalOpts)).then((result) => {
      if (result.isConfirmed && result.value) {
        if (result.value.success) {
          Swal.fire(Object.assign({ icon: 'success', title: 'Terkirim!', text: result.value.message, confirmButtonColor: '#10b981' }, swalOpts));
        } else {
          Swal.fire(Object.assign({ icon: 'error', title: 'Gagal Mengirim', text: result.value.message, confirmButtonColor: '#ef4444' }, swalOpts));
        }
      }
    });
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
