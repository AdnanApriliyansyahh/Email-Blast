<?php
declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    die("Script ini hanya dapat dijalankan melalui terminal / cPanel Cron Job CLI.\n");
}

@set_time_limit(0);
@ini_set('memory_limit', '256M');

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/core/QueueManager.php';
require_once __DIR__ . '/core/Mailer.php';
require_once __DIR__ . '/core/SmtpManager.php';

$lockFile = __DIR__ . '/storage/cron.lock';
$lockHandle = fopen($lockFile, 'c');

if (!$lockHandle || !flock($lockHandle, LOCK_EX | LOCK_NB)) {
    echo "[" . date('Y-m-d H:i:s') . "] Proses cron lain masih berjalan. Melewati putaran ini.\n";
    exit(0);
}

echo "[" . date('Y-m-d H:i:s') . "] Memulai eksekusi background Cron Email Blaster...\n";

try {
    SmtpManager::resetDailyCountersIfNeeded();

    $reactivated = QueueManager::reactivateExhaustedItems();
    if ($reactivated > 0) {
        echo "[" . date('Y-m-d H:i:s') . "] Counter SMTP reset. {$reactivated} email diaktifkan kembali.\n";
    }

    $batchSize = (int)getSetting('global_batch_size', '30');
    $delaySeconds = (int)getSetting('batch_delay_seconds', '2');
    $totalSent = 0;
    $totalFailed = 0;

    while (true) {
        $items = QueueManager::getPendingItems($batchSize);

        if (empty($items)) {
            echo "[" . date('Y-m-d H:i:s') . "] Tidak ada antrean email pending tersisa.\n";
            break;
        }

        $smtpExhausted = false;

        foreach ($items as $item) {
            QueueManager::markItemStatus((int)$item['queue_id'], 'processing');

            $res = Mailer::sendItemWithRotation($item);

            if ($res['success']) {
                QueueManager::markItemStatus((int)$item['queue_id'], 'sent', $res['smtp_id']);
                $totalSent++;
                echo " [SUCCESS] {$item['email']} via [{$res['smtp_title']}]\n";
            } elseif (!empty($res['smtp_exhausted'])) {
                QueueManager::markItemStatus((int)$item['queue_id'], 'exhausted', null, $res['error']);
                QueueManager::markRemainingExhausted((int)$item['campaign_id']);
                QueueManager::syncCampaignStats((int)$item['campaign_id']);
                $smtpExhausted = true;
                echo " [LIMIT] SMTP penuh/limit. Antrean dijeda sampai besok.\n";
                break;
            } else {
                QueueManager::markItemStatus((int)$item['queue_id'], 'failed', $res['smtp_id'], $res['error']);
                $totalFailed++;
                echo " [FAILED] {$item['email']} - {$res['error']}\n";
            }

            QueueManager::syncCampaignStats((int)$item['campaign_id']);
        }

        if ($smtpExhausted) {
            echo "[" . date('Y-m-d H:i:s') . "] Semua SMTP limit tercapai. Cron berhenti dan akan lanjut besok.\n";
            break;
        }

        if ($delaySeconds > 0) {
            sleep($delaySeconds);
        }
    }

    echo "[" . date('Y-m-d H:i:s') . "] Cron selesai. Total terkirim: {$totalSent}, gagal: {$totalFailed}.\n";
} catch (Throwable $e) {
    echo "[" . date('Y-m-d H:i:s') . "] Error Cron: " . $e->getMessage() . "\n";
} finally {
    flock($lockHandle, LOCK_UN);
    fclose($lockHandle);
}
