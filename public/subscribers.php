<?php
declare(strict_types=1);

$pageTitle = 'Manajemen Kontak (Email & WhatsApp)';
$activeNav = 'subscribers';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../core/SubscriberManager.php';

$message = '';
$error = '';

if (isset($_GET['action']) && $_GET['action'] === 'delete' && !empty($_GET['id'])) {
    if (SubscriberManager::delete((int)$_GET['id'])) {
        $message = 'Kontak berhasil dihapus.';
    } else {
        $error = 'Gagal menghapus kontak.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type']) && $_POST['action_type'] === 'save_contact') {
    $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $status = $_POST['status'] ?? 'active';

    $normPhone = SubscriberManager::normalizePhone($phone);
    $validEmail = ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) ? $email : '';

    if ($validEmail === '' && $normPhone === null) {
        $error = 'Harap isi minimal Alamat Email yang valid atau Nomor WhatsApp yang valid.';
    } elseif ($email !== '' && $validEmail === '') {
        $error = 'Format alamat email tidak valid.';
    } else {
        try {
            SubscriberManager::save([
                'email' => $validEmail,
                'phone' => $normPhone,
                'name' => $name,
                'status' => $status
            ], $id);
            $message = 'Kontak berhasil disimpan.';
        } catch (Throwable $e) {
            $error = 'Gagal menyimpan kontak: ' . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type']) && $_POST['action_type'] === 'import_csv') {
    $uploadError = $_FILES['csv_file']['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($uploadError === UPLOAD_ERR_OK && !empty($_FILES['csv_file']['tmp_name'])) {
        try {
            @set_time_limit(300);
            $res = SubscriberManager::importCsv($_FILES['csv_file']['tmp_name']);
            $message = "Import selesai! Total baris: {$res['total']}, Berhasil: {$res['imported']}, Dilewati: {$res['skipped']}.";
        } catch (Throwable $e) {
            $error = 'Import CSV Gagal: ' . $e->getMessage();
        }
    } elseif ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
        $maxLimit = ini_get('upload_max_filesize');
        $error = "Ukuran file CSV melebihi batas upload server (maksimal {$maxLimit}). Untuk file besar, gunakan import via terminal CLI.";
    } elseif ($uploadError === UPLOAD_ERR_PARTIAL) {
        $error = 'File hanya terunggah sebagian. Silakan coba lagi.';
    } elseif ($uploadError === UPLOAD_ERR_NO_FILE) {
        $error = 'Pilih file CSV terlebih dahulu.';
    } else {
        $error = 'Gagal mengunggah file. Kode error upload: ' . $uploadError;
    }
}

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 50;
$offset = ($page - 1) * $limit;
$filterStatus = $_GET['status'] ?? 'all';
$filterChannel = $_GET['channel'] ?? 'all';
$search = trim($_GET['search'] ?? '');

$subscribers = SubscriberManager::getAll($limit, $offset, $filterStatus, $search, $filterChannel);
$totalRows = SubscriberManager::count($filterStatus, $search, $filterChannel);
$totalPages = ceil($totalRows / $limit) ?: 1;
$stats = SubscriberManager::getStats();

$totalCount = (int)$stats['total'];
$activeCount = (int)$stats['active'];
$activeEmailCount = (int)($stats['active_email'] ?? 0);
$activePhoneCount = (int)($stats['active_phone'] ?? 0);
$unsubCount = (int)$stats['unsubscribed'];
?>

<div class="page-header-bar">
  <div>
    <h5 class="page-title-heading">Database Kontak Omnichannel (Email &amp; WhatsApp)</h5>
    <p class="small mb-0" style="color: var(--text-muted);">Kelola daftar penerima kampanye Email dan Nomor WhatsApp beserta import/export CSV massal.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="template_subscribers.php" class="btn btn-outline-secondary">
      <i class="bi bi-file-earmark-arrow-down me-1"></i> Template CSV
    </a>
    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#importModal">
      <i class="bi bi-cloud-arrow-up me-1"></i> Import CSV
    </button>
    <a href="export_subscribers.php?status=<?= urlencode($filterStatus) ?>" class="btn btn-outline-success">
      <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export
    </a>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#contactModal" onclick="resetContactForm()">
      <i class="bi bi-plus-lg me-1"></i> Tambah Kontak
    </button>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card accent-blue h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Total Kontak</span>
          <div class="stat-value-sm"><?= number_format($totalCount) ?></div>
        </div>
        <div class="stat-icon stat-icon-blue"><i class="bi bi-database-fill"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card accent-sky h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Email Aktif</span>
          <div class="stat-value-sm text-info"><?= number_format($activeEmailCount) ?></div>
        </div>
        <div class="stat-icon stat-icon-sky"><i class="bi bi-envelope-check-fill"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card accent-emerald h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Nomor WA Aktif</span>
          <div class="stat-value-sm text-success"><?= number_format($activePhoneCount) ?></div>
        </div>
        <div class="stat-icon stat-icon-emerald"><i class="bi bi-whatsapp"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card accent-rose h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Unsubscribed</span>
          <div class="stat-value-sm text-danger"><?= number_format($unsubCount) ?></div>
        </div>
        <div class="stat-icon stat-icon-rose"><i class="bi bi-person-dash-fill"></i></div>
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

