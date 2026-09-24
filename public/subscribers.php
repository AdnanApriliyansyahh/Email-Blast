<?php
declare(strict_types=1);

$pageTitle = 'Manajemen Kontak (Subscribers)';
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
    $name = trim($_POST['name'] ?? '');
    $status = $_POST['status'] ?? 'active';

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        try {
            SubscriberManager::save(['email' => $email, 'name' => $name, 'status' => $status], $id);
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
$search = trim($_GET['search'] ?? '');

$subscribers = SubscriberManager::getAll($limit, $offset, $filterStatus, $search);
$totalRows = SubscriberManager::count($filterStatus, $search);
$totalPages = ceil($totalRows / $limit) ?: 1;
$stats = SubscriberManager::getStats();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h5 class="fw-bold mb-1" style="color: var(--text-heading);">Daftar Kontak Email</h5>
    <p class="small mb-0" style="color: var(--text-muted);">Total <?= number_format((int)$stats['total']) ?> kontak (<?= number_format((int)$stats['active']) ?> aktif, <?= number_format((int)$stats['unsubscribed']) ?> unsubscribed).</p>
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

<div class="card card-pro p-3 mb-4">
  <form method="GET" action="subscribers.php" class="row g-2 align-items-center">
    <div class="col-md-3">
      <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>Semua Status</option>
        <option value="active" <?= $filterStatus === 'active' ? 'selected' : '' ?>>Aktif</option>
        <option value="unsubscribed" <?= $filterStatus === 'unsubscribed' ? 'selected' : '' ?>>Unsubscribed</option>
        <option value="bounced" <?= $filterStatus === 'bounced' ? 'selected' : '' ?>>Bounced</option>
      </select>
    </div>
    <div class="col-md-6">
      <div class="input-group input-group-sm">
        <span class="input-group-text"><i class="bi bi-search"></i></span>
        <input type="text" name="search" class="form-control" placeholder="Cari nama atau email..." value="<?= htmlspecialchars($search) ?>">
        <button class="btn btn-primary" type="submit">Cari</button>
      </div>
    </div>
    <?php if (!empty($search) || $filterStatus !== 'all'): ?>
      <div class="col-md-3 text-md-end">
        <a href="subscribers.php" class="btn btn-sm btn-link text-decoration-none" style="color: var(--text-muted);">Reset Filter</a>
      </div>
    <?php endif; ?>
  </form>
</div>

<div class="card card-pro">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Email Penerima</th>
          <th>Nama</th>
          <th>Status</th>
          <th>Tanggal Dibuat</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($subscribers)): ?>
          <tr>
            <td colspan="5" class="text-center py-5" style="color: var(--text-muted);">
              <i class="bi bi-people fs-1 d-block mb-2"></i>
              Tidak ada data kontak.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($subscribers as $sub): ?>
            <tr>
              <td>
                <div class="fw-bold" style="color: var(--text-heading);"><?= htmlspecialchars($sub['email']) ?></div>
                <small class="font-monospace" style="color: var(--text-muted);">Token: <?= substr($sub['unsubscribe_token'], 0, 8) ?>...</small>
              </td>
              <td class="fw-semibold" style="color: var(--text-secondary);"><?= htmlspecialchars($sub['name'] ?: '-') ?></td>
              <td>
                <?php if ($sub['status'] === 'active'): ?>
                  <span class="badge badge-active"><i class="bi bi-check-circle-fill me-1"></i>Aktif</span>
                <?php elseif ($sub['status'] === 'unsubscribed'): ?>
                  <span class="badge badge-unsubscribed"><i class="bi bi-x-circle-fill me-1"></i>Unsubscribed</span>
                <?php else: ?>
                  <span class="badge bg-secondary"><?= htmlspecialchars($sub['status']) ?></span>
                <?php endif; ?>
              </td>
              <td class="small font-monospace" style="color: var(--text-muted);"><?= htmlspecialchars($sub['created_at']) ?></td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <button type="button" class="btn btn-outline-secondary" onclick='editContact(<?= json_encode($sub) ?>)' title="Edit">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <a href="subscribers.php?action=delete&id=<?= $sub['id'] ?>" class="btn btn-outline-danger btn-confirm-delete" data-item="Kontak ini" title="Hapus">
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
      <small style="color: var(--text-muted);">Halaman <?= $page ?> dari <?= $totalPages ?> (Total <?= number_format($totalRows) ?> kontak)</small>
      <ul class="pagination pagination-sm mb-0">
        <?php if ($page > 1): ?>
          <li class="page-item">
            <a class="page-link" href="?page=1&status=<?= urlencode($filterStatus) ?>&search=<?= urlencode($search) ?>">&laquo;</a>
          </li>
          <li class="page-item">
            <a class="page-link" href="?page=<?= $page - 1 ?>&status=<?= urlencode($filterStatus) ?>&search=<?= urlencode($search) ?>">&lsaquo;</a>
          </li>
        <?php endif; ?>

        <?php for ($p = $startPage; $p <= $endPage; $p++): ?>
          <li class="page-item <?= $p === $page ? 'active' : '' ?>">
            <a class="page-link" href="?page=<?= $p ?>&status=<?= urlencode($filterStatus) ?>&search=<?= urlencode($search) ?>"><?= $p ?></a>
          </li>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
          <li class="page-item">
            <a class="page-link" href="?page=<?= $page + 1 ?>&status=<?= urlencode($filterStatus) ?>&search=<?= urlencode($search) ?>">&rsaquo;</a>
          </li>
          <li class="page-item">
            <a class="page-link" href="?page=<?= $totalPages ?>&status=<?= urlencode($filterStatus) ?>&search=<?= urlencode($search) ?>">&raquo;</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  <?php endif; ?>
