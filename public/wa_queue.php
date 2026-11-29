<?php
declare(strict_types=1);

$pageTitle = 'Monitor Antrean & Live WhatsApp Blast';
$activeNav = 'wa_queue';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../core/WaQueueManager.php';
require_once __DIR__ . '/../core/WaGatewayManager.php';

$campaignId = !empty($_GET['campaign_id']) ? (int)$_GET['campaign_id'] : null;
WaGatewayManager::resetDailyCountersIfNeeded();
WaQueueManager::reactivateExhaustedItems();
$campaigns = WaQueueManager::getAllCampaigns();
$stats = WaQueueManager::getQueueStats($campaignId);
$waStats = WaGatewayManager::getStatsSummary();
$pendingTotal = (int)$stats['pending'] + (int)$stats['exhausted'];
$activeCampaign = $campaignId ? WaQueueManager::getCampaign($campaignId) : null;

$batchSize = (int)getSetting('wa_batch_size', '5');
$minDelaySec = (int)getSetting('wa_min_delay_seconds', '4');
$maxDelaySec = max($minDelaySec, (int)getSetting('wa_max_delay_seconds', '9'));
$remainingDailyQuota = max(0, (int)$waStats['total_daily_limit'] - (int)$waStats['total_sent_today']);
?>

<div class="page-header-bar">
  <div>
    <h5 class="page-title-heading"><i class="bi bi-whatsapp text-success me-2"></i>Live WhatsApp Blast Telemetry Console</h5>
    <p class="small mb-0" style="color: var(--text-muted);">Eksekutor pesan WhatsApp real-time dengan rotasi multi-gateway, Spintax, dan jeda acak anti-banned.</p>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <span class="badge badge-active font-monospace py-2 px-3">
      <i class="bi bi-whatsapp me-1"></i>Sisa Kuota WA Hari Ini: <?= number_format($remainingDailyQuota) ?>
    </span>
    <div class="d-flex align-items-center gap-2">
      <label class="small fw-semibold d-none d-sm-inline" style="color: var(--text-muted);">Filter Kampanye WA:</label>
      <select class="form-select form-select-sm" style="min-width: 230px;" onchange="window.location.href = 'wa_queue.php?campaign_id=' + this.value">
        <option value="">-- Seluruh Kampanye WA Aktif --</option>
        <?php foreach ($campaigns as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $campaignId === (int)$c['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['title']) ?> (<?= $c['sent_count'] ?>/<?= $c['total_recipients'] ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
</div>

<div class="card card-pro p-3 p-md-4 mb-4">
  <div class="row align-items-center g-3 mb-4 pb-3 border-bottom">
    <div class="col-lg-7">
      <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
        <span class="small text-uppercase fw-bold font-monospace" style="color: var(--text-muted); font-size: 0.7rem;">TARGET OPERASI WA:</span>
        <h6 class="fw-bold mb-0" style="color: var(--text-heading);">
          <?php if ($activeCampaign): ?>
            <span class="text-success"><?= htmlspecialchars($activeCampaign['title']) ?></span>
          <?php else: ?>
            <span>Seluruh Antrean Kampanye WhatsApp</span>
          <?php endif; ?>
        </h6>
        <span id="blastStatusBadge" class="badge bg-secondary">Standby</span>
      </div>
      <p class="small mb-0" style="color: var(--text-muted);">
        Proteksi Anti-Banned: <code class="me-1"><?= $batchSize ?> pesan/batch</code> &middot; <code class="ms-1">jeda acak <?= $minDelaySec ?>–<?= $maxDelaySec ?> detik</code>. Jangan tutup tab saat proses browser blast sedang berjalan.
      </p>
    </div>
    <div class="col-lg-5 text-lg-end d-flex flex-wrap justify-content-lg-end gap-2">
      <button id="btnStartBlast" class="btn btn-success px-4 fw-bold">
        <i class="bi bi-play-fill me-1"></i> Mulai WA Blast
      </button>
      <button id="btnPauseBlast" class="btn btn-warning px-3 fw-bold text-dark" style="display: none;">
        <i class="bi bi-pause-fill me-1"></i> Jeda
      </button>
      <button id="btnStopBlast" class="btn btn-outline-danger px-3 fw-bold" style="display: none;">
        <i class="bi bi-stop-fill me-1"></i> Stop
      </button>
    </div>
  </div>

  <div class="mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center small fw-semibold mb-2 gap-2">
      <div class="d-flex align-items-center gap-2">
        <span style="color: var(--text-secondary);">Progress Eksekusi Antrean WhatsApp</span>
        <span class="badge badge-info-custom font-monospace" id="blastRateText">0 WA/mnt</span>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span style="color: var(--text-muted);" class="font-monospace" id="blastEtaText">ETA: --</span>
        <span class="badge bg-success fs-6 px-2 py-1 font-monospace text-white" id="blastPercentText">0%</span>
      </div>
    </div>
    <div class="progress" style="height: 14px;">
      <div id="blastProgressBar" class="progress-bar progress-bar-animated-custom bg-success" role="progressbar" style="width: 0%;"></div>
    </div>
  </div>

  <div class="row g-2 g-md-3">
    <div class="col-6 col-md-3">
      <div class="metric-box">
        <small class="d-block text-uppercase fw-bold mb-1" style="font-size: 0.65rem; color: var(--text-muted); letter-spacing: 0.08em;">Total Antrean WA</small>
        <span class="fs-4 fw-bold font-monospace" style="color: var(--text-heading);" id="statTotal"><?= number_format((int)$stats['total']) ?></span>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="metric-box">
        <small class="d-block text-uppercase fw-bold mb-1" style="font-size: 0.65rem; color: var(--text-muted); letter-spacing: 0.08em;">Menunggu (Pending)</small>
        <span class="fs-4 fw-bold font-monospace text-warning" id="statPending"><?= number_format($pendingTotal) ?></span>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="metric-box">
        <small class="d-block text-uppercase fw-bold mb-1" style="font-size: 0.65rem; color: var(--text-muted); letter-spacing: 0.08em;">WA Terkirim</small>
        <span class="fs-4 fw-bold font-monospace text-success" id="statSent"><?= number_format((int)$stats['sent']) ?></span>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="metric-box">
        <small class="d-block text-uppercase fw-bold mb-1" style="font-size: 0.65rem; color: var(--text-muted); letter-spacing: 0.08em;">Gagal Kirim</small>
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
      <span class="small font-monospace text-white-50 fw-semibold d-none d-sm-inline ms-1">whatsapp-worker@command-console:~</span>
      <span class="small font-monospace text-white-50 fw-semibold d-inline d-sm-none">WA Worker</span>
      <span class="badge bg-dark border border-secondary border-opacity-25 text-white-50 font-monospace" id="logCountBadge" style="font-size: 0.65rem;">1 baris</span>
    </div>
    <div class="d-flex align-items-center gap-2 ms-auto">
      <div class="btn-group btn-group-sm">
        <button class="btn btn-dark text-white-50 py-0 px-2 active" id="filterAll" style="font-size: 0.72rem;">Semua</button>
        <button class="btn btn-dark text-white-50 py-0 px-2" id="filterSuccess" style="font-size: 0.72rem;">Sukses</button>
        <button class="btn btn-dark text-white-50 py-0 px-2" id="filterError" style="font-size: 0.72rem;">Gagal</button>
      </div>
      <button class="btn btn-sm btn-dark text-white-50 py-0 px-2" id="btnCopyLog" title="Salin Seluruh Log" style="font-size: 0.72rem;">
        <i class="bi bi-clipboard"></i>
      </button>
      <button class="btn btn-sm btn-dark text-white-50 py-0 px-2" id="btnClearLog" title="Bersihkan Konsol" style="font-size: 0.72rem;">
        <i class="bi bi-trash"></i>
      </button>
    </div>
  </div>
  <div class="terminal-box" id="blastLogBox">
    <div class="log-line log-info" data-type="info">
      <span class="log-time">[Ready]</span>
      <span class="badge bg-secondary log-badge">INIT</span>
      <span>Konsol telemetri WhatsApp siap. Klik "Mulai WA Blast" untuk mengeksekusi antrean pesan WA.</span>
    </div>
  </div>
</div>

<script>
window.BLAST_CONFIG = {
  endpointUrl: 'ajax/send_wa_batch.php',
  unitLabel: 'WA',
  campaignId: <?= $campaignId ? $campaignId : 'null' ?>,
  batchSize: <?= $batchSize ?>,
  delayMs: <?= $minDelaySec * 1000 ?>,
  minDelayMs: <?= $minDelaySec * 1000 ?>,
  maxDelayMs: <?= $maxDelaySec * 1000 ?>,
  initialPending: <?= $pendingTotal ?>,
  initialSent: <?= (int)$stats['sent'] ?>,
  initialFailed: <?= (int)$stats['failed'] ?>,
  initialTotal: <?= (int)$stats['total'] ?>
};
</script>
<script src="assets/js/blast-runner.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