<div class="card card-pro p-3 mb-4">
  <form method="GET" action="subscribers.php" class="row g-2 align-items-center justify-content-between">
    <div class="col-lg-6 d-flex flex-wrap align-items-center gap-2">
      <div class="filter-pills">
        <a href="subscribers.php?status=all&amp;channel=<?= urlencode($filterChannel) ?>&amp;search=<?= urlencode($search) ?>" class="filter-pill <?= $filterStatus === 'all' ? 'active' : '' ?>">Semua</a>
        <a href="subscribers.php?status=active&amp;channel=<?= urlencode($filterChannel) ?>&amp;search=<?= urlencode($search) ?>" class="filter-pill <?= $filterStatus === 'active' ? 'active' : '' ?>">Aktif</a>
        <a href="subscribers.php?status=unsubscribed&amp;channel=<?= urlencode($filterChannel) ?>&amp;search=<?= urlencode($search) ?>" class="filter-pill <?= $filterStatus === 'unsubscribed' ? 'active' : '' ?>">Unsubscribed</a>
        <a href="subscribers.php?status=bounced&amp;channel=<?= urlencode($filterChannel) ?>&amp;search=<?= urlencode($search) ?>" class="filter-pill <?= $filterStatus === 'bounced' ? 'active' : '' ?>">Bounced</a>
      </div>
      <div class="filter-pills">
        <a href="subscribers.php?status=<?= urlencode($filterStatus) ?>&amp;channel=all&amp;search=<?= urlencode($search) ?>" class="filter-pill <?= $filterChannel === 'all' ? 'active' : '' ?>">Semua Channel</a>
        <a href="subscribers.php?status=<?= urlencode($filterStatus) ?>&amp;channel=email&amp;search=<?= urlencode($search) ?>" class="filter-pill <?= $filterChannel === 'email' ? 'active' : '' ?>"><i class="bi bi-envelope me-1"></i>Email</a>
        <a href="subscribers.php?status=<?= urlencode($filterStatus) ?>&amp;channel=whatsapp&amp;search=<?= urlencode($search) ?>" class="filter-pill <?= $filterChannel === 'whatsapp' ? 'active' : '' ?>"><i class="bi bi-whatsapp me-1"></i>WA</a>
      </div>
      <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">
      <input type="hidden" name="channel" value="<?= htmlspecialchars($filterChannel) ?>">
    </div>
    <div class="col-lg-6">
      <div class="d-flex gap-2 justify-content-lg-end">
        <div class="input-group input-group-sm" style="max-width: 380px;">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input type="text" name="search" class="form-control" placeholder="Cari nama, email, atau nomor WA..." value="<?= htmlspecialchars($search) ?>">
          <button class="btn btn-primary" type="submit">Cari</button>
        </div>
        <?php if (!empty($search) || $filterStatus !== 'all' || $filterChannel !== 'all'): ?>
          <a href="subscribers.php" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
            <i class="bi bi-x-lg"></i> Reset
          </a>
        <?php endif; ?>
      </div>
    </div>
  </form>
</div>