</div>

<div class="modal fade" id="contactModal" tabindex="-1">
  <div class="modal-dialog">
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
            <label class="form-label small fw-semibold">Alamat Email <span class="text-danger">*</span></label>
            <input type="email" name="email" id="contact_email" class="form-control" placeholder="user@domain.com" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Nama Lengkap</label>
            <input type="text" name="name" id="contact_name" class="form-control" placeholder="John Doe">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Status</label>
            <select name="status" id="contact_status" class="form-select">
              <option value="active">Active</option>
              <option value="unsubscribed">Unsubscribed</option>
              <option value="bounced">Bounced</option>
            </select>
          </div>
        </div>
        <div class="modal-footer p-3">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary px-4">Simpan Kontak</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="importModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="subscribers.php" enctype="multipart/form-data">
        <input type="hidden" name="action_type" value="import_csv">
        <div class="modal-header">
          <h5 class="modal-title fw-bold">Import dari CSV</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-label small fw-semibold">File CSV <span class="text-danger">*</span></label>
            <input type="file" name="csv_file" class="form-control" accept=".csv" required>
            <div class="p-3 rounded-3 mt-3" style="background: var(--bg-elevated); border: 1px solid var(--border-color);">
              <small style="color: var(--text-muted);" class="d-block mb-1"><strong>Format:</strong></small>
              <small style="color: var(--text-muted);">Baris pertama harus memiliki kolom <code>email</code> dan <code>name</code>. Duplikat dilewati otomatis.</small>
            </div>
          </div>
        </div>
        <div class="modal-footer p-3">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary px-4">Mulai Import</button>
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
  document.getElementById('contact_name').value = '';
  document.getElementById('contact_status').value = 'active';
}

function editContact(sub) {
  document.getElementById('contactModalTitle').innerText = 'Edit Kontak';
  document.getElementById('contact_id').value = sub.id;
  document.getElementById('contact_email').value = sub.email;
  document.getElementById('contact_name').value = sub.name || '';
  document.getElementById('contact_status').value = sub.status;

  var modal = new bootstrap.Modal(document.getElementById('contactModal'));
  modal.show();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
