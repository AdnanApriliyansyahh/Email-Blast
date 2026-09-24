<?php
declare(strict_types=1);

$pageTitle = 'Monitor Antrean & Live Blast';
$activeNav = 'queue';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../core/QueueManager.php';
require_once __DIR__ . '/../core/SmtpManager.php';

$campaignId = !empty($_GET['campaign_id']) ? (int)$_GET['campaign_id'] : null;
SmtpManager::resetDailyCountersIfNeeded();
QueueManager::reactivateExhaustedItems();
$campaigns = QueueManager::getAllCampaigns();
$stats = QueueManager::getQueueStats($campaignId);
$pendingTotal = (int)$stats['pending'] + (int)$stats['exhausted'];
$activeCampaign = $campaignId ? QueueManager::getCampaign($campaignId) : null;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div>
    <h5 class="fw-bold mb-1" style="color: var(--text-heading);">Live Blast Console</h5>
    <p class="small mb-0" style="color: var(--text-muted);">Mesin pengiriman via AJAX browser atau cPanel Cron.</p>
  </div>
  <div class="d-flex align-items-center gap-2">
    <label class="small fw-semibold d-none d-sm-inline" style="color: var(--text-muted);">Kampanye:</label>
    <select class="form-select form-select-sm" style="min-width: 220px;" onchange="window.location.href = 'queue.php?campaign_id=' + this.value">
      <option value="">-- Seluruh Kampanye --</option>
      <?php foreach ($campaigns as $c): ?>
        <option value="<?= $c['id'] ?>" <?= $campaignId === (int)$c['id'] ? 'selected' : '' ?>>
          <?= htmlspecialchars($c['title']) ?> (<?= $c['sent_count'] ?>/<?= $c['total_recipients'] ?>)
        </option>
      <?php endforeach; ?>
    </select>
  </div>
</div>

<div class="card card-pro p-3 p-md-4 mb-4">
  <div class="row align-items-center g-3 mb-4">
    <div class="col-lg-7">
      <div class="d-flex align-items-center gap-2 mb-1">
        <h6 class="fw-bold mb-0" style="color: var(--text-heading);">
          <?php if ($activeCampaign): ?>
            Target: <span style="color: var(--primary);"><?= htmlspecialchars($activeCampaign['title']) ?></span>
          <?php else: ?>
            Target: <span style="color: var(--text-secondary);">Seluruh Kampanye</span>
          <?php endif; ?>
        </h6>
        <span id="blastStatusBadge" class="badge bg-secondary">Standby</span>
      </div>
      <p class="small mb-0" style="color: var(--text-muted);">
        Klik <strong>Mulai Blast</strong> untuk mengirim dengan auto-rotation multi-SMTP.
      </p>
    </div>
    <div class="col-lg-5 text-lg-end d-flex flex-wrap justify-content-lg-end gap-2">
      <button id="btnStartBlast" class="btn btn-primary px-4 fw-semibold">
        <i class="bi bi-play-fill me-1"></i> Mulai Blast
      </button>
      <button id="btnPauseBlast" class="btn btn-warning px-3 fw-semibold text-dark" style="display: none;">
        <i class="bi bi-pause-fill me-1"></i> Jeda
      </button>
      <button id="btnStopBlast" class="btn btn-outline-danger px-3 fw-semibold" style="display: none;">
        <i class="bi bi-stop-fill me-1"></i> Stop
      </button>
    </div>
  </div>

  <div class="mb-4">
    <div class="d-flex justify-content-between align-items-center small fw-semibold mb-2">
      <span style="color: var(--text-secondary);">Kemajuan Pengiriman</span>
      <div>
        <span style="color: var(--text-muted);" class="me-2" id="blastEtaText">ETA: --</span>
        <span class="badge fs-6 px-2 py-1 font-monospace" style="background: var(--primary);" id="blastPercentText">0%</span>
      </div>
    </div>
    <div class="progress" style="height: 14px;">
      <div id="blastProgressBar" class="progress-bar progress-bar-animated-custom" role="progressbar" style="width: 0%; background-color: var(--primary);"></div>
    </div>
  </div>

  <div class="row g-2 g-md-3">
    <div class="col-6 col-md-3">
      <div class="metric-box">
        <small class="d-block text-uppercase fw-bold" style="font-size: 0.65rem; color: var(--text-muted);">Total</small>
        <span class="fs-4 fw-bold font-monospace" style="color: var(--text-heading);" id="statTotal"><?= number_format((int)$stats['total']) ?></span>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="metric-box">
        <small class="d-block text-uppercase fw-bold" style="font-size: 0.65rem; color: var(--text-muted);">Pending</small>
        <span class="fs-4 fw-bold font-monospace text-warning" id="statPending"><?= number_format($pendingTotal) ?></span>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="metric-box">
        <small class="d-block text-uppercase fw-bold" style="font-size: 0.65rem; color: var(--text-muted);">Terkirim</small>
        <span class="fs-4 fw-bold font-monospace text-success" id="statSent"><?= number_format((int)$stats['sent']) ?></span>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="metric-box">
        <small class="d-block text-uppercase fw-bold" style="font-size: 0.65rem; color: var(--text-muted);">Gagal</small>
        <span class="fs-4 fw-bold font-monospace text-danger" id="statFailed"><?= number_format((int)$stats['failed']) ?></span>
      </div>
    </div>
  </div>
