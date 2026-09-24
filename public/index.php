<?php
declare(strict_types=1);

$pageTitle = 'Dashboard Analitik & Monitoring';
$activeNav = 'dashboard';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../core/SmtpManager.php';
require_once __DIR__ . '/../core/SubscriberManager.php';
require_once __DIR__ . '/../core/QueueManager.php';

SmtpManager::resetDailyCountersIfNeeded();
QueueManager::reactivateExhaustedItems();
$smtpStats = SmtpManager::getStatsSummary();
$subStats = SubscriberManager::getStats();
$queueStats = QueueManager::getQueueStats();
$totalPendingQueue = (int)$queueStats['pending'] + (int)$queueStats['exhausted'];
$servers = SmtpManager::getAll();
$campaigns = QueueManager::getAllCampaigns();

$totalQuota = (int)$smtpStats['total_daily_limit'];
$usedQuota = (int)$smtpStats['total_sent_today'];
$quotaPercent = $totalQuota > 0 ? min(100, round(($usedQuota / $totalQuota) * 100)) : 0;
?>

<div class="card card-pro hero-card p-3 p-md-4 mb-4 border-0">
  <div class="row align-items-center g-3">
    <div class="col-lg-8">
      <div class="d-flex align-items-center gap-2 mb-2">
        <span class="badge hero-badge px-2 py-1">
          <i class="bi bi-cpu me-1"></i> Multi-SMTP Engine
        </span>
        <span class="pulse-indicator"></span>
      </div>
      <h5 class="fw-bold mb-1 text-white">Sistem Pengiriman Email Massal Aktif</h5>
      <p class="text-white-50 mb-0 small">
        <?= (int)$smtpStats['active_servers'] ?> dari <?= (int)$smtpStats['total_servers'] ?> server SMTP online. Kuota harian terpakai <?= number_format($usedQuota) ?> dari <?= number_format($totalQuota) ?> email.
      </p>
    </div>
    <div class="col-lg-4 text-lg-end d-flex flex-wrap gap-2 justify-content-lg-end">
      <a href="queue.php" class="btn btn-primary fw-bold">
        <i class="bi bi-play-circle-fill me-1"></i> Buka Blast
      </a>
      <a href="campaigns.php" class="btn btn-outline-light border-white border-opacity-25">
        <i class="bi bi-plus-lg me-1"></i> Kampanye Baru
      </a>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="card card-pro stat-card h-100">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="stat-label">Kontak Aktif</span>
        <div class="stat-icon stat-icon-emerald"><i class="bi bi-people-fill"></i></div>
      </div>
      <div class="stat-value text-success"><?= number_format((int)$subStats['active']) ?></div>
      <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top small" style="color: var(--text-muted);">
        <span>Total: <?= number_format((int)$subStats['total']) ?></span>
        <a href="subscribers.php" class="text-decoration-none fw-semibold" style="color: var(--primary);">Kelola &rarr;</a>
      </div>
    </div>
  </div>

  <div class="col-6 col-xl-3">
    <div class="card card-pro stat-card h-100">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="stat-label">Kuota Terpakai</span>
        <div class="stat-icon stat-icon-indigo"><i class="bi bi-speedometer2"></i></div>
      </div>
      <div class="stat-value" style="color: var(--primary);"><?= $quotaPercent ?>%</div>
      <div class="progress mt-2" style="height: 5px;">
        <div class="progress-bar <?= $quotaPercent >= 90 ? 'bg-danger' : ($quotaPercent >= 75 ? 'bg-warning' : '') ?>"
             style="width: <?= $quotaPercent ?>%; <?= $quotaPercent < 75 ? 'background-color: var(--primary);' : '' ?>"></div>
      </div>
      <div class="d-flex justify-content-between mt-2 small" style="color: var(--text-muted);">
        <span><?= number_format($usedQuota) ?> sent</span>
        <span><?= number_format($totalQuota) ?> max</span>
      </div>
    </div>
  </div>

  <div class="col-6 col-xl-3">
    <div class="card card-pro stat-card h-100">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="stat-label">Antrean Pending</span>
        <div class="stat-icon stat-icon-amber"><i class="bi bi-hourglass-split"></i></div>
      </div>
      <div class="stat-value text-warning"><?= number_format($totalPendingQueue) ?></div>
      <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top small" style="color: var(--text-muted);">
        <span>Siap dikirim</span>
        <a href="queue.php" class="text-warning text-decoration-none fw-semibold">Blast &rarr;</a>
      </div>
    </div>
  </div>

  <div class="col-6 col-xl-3">
    <div class="card card-pro stat-card h-100">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <span class="stat-label">Total Terkirim</span>
        <div class="stat-icon stat-icon-sky"><i class="bi bi-check2-all"></i></div>
      </div>
      <div class="stat-value text-info"><?= number_format((int)$queueStats['sent']) ?></div>
      <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top small" style="color: var(--text-muted);">
        <span class="text-danger"><?= number_format((int)$queueStats['failed']) ?> gagal</span>
        <span class="text-success fw-semibold">Berhasil</span>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card card-pro h-100">
      <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center">
        <div>
          <h6 class="mb-0 fw-bold" style="color: var(--text-heading);"><i class="bi bi-server me-2" style="color: var(--primary);"></i>Server SMTP & Kuota</h6>
          <small style="color: var(--text-muted);">Rotasi otomatis least-utilized</small>
        </div>
        <a href="smtp.php" class="btn btn-sm btn-outline-primary">Kelola</a>
      </div>
      <div class="card-body p-0">
        <?php if (empty($servers)): ?>
          <div class="p-4 text-center" style="color: var(--text-muted);">
            <i class="bi bi-exclamation-circle fs-2 d-block mb-2 text-warning"></i>
            Belum ada konfigurasi SMTP. Tambahkan server SMTP untuk mulai mengirim email.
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
                      <span class="badge badge-active"><i class="bi bi-check-circle-fill me-1"></i>Aktif</span>
                    <?php else: ?>
                      <span class="badge bg-secondary">Nonaktif</span>
                    <?php endif; ?>
                  </div>
                  <span class="small font-monospace fw-semibold" style="color: var(--text-muted);"><?= $srv['sent_today'] ?> / <?= $srv['daily_limit'] ?> (<?= $percent ?>%)</span>
                </div>
                <div class="progress my-2" style="height: 5px;">
                  <div class="progress-bar <?= $percent >= 90 ? 'bg-danger' : ($percent >= 70 ? 'bg-warning' : '') ?>"
                       style="width: <?= $percent ?>%; <?= $percent < 70 ? 'background-color: var(--primary);' : '' ?>"></div>
                </div>
                <div class="d-flex justify-content-between align-items-center small pt-1" style="color: var(--text-muted);">
                  <span><code><?= htmlspecialchars($srv['host']) ?>:<?= $srv['port'] ?></code></span>
                  <?php if ($srv['fail_count'] > 0): ?>
                    <span class="text-danger fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i><?= $srv['fail_count'] ?> error</span>
                  <?php else: ?>
                    <span class="text-success"><i class="bi bi-shield-check me-1"></i>Normal</span>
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
          <h6 class="mb-0 fw-bold" style="color: var(--text-heading);"><i class="bi bi-megaphone me-2" style="color: var(--primary);"></i>Kampanye Terbaru</h6>
          <small style="color: var(--text-muted);">Pantau status dan hasil blast</small>
        </div>
        <a href="campaigns.php" class="btn btn-sm btn-primary"><i class="bi bi-plus me-1"></i>Buat Baru</a>
      </div>
      <div class="card-body p-0">
        <?php if (empty($campaigns)): ?>
          <div class="p-4 text-center" style="color: var(--text-muted);">
            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
            Belum ada kampanye email. Buat kampanye email pertama Anda.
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
                <?php foreach (array_slice($campaigns, 0, 5) as $camp):
                  $cmpTotal = (int)$camp['total_recipients'];
                  $cmpSent = (int)$camp['sent_count'];
                  $campPercent = $cmpTotal > 0 ? min(100, round(($cmpSent / $cmpTotal) * 100)) : 0;
                ?>
                  <tr>
                    <td>
                      <div class="fw-bold text-truncate" style="max-width: 170px; color: var(--text-heading);"><?= htmlspecialchars($camp['title']) ?></div>
                      <small class="text-truncate d-block" style="max-width: 170px; color: var(--text-muted);"><?= htmlspecialchars($camp['subject']) ?></small>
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
                    <td style="min-width: 100px;">
                      <div class="small fw-semibold mb-1"><?= $cmpSent ?> / <?= $cmpTotal ?></div>
                      <div class="progress" style="height: 4px;">
                        <div class="progress-bar bg-success" style="width: <?= $campPercent ?>%"></div>
                      </div>
                    </td>
                    <td class="text-end">
                      <a href="queue.php?campaign_id=<?= $camp['id'] ?>" class="btn btn-sm btn-outline-primary p-1 px-2" title="Buka Antrean">
                        <i class="bi bi-send"></i>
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