<div class="card card-pro">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Nama &amp; Identitas</th>
          <th>Alamat Email</th>
          <th>Nomor WhatsApp</th>
          <th>Status Langganan</th>
          <th>Terdaftar Pada</th>
          <th class="text-end">Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($subscribers)): ?>
          <tr>
            <td colspan="6" class="text-center py-5" style="color: var(--text-muted);">
              <i class="bi bi-people fs-1 d-block mb-2"></i>
              <div class="fw-bold mb-1" style="color: var(--text-heading);">Tidak Ada Data Kontak Ditemukan</div>
              <?php if (!empty($search) || $filterStatus !== 'all' || $filterChannel !== 'all'): ?>
                <p class="small mb-2">Coba ubah kata kunci pencarian atau reset filter status.</p>
                <a href="subscribers.php" class="btn btn-sm btn-outline-primary">Tampilkan Semua Kontak</a>
              <?php else: ?>
                <p class="small mb-0">Tambahkan kontak secara manual atau import melalui file CSV.</p>
              <?php endif; ?>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($subscribers as $sub):
            $initialSource = !empty($sub['name']) ? $sub['name'] : (!empty($sub['email']) ? $sub['email'] : ($sub['phone'] ?? 'U'));
            $initial = strtoupper(substr(trim((string)$initialSource), 0, 1));
          ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="contact-avatar"><?= htmlspecialchars($initial) ?></div>
                  <div>
                    <div class="fw-bold" style="color: var(--text-heading);"><?= htmlspecialchars($sub['name'] ?: 'Pelanggan') ?></div>
                    <small class="font-monospace" style="color: var(--text-muted); font-size: 0.7rem;">
                      Token: <?= htmlspecialchars(substr((string)$sub['unsubscribe_token'], 0, 10)) ?>&hellip;
                    </small>
                  </div>
                </div>
              </td>
              <td>
                <?php if (!empty($sub['email'])): ?>
                  <span class="font-monospace small" style="color: var(--text-heading);"><i class="bi bi-envelope me-1" style="color: var(--primary);"></i><?= htmlspecialchars($sub['email']) ?></span>
                <?php else: ?>
                  <span class="small" style="color: var(--text-muted);">-</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!empty($sub['phone'])): ?>
                  <span class="badge badge-active font-monospace"><i class="bi bi-whatsapp me-1"></i>+<?= htmlspecialchars($sub['phone']) ?></span>
                <?php else: ?>
                  <span class="small" style="color: var(--text-muted);">-</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($sub['status'] === 'active'): ?>
                  <span class="badge badge-active">Aktif</span>
                <?php elseif ($sub['status'] === 'unsubscribed'): ?>
                  <span class="badge badge-unsubscribed"><i class="bi bi-x-circle-fill me-1"></i>Unsubscribed</span>
                <?php else: ?>
                  <span class="badge badge-warning-custom"><i class="bi bi-exclamation-triangle-fill me-1"></i><?= htmlspecialchars(ucfirst($sub['status'])) ?></span>
                <?php endif; ?>
              </td>
              <td class="small font-monospace" style="color: var(--text-muted);"><?= htmlspecialchars($sub['created_at']) ?></td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <button type="button" class="btn btn-outline-secondary" onclick='editContact(<?= json_encode($sub, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)' title="Edit Kontak">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <a href="subscribers.php?action=delete&id=<?= $sub['id'] ?>" class="btn btn-outline-danger btn-confirm-delete" data-item="Kontak <?= htmlspecialchars($sub['name'] ?: ($sub['email'] ?: $sub['phone'])) ?>" title="Hapus Kontak">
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

  <?php if ($totalPages > 1): ?>
    <?php
      $startPage = max(1, $page - 3);
      $endPage = min((int)$totalPages, $page + 3);
    ?>
    <div class="card-footer py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <small class="font-monospace" style="color: var(--text-muted);">Halaman <?= $page ?> / <?= $totalPages ?> (Total <?= number_format($totalRows) ?> baris)</small>
      <ul class="pagination pagination-sm mb-0">
        <?php if ($page > 1): ?>
          <li class="page-item">
            <a class="page-link" href="?page=1&status=<?= urlencode($filterStatus) ?>&channel=<?= urlencode($filterChannel) ?>&search=<?= urlencode($search) ?>">&laquo;</a>
          </li>
          <li class="page-item">
            <a class="page-link" href="?page=<?= $page - 1 ?>&status=<?= urlencode($filterStatus) ?>&channel=<?= urlencode($filterChannel) ?>&search=<?= urlencode($search) ?>">&lsaquo;</a>
          </li>
        <?php endif; ?>

        <?php for ($p = $startPage; $p <= $endPage; $p++): ?>
          <li class="page-item <?= $p === $page ? 'active' : '' ?>">
            <a class="page-link" href="?page=<?= $p ?>&status=<?= urlencode($filterStatus) ?>&channel=<?= urlencode($filterChannel) ?>&search=<?= urlencode($search) ?>"><?= $p ?></a>
          </li>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
          <li class="page-item">
            <a class="page-link" href="?page=<?= $page + 1 ?>&status=<?= urlencode($filterStatus) ?>&channel=<?= urlencode($filterChannel) ?>&search=<?= urlencode($search) ?>">&rsaquo;</a>
          </li>
          <li class="page-item">
            <a class="page-link" href="?page=<?= $totalPages ?>&status=<?= urlencode($filterStatus) ?>&channel=<?= urlencode($filterChannel) ?>&search=<?= urlencode($search) ?>">&raquo;</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  <?php endif; ?>
