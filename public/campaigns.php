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
$subStats = SubscriberManager::getStats();

$totalCampaigns = count($campaigns);
$activeCampaignsCount = 0;
$completedCampaignsCount = 0;
$totalSentAcrossCampaigns = 0;

foreach ($campaigns as $c) {
    $totalSentAcrossCampaigns += (int)$c['sent_count'];
    if ($c['status'] === 'completed') {
        $completedCampaignsCount++;
    } elseif (in_array($c['status'], ['processing', 'queued', 'paused'], true)) {
        $activeCampaignsCount++;
    }
}
?>

<div class="page-header-bar">
  <div>
    <h5 class="page-title-heading">Manajemen Kampanye</h5>
    <p class="small mb-0" style="color: var(--text-muted);">Rancang template HTML dengan dukungan merge tags, pratinjau langsung, dan distribusi ke antrean.</p>
  </div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#campaignModal" onclick="resetCampaignForm()">
    <i class="bi bi-plus-lg me-1"></i> Kampanye Baru
  </button>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card accent-blue h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Total Kampanye</span>
          <div class="stat-value-sm"><?= number_format($totalCampaigns) ?></div>
        </div>
        <div class="stat-icon stat-icon-blue"><i class="bi bi-megaphone-fill"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card accent-amber h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Aktif / Antrean</span>
          <div class="stat-value-sm text-warning"><?= number_format($activeCampaignsCount) ?></div>
        </div>
        <div class="stat-icon stat-icon-amber"><i class="bi bi-hourglass-split"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card accent-emerald h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Kampanye Selesai</span>
          <div class="stat-value-sm text-success"><?= number_format($completedCampaignsCount) ?></div>
        </div>
        <div class="stat-icon stat-icon-emerald"><i class="bi bi-check2-circle"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card accent-sky h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Target Kontak Aktif</span>
          <div class="stat-value-sm text-info"><?= number_format((int)$subStats['active']) ?></div>
        </div>
        <div class="stat-icon stat-icon-sky"><i class="bi bi-people-fill"></i></div>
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
          <th>Nama Kampanye &amp; Subject</th>
          <th>Status</th>
          <th>Realisasi Pengiriman</th>
          <th>Dibuat Pada</th>
          <th class="text-end">Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($campaigns)): ?>
          <tr>
            <td colspan="5" class="text-center py-5" style="color: var(--text-muted);">
              <i class="bi bi-megaphone fs-1 d-block mb-2"></i>
              <div class="fw-bold mb-1" style="color: var(--text-heading);">Belum Ada Kampanye Email</div>
              <p class="small mb-3">Klik tombol <strong>Kampanye Baru</strong> di kanan atas untuk membuat pesan blast pertama Anda.</p>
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
                <small class="text-truncate d-block" style="max-width: 310px; color: var(--text-muted);">
                  <i class="bi bi-envelope-paper me-1" style="color: var(--primary);"></i><?= htmlspecialchars($camp['subject']) ?>
                </small>
              </td>
              <td>
                <?php if ($camp['status'] === 'completed'): ?>
                  <span class="badge badge-active">Selesai</span>
                <?php elseif ($camp['status'] === 'processing'): ?>
                  <span class="badge badge-warning-custom"><i class="bi bi-arrow-repeat"></i>Proses</span>
                <?php elseif ($camp['status'] === 'queued'): ?>
                  <span class="badge badge-info-custom"><i class="bi bi-layers-fill"></i>Queued</span>
                <?php elseif ($camp['status'] === 'paused'): ?>
                  <span class="badge badge-warning-custom"><i class="bi bi-pause-circle-fill"></i>Dijeda</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Draft</span>
                <?php endif; ?>
              </td>
              <td style="min-width: 175px;">
                <div class="d-flex justify-content-between small font-monospace fw-semibold mb-1" style="font-size: 0.74rem;">
                  <span><?= number_format($snt) ?> / <?= number_format($tot) ?></span>
                  <span><?= $percent ?>%</span>
                </div>
                <div class="progress" style="height: 6px;">
                  <div class="progress-bar bg-success" style="width: <?= $percent ?>%"></div>
                </div>
                <?php if ($fld > 0): ?>
                  <small class="text-danger fw-semibold d-block mt-1 font-monospace" style="font-size: 0.7rem;">
                    <i class="bi bi-exclamation-circle me-1"></i><?= number_format($fld) ?> gagal
                  </small>
                <?php endif; ?>
              </td>
              <td class="small font-monospace" style="color: var(--text-muted);"><?= htmlspecialchars($camp['created_at']) ?></td>
              <td class="text-end">
                <div class="btn-group btn-group-sm">
                  <a href="campaigns.php?action=populate&id=<?= $camp['id'] ?>" class="btn btn-outline-warning" title="Generate / Populate Ulang Antrean dari Kontak Aktif">
                    <i class="bi bi-arrow-repeat"></i> Antrean
                  </a>
                  <a href="queue.php?campaign_id=<?= $camp['id'] ?>" class="btn btn-outline-primary" title="Buka di Live Blast Console">
                    <i class="bi bi-send-fill"></i> Blast
                  </a>
                  <button type="button" class="btn btn-outline-secondary" onclick="editCampaign(<?= (int)$camp['id'] ?>)" title="Edit Kampanye">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <a href="campaigns.php?action=delete&id=<?= $camp['id'] ?>" class="btn btn-outline-danger btn-confirm-delete" data-item="Kampanye ini beserta seluruh antreannya" title="Hapus Kampanye">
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
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="campaigns.php">
        <input type="hidden" name="id" id="camp_id" value="">
        <div class="modal-header">
          <div>
            <h5 class="modal-title fw-bold mb-0" id="campModalTitle">Buat Kampanye Baru</h5>
            <small style="color: var(--text-muted);">Gunakan editor HTML dan cek hasil render di panel Live Preview.</small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-4">
          <div class="row g-3 mb-3">
            <div class="col-md-5">
              <label class="form-label small fw-semibold">Judul Internal Kampanye <span class="text-danger">*</span></label>
              <input type="text" name="title" id="camp_title" class="form-control" placeholder="Contoh: Newsletter Promo Akhir Tahun" required>
            </div>
            <div class="col-md-7">
              <label class="form-label small fw-semibold">Subject Email Penerima <span class="text-danger">*</span></label>
              <input type="text" name="subject" id="camp_subject" class="form-control" placeholder="Penawaran Spesial Untuk {{nama}}!" required oninput="updateLivePreview()">
            </div>
          </div>

          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <label class="form-label small fw-semibold mb-0">Editor Kode HTML &amp; Pratinjau Langsung <span class="text-danger">*</span></label>
            <div class="d-flex flex-wrap align-items-center gap-1">
              <span class="small me-1" style="color: var(--text-muted);">Sisipkan Merge Tag:</span>
              <span class="tag-pill" onclick="insertTag('{{nama}}')"><i class="bi bi-plus"></i>{{nama}}</span>
              <span class="tag-pill" onclick="insertTag('{{email}}')"><i class="bi bi-plus"></i>{{email}}</span>
              <span class="tag-pill" onclick="insertTag('{{unsubscribe_url}}')"><i class="bi bi-plus"></i>{{unsubscribe_url}}</span>
            </div>
          </div>

          <div class="row g-3">
            <div class="col-lg-6">
              <textarea name="body_html" id="camp_body_html" class="form-control font-monospace" style="height: 360px; font-size: 0.8rem;" placeholder="<div style='font-family:sans-serif;padding:20px;'><h2>Halo {{nama}},</h2><p>Terima kasih telah bergabung...</p><hr><p style='font-size:12px;color:#666;'><a href='{{unsubscribe_url}}'>Berhenti Berlangganan</a></p></div>" required oninput="updateLivePreview()"></textarea>
            </div>
            <div class="col-lg-6">
              <div class="email-preview-container">
                <div class="email-preview-toolbar">
                  <div class="text-truncate me-2">
                    <span class="fw-bold" style="color: var(--text-secondary);"><i class="bi bi-eye-fill me-1" style="color: var(--primary);"></i>Preview:</span>
                    <span id="previewSubjectLine" style="color: var(--text-muted);">Subject email...</span>
                  </div>
                  <div class="btn-group btn-group-sm flex-shrink-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 active" id="btnPrevDesktop" onclick="setPreviewMode('desktop')" title="Tampilan Desktop">
                      <i class="bi bi-laptop"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="btnPrevMobile" onclick="setPreviewMode('mobile')" title="Tampilan Mobile (375px)">
                      <i class="bi bi-phone"></i>
                    </button>
                  </div>
                </div>
                <div class="email-preview-stage">
                  <iframe id="emailPreviewFrame" class="email-preview-iframe" sandbox="allow-same-origin" title="Live HTML Email Preview"></iframe>
                </div>
              </div>
            </div>
          </div>
          <small class="mt-2 d-block" style="color: var(--text-muted);">
            <i class="bi bi-info-circle me-1"></i>Pratinjau menggunakan data simulasi: <code>{{nama}} &rarr; Budi Santoso</code>, <code>{{email}} &rarr; budi@perusahaan.co.id</code>.
          </small>
        </div>
        <div class="modal-footer p-3">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check2-circle me-1"></i>Simpan Kampanye</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