</div>

<div class="terminal-card">
  <div class="terminal-header flex-wrap gap-2">
    <div class="d-flex align-items-center gap-2">
      <div class="terminal-dots">
        <div class="terminal-dot terminal-dot-red"></div>
        <div class="terminal-dot terminal-dot-yellow"></div>
        <div class="terminal-dot terminal-dot-green"></div>
      </div>
      <span class="small font-monospace text-white-50 fw-semibold d-none d-sm-inline">Live Worker Output</span>
      <span class="small font-monospace text-white-50 fw-semibold d-inline d-sm-none">Worker</span>
    </div>
    <div class="d-flex align-items-center gap-2 ms-auto">
      <div class="btn-group btn-group-sm">
        <button class="btn btn-dark text-white-50 py-0 px-2 active" id="filterAll" style="font-size: 0.72rem;">Semua</button>
        <button class="btn btn-dark text-white-50 py-0 px-2" id="filterSuccess" style="font-size: 0.72rem;">Sukses</button>
        <button class="btn btn-dark text-white-50 py-0 px-2" id="filterError" style="font-size: 0.72rem;">Gagal</button>
      </div>
      <button class="btn btn-sm btn-dark text-white-50 py-0 px-2" id="btnCopyLog" title="Salin Log" style="font-size: 0.72rem;">
        <i class="bi bi-clipboard"></i>
      </button>
      <button class="btn btn-sm btn-dark text-white-50 py-0 px-2" id="btnClearLog" title="Bersihkan Log" style="font-size: 0.72rem;">
        <i class="bi bi-trash"></i>
      </button>
    </div>
  </div>
  <div class="terminal-box" id="blastLogBox">
    <div class="log-line log-info">
      <span class="log-time">[Ready]</span>
      <span class="badge bg-secondary log-badge">INIT</span>
      <span>Terminal siap. Klik "Mulai Blast" untuk memulai pengiriman.</span>
    </div>
  </div>
</div>

<script>
window.BLAST_CONFIG = {
  campaignId: <?= $campaignId ? $campaignId : 'null' ?>,
  batchSize: <?= (int)getSetting('global_batch_size', '15') ?>,
  delayMs: <?= (int)getSetting('batch_delay_seconds', '2') * 1000 ?>,
  initialPending: <?= $pendingTotal ?>,
  initialSent: <?= (int)$stats['sent'] ?>,
  initialFailed: <?= (int)$stats['failed'] ?>,
  initialTotal: <?= (int)$stats['total'] ?>
};
</script>
<script src="assets/js/blast-runner.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