</div>

<div class="modal fade" id="contactModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="subscribers.php">
        <input type="hidden" name="action_type" value="save_contact">
        <input type="hidden" name="id" id="contact_id" value="">
        <div class="modal-header">
          <h5 class="modal-title fw-bold" id="contactModalTitle">Tambah Kontak Baru</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Nama Lengkap</label>
            <input type="text" name="name" id="contact_name" class="form-control" placeholder="Budi Santoso">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Alamat Email</label>
            <input type="email" name="email" id="contact_email" class="form-control font-monospace" placeholder="nama@perusahaan.com">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Nomor WhatsApp</label>
            <input type="text" name="phone" id="contact_phone" class="form-control font-monospace" placeholder="081234567890 atau 6281234567890">
            <small style="color: var(--text-muted); font-size: 0.72rem;">Awalan <code>08...</code> otomatis dinormalisasi ke format internasional <code>628...</code></small>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Status Berlangganan</label>
            <select name="status" id="contact_status" class="form-select">
              <option value="active">Active (Menerima Pesan)</option>
              <option value="unsubscribed">Unsubscribed (Berhenti Langganan)</option>
              <option value="bounced">Bounced (Gagal / Invalid)</option>
            </select>
          </div>
        </div>
        <div class="modal-footer p-3">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check2-circle me-1"></i>Simpan Kontak</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="importModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="subscribers.php" enctype="multipart/form-data">
        <input type="hidden" name="action_type" value="import_csv">
        <div class="modal-header">
          <h5 class="modal-title fw-bold">Import Kontak dari CSV</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Pilih File CSV <span class="text-danger">*</span></label>
            <input type="file" name="csv_file" class="form-control" accept=".csv" required>
            <div class="p-3 rounded-3 mt-3" style="background: var(--bg-elevated); border: 1px solid var(--border-color);">
              <small style="color: var(--text-heading);" class="d-block fw-bold mb-1"><i class="bi bi-info-circle me-1" style="color: var(--primary);"></i>Ketentuan Format CSV Omnichannel:</small>
              <small style="color: var(--text-muted);" class="d-block">
                1. Baris pertama wajib berisi header kolom <code>email</code>, <code>phone</code> (atau <code>whatsapp</code> / <code>no_hp</code>), dan <code>name</code> (atau <code>nama</code>).<br>
                2. Kontak boleh berisi Email saja, Nomor WA saja, atau keduanya.<br>
                3. Nomor telepon <code>08xx</code> otomatis diubah ke format <code>628xx</code>.<br>
                4. Pemrosesan menggunakan transaksi batch 500 baris otomatis.
              </small>
            </div>
          </div>
        </div>
        <div class="modal-footer p-3">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary px-4"><i class="bi bi-cloud-arrow-up me-1"></i>Mulai Import</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function resetContactForm() {
  document.getElementById('contactModalTitle').innerText = 'Tambah Kontak Baru';
  document.getElementById('contact_id').value = '';
  document.getElementById('contact_email').value = '';
  document.getElementById('contact_phone').value = '';
  document.getElementById('contact_name').value = '';
  document.getElementById('contact_status').value = 'active';
}

function editContact(sub) {
  document.getElementById('contactModalTitle').innerText = 'Edit Kontak';
  document.getElementById('contact_id').value = sub.id;
  document.getElementById('contact_email').value = sub.email || '';
  document.getElementById('contact_phone').value = sub.phone || '';
  document.getElementById('contact_name').value = sub.name || '';
  document.getElementById('contact_status').value = sub.status;

  var modal = new bootstrap.Modal(document.getElementById('contactModal'));
  modal.show();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
