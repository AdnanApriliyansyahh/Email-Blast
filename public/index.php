<?php
declare(strict_types=1);

$pageTitle = 'Dashboard Analitik & Monitoring';
$activeNav = 'dashboard';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../core/SmtpManager.php';
require_once __DIR__ . '/../core/SubscriberManager.php';
require_once __DIR__ . '/../core/QueueManager.php';
require_once __DIR__ . '/../core/WaGatewayManager.php';
require_once __DIR__ . '/../core/WaQueueManager.php';

SmtpManager::resetDailyCountersIfNeeded();
QueueManager::reactivateExhaustedItems();
WaGatewayManager::resetDailyCountersIfNeeded();
WaQueueManager::reactivateExhaustedItems();

$smtpStats = SmtpManager::getStatsSummary();
$waStats = WaGatewayManager::getStatsSummary();
$subStats = SubscriberManager::getStats();
$queueStats = QueueManager::getQueueStats();
$waQueueStats = WaQueueManager::getQueueStats();
$totalPendingQueue = (int)$queueStats['pending'] + (int)$queueStats['exhausted'];
$totalPendingWaQueue = (int)$waQueueStats['pending'] + (int)$waQueueStats['exhausted'];
$servers = SmtpManager::getAll();
$campaigns = QueueManager::getAllCampaigns();
$waGateways = WaGatewayManager::getAll();
$waCampaigns = WaQueueManager::getAllCampaigns();

$totalQuota = (int)$smtpStats['total_daily_limit'];
$usedQuota = (int)$smtpStats['total_sent_today'];
$remainingQuota = max(0, $totalQuota - $usedQuota);
$quotaPercent = $totalQuota > 0 ? min(100, round(($usedQuota / $totalQuota) * 100)) : 0;

$activeServers = (int)$smtpStats['active_servers'];
$totalServers = (int)$smtpStats['total_servers'];
$activeWaGateways = (int)$waStats['active_gateways'];
$totalWaGateways = (int)$waStats['total_gateways'];
$waRemainingQuota = max(0, (int)$waStats['total_daily_limit'] - (int)$waStats['total_sent_today']);
?>

