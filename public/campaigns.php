<?php
declare(strict_types=1);

$pageTitle = 'Kampanye Email';
$activeNav = 'campaigns';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../core/QueueManager.php';
require_once __DIR__ . '/../core/SubscriberManager.php';

$message = '';
$error = '';

if (isset($_GET['action']) && $_GET['action'] === 'delete' && !empty($_GET['id'])) {
    if (QueueManager::deleteCampaign((int)$_GET['id'])) {
        $message = 'Kampanye berhasil dihapus.';
    } else {
        $error = 'Gagal menghapus kampanye.';
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'populate' && !empty($_GET['id'])) {
    try {
        $count = QueueManager::populateQueue((int)$_GET['id']);
        $message = "Berhasil membuat antrean sebanyak {$count} kontak aktif!";
    } catch (Throwable $e) {
        $error = "Gagal membuat antrean: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    $title = trim($_POST['title'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $bodyHtml = $_POST['body_html'] ?? '';

    if (empty($title) || empty($subject) || empty($bodyHtml)) {
        $error = 'Judul, subject, dan isi email wajib diisi.';
    } else {
        try {
            if ($id) {
                QueueManager::updateCampaign($id, ['title' => $title, 'subject' => $subject, 'body_html' => $bodyHtml]);
                $message = 'Kampanye berhasil diperbarui.';
            } else {
                QueueManager::createCampaign(['title' => $title, 'subject' => $subject, 'body_html' => $bodyHtml]);
                $message = 'Kampanye baru berhasil dibuat.';
            }
        } catch (Throwable $e) {
            $error = 'Gagal menyimpan kampanye: ' . $e->getMessage();
        }
    }
}

$campaigns = QueueManager::getAllCampaigns();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h5 class="fw-bold mb-1" style="color: var(--text-heading);">Manajemen Kampanye</h5>
    <p class="small mb-0" style="color: var(--text-muted);">Rancang pesan HTML dengan merge tags dan populate ke antrean.</p>
  </div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#campaignModal" onclick="resetCampaignForm()">
    <i class="bi bi-plus-lg me-1"></i> Kampanye Baru
  </button>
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

<div class="card card-pro">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Nama & Subject</th>
          <th>Status</th>
          <th>Progress</th>
          <th>Dibuat</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($campaigns)): ?>
          <tr>
            <td colspan="5" class="text-center py-5" style="color: var(--text-muted);">
              <i class="bi bi-megaphone fs-1 d-block mb-2"></i>
              Belum ada kampanye email.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($campaigns as $camp):
            $tot = (int)$camp['total_recipients'];
            $snt = (int)$camp['sent_count'];
            $fld = (int)$camp['failed_count'];
            $percent = $tot > 0 ? min(100, round(($snt / $tot) * 100)) : 0;
          ?>
            <tr>
              <td>
                <div class="fw-bold" style="color: var(--text-heading);"><?= htmlspecialchars($camp['title']) ?></div>
                <small class="text-truncate d-block" style="max-width: 260px; color: var(--text-muted);">
                  <i class="bi bi-envelope me-1"></i><?= htmlspecialchars($camp['subject']) ?>
                </small>
              </td>
              <td>
                <?php if ($camp['status'] === 'completed'): ?>
                  <span class="badge bg-success">Selesai</span>
                <?php elseif ($camp['status'] === 'processing'): ?>
                  <span class="badge bg-warning text-dark">Proses</span>
                <?php elseif ($camp['status'] === 'queued'): ?>
                  <span class="badge bg-info text-dark">Queued</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Draft</span>
                <?php endif; ?>
              </td>
              <td style="min-width: 150px;">
                <div class="d-flex justify-content-between small fw-semibold mb-1">
                  <span><?= $snt ?> / <?= $tot ?></span>
                  <span><?= $percent ?>%</span>
                </div>
                <div class="progress" style="height: 5px;">
                  <div class="progress-bar bg-success" style="width: <?= $percent ?>%"></div>
                </div>
                <?php if ($fld > 0): ?>
                  <small class="text-danger fw-semibold d-block mt-1 font-monospace"><i class="bi bi-exclamation-circle me-1"></i><?= $fld ?> gagal</small>
                <?php endif; ?>
              </td>
              <td class="small font-monospace" style="color: var(--text-muted);"><?= htmlspecialchars($camp['created_at']) ?></td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <a href="campaigns.php?action=populate&id=<?= $camp['id'] ?>" class="btn btn-outline-warning" title="Generate Antrean">
                    <i class="bi bi-arrow-repeat"></i> Antrean
                  </a>
                  <a href="queue.php?campaign_id=<?= $camp['id'] ?>" class="btn btn-outline-primary" title="Blast">
                    <i class="bi bi-send"></i> Blast
                  </a>
                  <button type="button" class="btn btn-outline-secondary" onclick="editCampaign(<?= (int)$camp['id'] ?>)" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <a href="campaigns.php?action=delete&id=<?= $camp['id'] ?>" class="btn btn-outline-danger btn-confirm-delete" data-item="Kampanye ini beserta antreannya" title="Hapus">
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

<div class="modal fade" id="campaignModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <form method="POST" action="campaigns.php">
        <input type="hidden" name="id" id="camp_id" value="">
        <div class="modal-header">
          <h5 class="modal-title fw-bold" id="campModalTitle">Buat Kampanye Baru</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body row g-3 p-4">
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Judul Kampanye <span class="text-danger">*</span></label>
            <input type="text" name="title" id="camp_title" class="form-control" placeholder="Contoh: Promo Ramadhan 2026" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Subject Email <span class="text-danger">*</span></label>
            <input type="text" name="subject" id="camp_subject" class="form-control" placeholder="Penawaran Eksklusif Untuk {{nama}}!" required>
          </div>
          <div class="col-12">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
              <label class="form-label small fw-semibold mb-0">Isi Email (HTML) <span class="text-danger">*</span></label>
              <div class="d-flex flex-wrap gap-1">
                <span class="small me-1 align-self-center" style="color: var(--text-muted);">Sisip:</span>
                <span class="tag-pill" onclick="insertTag('{{nama}}')">+ {{nama}}</span>
                <span class="tag-pill" onclick="insertTag('{{email}}')">+ {{email}}</span>
                <span class="tag-pill" onclick="insertTag('{{unsubscribe_url}}')">+ {{unsubscribe_url}}</span>
              </div>
            </div>
            <textarea name="body_html" id="camp_body_html" class="form-control font-monospace" rows="12" style="font-size: 0.82rem;" placeholder="<p>Halo {{nama}},</p><p>Ini penawaran kami...</p><p><a href='{{unsubscribe_url}}'>Berhenti Langganan</a></p>" required></textarea>
            <small class="mt-2 d-block" style="color: var(--text-muted);">
              Variabel: <code>{{nama}}</code>, <code>{{email}}</code>, <code>{{unsubscribe_url}}</code>
            </small>
          </div>
        </div>
        <div class="modal-footer p-3">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary px-4">Simpan Kampanye</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
const campaignsData = <?= json_encode($campaigns, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

function resetCampaignForm() {
  document.getElementById('campModalTitle').innerText = 'Buat Kampanye Baru';
  document.getElementById('camp_id').value = '';
  document.getElementById('camp_title').value = '';
  document.getElementById('camp_subject').value = '';
  document.getElementById('camp_body_html').value = '';
}

function editCampaign(id) {
  const camp = campaignsData.find(c => Number(c.id) === Number(id));
  if (!camp) return;

  document.getElementById('campModalTitle').innerText = 'Edit Kampanye';
  document.getElementById('camp_id').value = camp.id;
  document.getElementById('camp_title').value = camp.title;
  document.getElementById('camp_subject').value = camp.subject;
  document.getElementById('camp_body_html').value = camp.body_html;

  var modal = new bootstrap.Modal(document.getElementById('campaignModal'));
  modal.show();
}

function insertTag(tag) {
  var textarea = document.getElementById('camp_body_html');
  var start = textarea.selectionStart;
  var end = textarea.selectionEnd;
  var text = textarea.value;
  textarea.value = text.substring(0, start) + tag + text.substring(end);
  textarea.focus();
  textarea.selectionStart = textarea.selectionEnd = start + tag.length;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
