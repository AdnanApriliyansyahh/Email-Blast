<?php
declare(strict_types=1);

$pageTitle = 'Kampanye WhatsApp';
$activeNav = 'wa_campaigns';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../core/WaQueueManager.php';
require_once __DIR__ . '/../core/SubscriberManager.php';

$message = '';
$error = '';

if (isset($_GET['action']) && $_GET['action'] === 'delete' && !empty($_GET['id'])) {
    if (WaQueueManager::deleteCampaign((int)$_GET['id'])) {
        $message = 'Kampanye WhatsApp berhasil dihapus.';
    } else {
        $error = 'Gagal menghapus kampanye WhatsApp.';
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'populate' && !empty($_GET['id'])) {
    try {
        $count = WaQueueManager::populateQueue((int)$_GET['id']);
        $message = "Berhasil membuat antrean sebanyak {$count} kontak WhatsApp aktif!";
    } catch (Throwable $e) {
        $error = "Gagal membuat antrean: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    $title = trim($_POST['title'] ?? '');
    $messageText = $_POST['message_text'] ?? '';
    $mediaType = $_POST['media_type'] ?? 'none';
    $mediaUrl = trim($_POST['media_url'] ?? '');

    if (empty($title) || empty(trim($messageText))) {
        $error = 'Judul kampanye dan teks pesan WhatsApp wajib diisi.';
    } elseif ($mediaType !== 'none' && empty($mediaUrl)) {
        $error = 'URL Gambar / Dokumen wajib diisi jika Anda memilih tipe lampiran media.';
    } else {
        try {
            $payload = [
                'title' => $title,
                'message_text' => $messageText,
                'media_type' => $mediaType,
                'media_url' => $mediaUrl,
                'media_caption' => ''
            ];
            if ($id) {
                WaQueueManager::updateCampaign($id, $payload);
                $message = 'Kampanye WhatsApp berhasil diperbarui.';
            } else {
                WaQueueManager::createCampaign($payload);
                $message = 'Kampanye WhatsApp baru berhasil dibuat.';
            }
        } catch (Throwable $e) {
            $error = 'Gagal menyimpan kampanye WA: ' . $e->getMessage();
        }
    }
}

$campaigns = WaQueueManager::getAllCampaigns();
$subStats = SubscriberManager::getStats();

$totalCampaigns = count($campaigns);
$activeCampaignsCount = 0;
$completedCampaignsCount = 0;

foreach ($campaigns as $c) {
    if ($c['status'] === 'completed') {
        $completedCampaignsCount++;
    } elseif (in_array($c['status'], ['processing', 'queued', 'paused'], true)) {
        $activeCampaignsCount++;
    }
}
?>

<div class="page-header-bar">
  <div>
    <h5 class="page-title-heading"><i class="bi bi-whatsapp text-success me-2"></i>Manajemen Kampanye WhatsApp</h5>
    <p class="small mb-0" style="color: var(--text-muted);">Rancang pesan blast WhatsApp dengan dukungan Spintax anti-banned, lampiran gambar/PDF, dan pratinjau chat langsung.</p>
  </div>
  <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#waCampaignModal" onclick="resetWaCampaignForm()">
    <i class="bi bi-plus-lg me-1"></i> Kampanye WA Baru
  </button>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card accent-emerald h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Total Kampanye WA</span>
          <div class="stat-value-sm"><?= number_format($totalCampaigns) ?></div>
        </div>
        <div class="stat-icon stat-icon-emerald"><i class="bi bi-whatsapp"></i></div>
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
    <div class="card card-pro stat-card accent-blue h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Kampanye Selesai</span>
          <div class="stat-value-sm text-success"><?= number_format($completedCampaignsCount) ?></div>
        </div>
        <div class="stat-icon stat-icon-blue"><i class="bi bi-check2-all"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="card card-pro stat-card accent-sky h-100 py-3">
      <div class="d-flex justify-content-between align-items-center">
        <div>
          <span class="stat-label d-block mb-1">Target Nomor WA Aktif</span>
          <div class="stat-value-sm text-info"><?= number_format((int)($subStats['active_phone'] ?? 0)) ?></div>
        </div>
        <div class="stat-icon stat-icon-sky"><i class="bi bi-telephone-outbound-fill"></i></div>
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
          <th>Nama Kampanye &amp; Cuplikan Pesan</th>
          <th>Tipe Konten</th>
          <th>Status</th>
          <th>Realisasi Pengiriman</th>
          <th>Dibuat Pada</th>
          <th class="text-end">Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($campaigns)): ?>
          <tr>
            <td colspan="6" class="text-center py-5" style="color: var(--text-muted);">
              <i class="bi bi-whatsapp fs-1 d-block mb-2 text-success"></i>
              <div class="fw-bold mb-1" style="color: var(--text-heading);">Belum Ada Kampanye WhatsApp</div>
              <p class="small mb-3">Klik tombol <strong>Kampanye WA Baru</strong> di kanan atas untuk membuat pesan WhatsApp blast pertama Anda.</p>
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
                  <i class="bi bi-chat-dots me-1 text-success"></i><?= htmlspecialchars(mb_substr($camp['message_text'], 0, 90)) ?>
                </small>
              </td>
              <td>
                <?php if ($camp['media_type'] === 'image'): ?>
                  <span class="badge badge-info-custom"><i class="bi bi-image me-1"></i>Gambar + Caption</span>
                <?php elseif ($camp['media_type'] === 'document'): ?>
                  <span class="badge badge-primary-custom"><i class="bi bi-file-earmark-pdf me-1"></i>Dokumen / PDF</span>
                <?php else: ?>
                  <span class="badge bg-secondary"><i class="bi bi-chat-left-text me-1"></i>Teks + Spintax</span>
                <?php endif; ?>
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
                  <a href="wa_campaigns.php?action=populate&id=<?= $camp['id'] ?>" class="btn btn-outline-warning" title="Generate Antrean dari Kontak WA Aktif">
                    <i class="bi bi-arrow-repeat"></i> Antrean
                  </a>
                  <a href="wa_queue.php?campaign_id=<?= $camp['id'] ?>" class="btn btn-outline-success" title="Buka di Live WA Blast Console">
                    <i class="bi bi-whatsapp"></i> Blast
                  </a>
                  <button type="button" class="btn btn-outline-secondary" onclick="editWaCampaign(<?= (int)$camp['id'] ?>)" title="Edit Kampanye WA">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <a href="wa_campaigns.php?action=delete&id=<?= $camp['id'] ?>" class="btn btn-outline-danger btn-confirm-delete" data-item="Kampanye WhatsApp ini beserta seluruh antreannya" title="Hapus Kampanye">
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

<div class="modal fade" id="waCampaignModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="wa_campaigns.php">
        <input type="hidden" name="id" id="wac_id" value="">
        <div class="modal-header">
          <div>
            <h5 class="modal-title fw-bold mb-0" id="wacModalTitle">Buat Kampanye WhatsApp Baru</h5>
            <small style="color: var(--text-muted);">Gunakan format WhatsApp (*tebal*, _miring_), variabel kontak, dan Spintax <code>{Halo|Hai|Selamat Pagi}</code> anti-banned.</small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-4">
          <div class="row g-3 mb-3">
            <div class="col-md-5">
              <label class="form-label small fw-semibold">Judul Internal Kampanye <span class="text-danger">*</span></label>
              <input type="text" name="title" id="wac_title" class="form-control" placeholder="Contoh: Promo Flash Sale WA Oktober" required>
            </div>
            <div class="col-md-3">
              <label class="form-label small fw-semibold">Tipe Lampiran Media</label>
              <select name="media_type" id="wac_media_type" class="form-select" onchange="toggleMediaUrlField()">
                <option value="none">Tanpa Lampiran (Teks Saja)</option>
                <option value="image">Gambar / Brosur (JPG/PNG)</option>
                <option value="document">Dokumen / Katalog (PDF)</option>
              </select>
            </div>
            <div class="col-md-4" id="wacMediaUrlWrap" style="display: none;">
              <label class="form-label small fw-semibold">URL Publik Gambar / File PDF <span class="text-danger">*</span></label>
              <input type="url" name="media_url" id="wac_media_url" class="form-control font-monospace" placeholder="https://domain.com/brosur.jpg" oninput="updateWaPreview()">
            </div>
          </div>

          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <label class="form-label small fw-semibold mb-0">Editor Pesan WhatsApp &amp; Pratinjau Bubble Chat <span class="text-danger">*</span></label>
            <div class="d-flex flex-wrap align-items-center gap-1">
              <span class="small me-1" style="color: var(--text-muted);">Sisipkan Cepat:</span>
              <span class="tag-pill" onclick="insertWaTag('{{nama}}')"><i class="bi bi-plus"></i>{{nama}}</span>
              <span class="tag-pill" onclick="insertWaTag('{{phone}}')"><i class="bi bi-plus"></i>{{phone}}</span>
              <span class="tag-pill" onclick="insertWaTag('{{unsubscribe_url}}')"><i class="bi bi-plus"></i>{{unsubscribe_url}}</span>
              <span class="tag-pill" onclick="insertWaTag('{Halo|Hai|Selamat Pagi}')"><i class="bi bi-shuffle me-1"></i>Spintax Sapaan</span>
              <span class="tag-pill" onclick="insertWaTag('*Teks Tebal*')"><i class="bi bi-type-bold"></i>Bold</span>
              <span class="tag-pill" onclick="insertWaTag('_Teks Miring_')"><i class="bi bi-type-italic"></i>Italic</span>
            </div>
          </div>

          <div class="row g-3">
            <div class="col-lg-6">
              <textarea name="message_text" id="wac_message_text" class="form-control font-monospace" style="height: 330px; font-size: 0.84rem;" placeholder="{Halo|Hai|Selamat Pagi} Kak *{{nama}}* 👋&#10;&#10;Kami punya penawaran spesial untuk nomor Anda ({{phone}}).&#10;&#10;Dapatkan diskon *50%* khusus {hari ini|minggu ini}!&#10;&#10;_Balas pesan ini atau klik:_&#10;{{unsubscribe_url}}" required oninput="updateWaPreview()"></textarea>
            </div>
            <div class="col-lg-6">
              <div class="p-3 rounded-3 h-100 d-flex flex-column justify-content-between" style="background: #0b141a; border: 1px solid #1f2c34; min-height: 330px;">
                <div>
                  <div class="d-flex align-items-center justify-content-between pb-2 mb-3 border-bottom border-secondary border-opacity-25">
                    <div class="d-flex align-items-center gap-2">
                      <div class="rounded-circle bg-success d-flex align-items-center justify-content-center text-white fw-bold" style="width: 32px; height: 32px;">
                        <i class="bi bi-whatsapp"></i>
                      </div>
                      <div>
                        <div class="text-white fw-bold small">Simulasi Penerima: Budi Santoso</div>
                        <div class="text-white-50 font-monospace" style="font-size: 0.68rem;">+62 812-3456-7890 &middot; Online</div>
                      </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" onclick="updateWaPreview()" title="Acak Ulang Variasi Spintax">
                      <i class="bi bi-shuffle me-1"></i>Acak Spintax
                    </button>
                  </div>

                  <div class="p-3 rounded-3 text-white" style="background: #005c4b; max-width: 92%; margin-left: auto; box-shadow: 0 2px 6px rgba(0,0,0,0.3); font-size: 0.86rem; line-height: 1.45;">
                    <div id="waPreviewMediaBox" class="mb-2 rounded-2 overflow-hidden" style="display: none; background: rgba(0,0,0,0.25);"></div>
                    <div id="waPreviewBubbleText" style="white-space: pre-wrap; word-break: break-word;">Ketik pesan di sebelah kiri...</div>
                    <div class="text-end text-white-50 mt-1" style="font-size: 0.68rem;">
                      <?= date('H:i') ?> <i class="bi bi-check2-all text-info ms-1"></i>
                    </div>
                  </div>
                </div>

                <div class="small text-white-50 mt-3 pt-2 border-top border-secondary border-opacity-25" style="font-size: 0.72rem;">
                  <i class="bi bi-shield-check text-success me-1"></i><strong>Tips Anti-Banned:</strong> Gunakan minimal 2–3 blok Spintax <code>{kata 1|kata 2}</code> agar setiap penerima mendapatkan variasi pesan unik.
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer p-3">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success px-4"><i class="bi bi-check2-circle me-1"></i>Simpan Kampanye WA</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
const waCampaignsData = <?= json_encode($campaigns, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

function toggleMediaUrlField() {
  var mType = document.getElementById('wac_media_type').value;
  var wrap = document.getElementById('wacMediaUrlWrap');
  var urlInput = document.getElementById('wac_media_url');
  if (mType === 'none') {
    wrap.style.display = 'none';
    urlInput.required = false;
  } else {
    wrap.style.display = 'block';
    urlInput.required = true;
  }
  updateWaPreview();
}

function resolveSpintaxSample(text) {
  var pattern = /\{([^{}]+)\}/;
  var safety = 0;
  while (pattern.test(text) && safety < 25) {
    text = text.replace(pattern, function(match, group) {
      var opts = group.split('|');
      return opts[Math.floor(Math.random() * opts.length)];
    });
    safety++;
  }
  return text;
}

function formatWhatsAppHtml(str) {
  if (!str) return '';
  var escaped = str
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');

  escaped = escaped
    .replace(/\*([^*\n]+)\*/g, '<strong>$1</strong>')
    .replace(/_([^_\n]+)_/g, '<em>$1</em>')
    .replace(/~([^~\n]+)~/g, '<del>$1</del>');

  return escaped;
}

function updateWaPreview() {
  var msgInput = document.getElementById('wac_message_text');
  var bubble = document.getElementById('waPreviewBubbleText');
  var mediaBox = document.getElementById('waPreviewMediaBox');
  var mType = document.getElementById('wac_media_type').value;
  var mUrl = document.getElementById('wac_media_url').value.trim();

  if (mediaBox) {
    if (mType === 'image' && mUrl) {
      mediaBox.style.display = 'block';
      mediaBox.innerHTML = '<div class="p-2 text-center small text-white-50"><i class="bi bi-image fs-4 d-block text-info"></i>Lampiran Gambar:<br><code class="text-white" style="font-size:0.7rem;">' + mUrl.replace(/</g, '&lt;') + '</code></div>';
    } else if (mType === 'document' && mUrl) {
      mediaBox.style.display = 'block';
      mediaBox.innerHTML = '<div class="p-2 d-flex align-items-center gap-2 small"><i class="bi bi-file-earmark-pdf-fill fs-4 text-warning"></i><div class="text-truncate"><strong>Lampiran Dokumen</strong><br><span class="text-white-50" style="font-size:0.7rem;">' + mUrl.replace(/</g, '&lt;') + '</span></div></div>';
    } else {
      mediaBox.style.display = 'none';
      mediaBox.innerHTML = '';
    }
  }

  if (bubble && msgInput) {
    var raw = msgInput.value;
    if (!raw.trim()) {
      bubble.innerHTML = '<span class="text-white-50">Ketik teks pesan WhatsApp di panel kiri untuk melihat pratinjau...</span>';
      return;
    }

    var merged = raw
      .replace(/\{\{\s*nama\s*\}\}/gi, 'Budi Santoso')
      .replace(/\{\{\s*name\s*\}\}/gi, 'Budi Santoso')
      .replace(/\{\{\s*phone\s*\}\}/gi, '6281234567890')
      .replace(/\{\{\s*whatsapp\s*\}\}/gi, '6281234567890')
      .replace(/\{\{\s*email\s*\}\}/gi, 'budi@perusahaan.co.id')
      .replace(/\{\{\s*unsubscribe_url\s*\}\}/gi, 'https://domain.com/unsubscribe.php?token=sample123');

    var spun = resolveSpintaxSample(merged);
    bubble.innerHTML = formatWhatsAppHtml(spun);
  }
}

function resetWaCampaignForm() {
  document.getElementById('wacModalTitle').innerText = 'Buat Kampanye WhatsApp Baru';
  document.getElementById('wac_id').value = '';
  document.getElementById('wac_title').value = '';
  document.getElementById('wac_media_type').value = 'none';
  document.getElementById('wac_media_url').value = '';
  document.getElementById('wac_message_text').value = '';
  toggleMediaUrlField();
}

function editWaCampaign(id) {
  const camp = waCampaignsData.find(c => Number(c.id) === Number(id));
  if (!camp) return;

  document.getElementById('wacModalTitle').innerText = 'Edit Kampanye WhatsApp';
  document.getElementById('wac_id').value = camp.id;
  document.getElementById('wac_title').value = camp.title;
  document.getElementById('wac_media_type').value = camp.media_type || 'none';
  document.getElementById('wac_media_url').value = camp.media_url || '';
  document.getElementById('wac_message_text').value = camp.message_text || '';
  toggleMediaUrlField();

  var modal = new bootstrap.Modal(document.getElementById('waCampaignModal'));
  modal.show();
}

function insertWaTag(tag) {
  var textarea = document.getElementById('wac_message_text');
  var start = textarea.selectionStart;
  var end = textarea.selectionEnd;
  var text = textarea.value;
  textarea.value = text.substring(0, start) + tag + text.substring(end);
  textarea.focus();
  textarea.selectionStart = textarea.selectionEnd = start + tag.length;
  updateWaPreview();
}

document.addEventListener('DOMContentLoaded', updateWaPreview);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