const campaignsData = <?= json_encode($campaigns, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

function applySampleMergeTags(str) {
  if (!str) return '';
  return str
    .replace(/\{\{\s*nama\s*\}\}/gi, 'Budi Santoso')
    .replace(/\{\{\s*name\s*\}\}/gi, 'Budi Santoso')
    .replace(/\{\{\s*email\s*\}\}/gi, 'budi@perusahaan.co.id')
    .replace(/\{\{\s*unsubscribe_url\s*\}\}/gi, '#unsubscribe-preview');
}

function updateLivePreview() {
  var subjInput = document.getElementById('camp_subject');
  var bodyInput = document.getElementById('camp_body_html');
  var subjLabel = document.getElementById('previewSubjectLine');
  var frame = document.getElementById('emailPreviewFrame');

  if (subjLabel && subjInput) {
    var renderedSubj = applySampleMergeTags(subjInput.value.trim());
    subjLabel.textContent = renderedSubj || '(Belum ada subject)';
  }

  if (frame && bodyInput) {
    var rawHtml = bodyInput.value;
    var renderedHtml = applySampleMergeTags(rawHtml);
    if (!renderedHtml.trim()) {
      renderedHtml = '<div style="font-family:system-ui,sans-serif;color:#94a3b8;text-align:center;padding:60px 20px;font-size:13px;">Ketik kode HTML di panel kiri untuk melihat pratinjau email secara langsung.</div>';
    }
    frame.srcdoc = renderedHtml;
  }
}

function setPreviewMode(mode) {
  var frame = document.getElementById('emailPreviewFrame');
  var btnDesk = document.getElementById('btnPrevDesktop');
  var btnMob = document.getElementById('btnPrevMobile');
  if (!frame) return;

  if (mode === 'mobile') {
    frame.classList.add('preview-mobile');
    if (btnMob) btnMob.classList.add('active');
    if (btnDesk) btnDesk.classList.remove('active');
  } else {
    frame.classList.remove('preview-mobile');
    if (btnDesk) btnDesk.classList.add('active');
    if (btnMob) btnMob.classList.remove('active');
  }
}

function resetCampaignForm() {
  document.getElementById('campModalTitle').innerText = 'Buat Kampanye Baru';
  document.getElementById('camp_id').value = '';
  document.getElementById('camp_title').value = '';
  document.getElementById('camp_subject').value = '';
  document.getElementById('camp_body_html').value = '';
  updateLivePreview();
}

function editCampaign(id) {
  const camp = campaignsData.find(c => Number(c.id) === Number(id));
  if (!camp) return;

  document.getElementById('campModalTitle').innerText = 'Edit Kampanye';
  document.getElementById('camp_id').value = camp.id;
  document.getElementById('camp_title').value = camp.title;
  document.getElementById('camp_subject').value = camp.subject;
  document.getElementById('camp_body_html').value = camp.body_html;
  updateLivePreview();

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
  updateLivePreview();
}

document.addEventListener('DOMContentLoaded', updateLivePreview);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