<div class="card card-pro hero-card p-3 p-md-4 mb-4 border-0">
  <div class="row align-items-center g-3">
    <div class="col-lg-8">
      <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
        <span class="badge hero-badge px-2 py-1">
          <i class="bi bi-cpu me-1"></i> OMNICHANNEL ENGINE v2.5
        </span>
        <span class="badge bg-primary bg-opacity-25 text-white border border-primary border-opacity-50 px-2 py-1">
          <span class="pulse-indicator me-1"></span> <?= $activeServers ?>/<?= $totalServers ?> Node SMTP
        </span>
        <span class="badge bg-success bg-opacity-25 text-white border border-success border-opacity-50 px-2 py-1">
          <i class="bi bi-whatsapp me-1"></i> <?= $activeWaGateways ?>/<?= $totalWaGateways ?> Gateway WA
        </span>
      </div>
      <h5 class="fw-bold mb-1 text-white" style="letter-spacing: -0.02em;">Pusat Kendali Pengiriman Email &amp; WhatsApp Massal</h5>
      <p class="text-white-50 mb-0 small">
        Sisa kuota pengiriman hari ini: <strong class="text-white font-monospace"><?= number_format($remainingQuota) ?></strong> Email &amp; <strong class="text-white font-monospace"><?= number_format($waRemainingQuota) ?></strong> Pesan WA. Antrean menunggu: <strong class="text-warning font-monospace"><?= number_format($totalPendingQueue) ?></strong> Email, <strong class="text-success font-monospace"><?= number_format($totalPendingWaQueue) ?></strong> WA.
      </p>
    </div>
    <div class="col-lg-4 text-lg-end d-flex flex-wrap gap-2 justify-content-lg-end">
      <a href="queue.php" class="btn btn-primary fw-bold px-3">
        <i class="bi bi-envelope-fill me-1"></i> Email Blast
      </a>
      <a href="wa_queue.php" class="btn btn-success fw-bold px-3">
        <i class="bi bi-whatsapp me-1"></i> WA Blast
      </a>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="card card-pro stat-card accent-emerald h-100">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="stat-label">Kontak Aktif</span>
        <div class="stat-icon stat-icon-emerald"><i class="bi bi-people-fill"></i></div>
      </div>
      <div class="stat-value text-success"><?= number_format((int)$subStats['active']) ?></div>
      <div class="d-flex align-items-center justify-content-between mt-3 pt-2 border-top small" style="color: var(--text-muted);">
        <span>Total: <strong class="font-monospace" style="color: var(--text-secondary);"><?= number_format((int)$subStats['total']) ?></strong></span>
        <a href="subscribers.php" class="text-decoration-none fw-semibold" style="color: var(--primary);">Kelola &rarr;</a>
      </div>
    </div>
  </div>

  <div class="col-6 col-xl-3">
    <div class="card card-pro stat-card accent-blue h-100">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="stat-label">Utilisasi Kuota</span>
        <div class="stat-icon stat-icon-blue"><i class="bi bi-speedometer2"></i></div>
      </div>
      <div class="stat-value" style="color: var(--primary);"><?= $quotaPercent ?>%</div>
      <div class="progress mt-2" style="height: 6px;">
        <div class="progress-bar <?= $quotaPercent >= 90 ? 'bg-danger' : ($quotaPercent >= 75 ? 'bg-warning' : '') ?>"
             style="width: <?= $quotaPercent ?>%; <?= $quotaPercent < 75 ? 'background-color: var(--primary);' : '' ?>"></div>
      </div>
      <div class="d-flex justify-content-between mt-2 small font-monospace" style="color: var(--text-muted); font-size: 0.72rem;">
        <span><?= number_format($usedQuota) ?> sent</span>
        <span><?= number_format($totalQuota) ?> max</span>
      </div>
    </div>
  </div>

  <div class="col-6 col-xl-3">
    <div class="card card-pro stat-card accent-amber h-100">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="stat-label">Antrean Pending</span>
        <div class="stat-icon stat-icon-amber"><i class="bi bi-hourglass-split"></i></div>
      </div>
      <div class="stat-value text-warning"><?= number_format($totalPendingQueue) ?></div>
      <div class="d-flex align-items-center justify-content-between mt-3 pt-2 border-top small" style="color: var(--text-muted);">
        <span>Siap dieksekusi</span>
        <a href="queue.php" class="text-warning text-decoration-none fw-semibold">Eksekusi &rarr;</a>
      </div>
    </div>
  </div>

  <div class="col-6 col-xl-3">
    <div class="card card-pro stat-card accent-sky h-100">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="stat-label">Total Terkirim</span>
        <div class="stat-icon stat-icon-sky"><i class="bi bi-send-check-fill"></i></div>
      </div>
      <div class="stat-value text-info"><?= number_format((int)$queueStats['sent']) ?></div>
      <div class="d-flex align-items-center justify-content-between mt-3 pt-2 border-top small" style="color: var(--text-muted);">
        <span class="text-danger font-monospace"><?= number_format((int)$queueStats['failed']) ?> gagal</span>
        <span class="text-success fw-semibold"><i class="bi bi-check2-circle me-1"></i>Terkirim</span>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card card-pro h-100">
      <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center">
        <div>
          <h6 class="mb-0 fw-bold" style="color: var(--text-heading);">
            <i class="bi bi-hdd-network-fill me-2" style="color: var(--primary);"></i>Telemetri Node SMTP &amp; Kuota
          </h6>
          <small style="color: var(--text-muted);">Distribusi beban round-robin otomatis</small>
        </div>
        <a href="smtp.php" class="btn btn-sm btn-outline-primary">Konfigurasi</a>
      </div>
      <div class="card-body p-0">
        <?php if (empty($servers)): ?>
          <div class="p-5 text-center" style="color: var(--text-muted);">
            <i class="bi bi-hdd-network fs-1 d-block mb-2 text-warning"></i>
            <div class="fw-semibold mb-1" style="color: var(--text-heading);">Belum Ada Server SMTP</div>
            <p class="small mb-3">Tambahkan minimal satu akun server SMTP untuk memulai pengiriman email.</p>
            <a href="smtp.php" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Server SMTP</a>
          </div>
        <?php else: ?>
          <div class="list-group list-group-flush">
            <?php foreach ($servers as $srv):
              $percent = $srv['daily_limit'] > 0 ? min(100, round(($srv['sent_today'] / $srv['daily_limit']) * 100)) : 0;
            ?>
              <div class="list-group-item p-3 px-4">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <div class="d-flex align-items-center gap-2">
                    <span class="fw-bold" style="color: var(--text-heading);"><?= htmlspecialchars($srv['title']) ?></span>
                    <?php if ($srv['is_active']): ?>
                      <span class="badge badge-active">Aktif</span>
                    <?php else: ?>
                      <span class="badge bg-secondary">Nonaktif</span>
                    <?php endif; ?>
                  </div>
                  <span class="small font-monospace fw-semibold" style="color: var(--text-secondary);">
                    <?= number_format((int)$srv['sent_today']) ?> / <?= number_format((int)$srv['daily_limit']) ?> (<?= $percent ?>%)
                  </span>
                </div>
                <div class="progress my-2" style="height: 6px;">
                  <div class="progress-bar <?= $percent >= 90 ? 'bg-danger' : ($percent >= 70 ? 'bg-warning' : '') ?>"
                       style="width: <?= $percent ?>%; <?= $percent < 70 ? 'background-color: var(--primary);' : '' ?>"></div>
                </div>
                <div class="d-flex justify-content-between align-items-center small pt-1" style="color: var(--text-muted);">
                  <span>
                    <code><?= htmlspecialchars($srv['host']) ?>:<?= $srv['port'] ?></code>
                    <span class="ms-1 font-monospace text-uppercase" style="font-size: 0.68rem;"><?= htmlspecialchars($srv['encryption']) ?></span>
                  </span>
                  <?php if ($srv['fail_count'] > 0): ?>
                    <span class="text-danger fw-semibold font-monospace"><i class="bi bi-exclamation-triangle-fill me-1"></i><?= $srv['fail_count'] ?> error</span>
                  <?php else: ?>
                    <span class="text-success fw-semibold"><i class="bi bi-shield-check me-1"></i>Sehat</span>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card card-pro h-100">
      <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center">
        <div>
          <h6 class="mb-0 fw-bold" style="color: var(--text-heading);">
            <i class="bi bi-megaphone-fill me-2" style="color: var(--primary);"></i>Kampanye Email Terbaru
          </h6>
          <small style="color: var(--text-muted);">Status antrean dan realisasi pengiriman</small>
        </div>
        <a href="campaigns.php" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Kampanye Baru</a>
      </div>
      <div class="card-body p-0">
        <?php if (empty($campaigns)): ?>
          <div class="p-5 text-center" style="color: var(--text-muted);">
            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
            <div class="fw-semibold mb-1" style="color: var(--text-heading);">Belum Ada Kampanye</div>
            <p class="small mb-3">Susun template HTML dan buat kampanye email pertama Anda.</p>
            <a href="campaigns.php" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Buat Kampanye</a>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th>Judul Kampanye</th>
                  <th>Status</th>
                  <th>Progress</th>
                  <th class="text-end">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach (array_slice($campaigns, 0, 6) as $camp):
                  $cmpTotal = (int)$camp['total_recipients'];
                  $cmpSent = (int)$camp['sent_count'];
                  $campPercent = $cmpTotal > 0 ? min(100, round(($cmpSent / $cmpTotal) * 100)) : 0;
                ?>
                  <tr>
                    <td>
                      <div class="fw-bold text-truncate" style="max-width: 185px; color: var(--text-heading);"><?= htmlspecialchars($camp['title']) ?></div>
                      <small class="text-truncate d-block" style="max-width: 185px; color: var(--text-muted);"><?= htmlspecialchars($camp['subject']) ?></small>
                    </td>
                    <td>
                      <?php if ($camp['status'] === 'completed'): ?>
                        <span class="badge badge-active">Selesai</span>
                      <?php elseif ($camp['status'] === 'processing'): ?>
                        <span class="badge badge-warning-custom"><i class="bi bi-arrow-repeat"></i>Proses</span>
                      <?php elseif ($camp['status'] === 'queued'): ?>
                        <span class="badge badge-info-custom">Queued</span>
                      <?php elseif ($camp['status'] === 'paused'): ?>
                        <span class="badge badge-warning-custom">Dijeda</span>
                      <?php else: ?>
                        <span class="badge bg-secondary">Draft</span>
                      <?php endif; ?>
                    </td>
                    <td style="min-width: 120px;">
                      <div class="d-flex justify-content-between small font-monospace fw-semibold mb-1" style="font-size: 0.72rem;">
                        <span><?= number_format($cmpSent) ?>/<?= number_format($cmpTotal) ?></span>
                        <span><?= $campPercent ?>%</span>
                      </div>
                      <div class="progress" style="height: 5px;">
                        <div class="progress-bar bg-success" style="width: <?= $campPercent ?>%"></div>
                      </div>
                    </td>
                    <td class="text-end">
                      <a href="queue.php?campaign_id=<?= $camp['id'] ?>" class="btn btn-sm btn-outline-primary py-1 px-2" title="Buka di Live Blast Console">
                        <i class="bi bi-terminal"></i>
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
