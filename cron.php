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
require_once __DIR__ . '/core/WaQueueManager.php';
require_once __DIR__ . '/core/WhatsappMailer.php';
require_once __DIR__ . '/core/WaGatewayManager.php';

$lockFile = __DIR__ . '/storage/cron.lock';
$lockHandle = fopen($lockFile, 'c');

if (!$lockHandle || !flock($lockHandle, LOCK_EX | LOCK_NB)) {
    echo "[" . date('Y-m-d H:i:s') . "] Proses cron lain masih berjalan. Melewati putaran ini.\n";
    exit(0);
}

echo "[" . date('Y-m-d H:i:s') . "] Memulai eksekusi background Cron Email & WhatsApp Blaster...\n";

try {
    // 1. EKSEKUSI ANTREAN EMAIL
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
                echo " [EMAIL-SUCCESS] {$item['email']} via [{$res['smtp_title']}]\n";
            } elseif (!empty($res['smtp_exhausted'])) {
                QueueManager::markItemStatus((int)$item['queue_id'], 'exhausted', null, $res['error']);
                QueueManager::markRemainingExhausted((int)$item['campaign_id']);
                QueueManager::syncCampaignStats((int)$item['campaign_id']);
                $smtpExhausted = true;
                echo " [EMAIL-LIMIT] SMTP penuh/limit. Antrean email dijeda sampai besok.\n";
                break;
            } else {
                QueueManager::markItemStatus((int)$item['queue_id'], 'failed', $res['smtp_id'], $res['error']);
                $totalFailed++;
                echo " [EMAIL-FAILED] {$item['email']} - {$res['error']}\n";
            }

            QueueManager::syncCampaignStats((int)$item['campaign_id']);
        }

        if ($smtpExhausted) {
            echo "[" . date('Y-m-d H:i:s') . "] Semua SMTP limit tercapai. Beralih ke antrean WhatsApp.\n";
            break;
        }

        if ($delaySeconds > 0) {
            sleep($delaySeconds);
        }
    }

    // 2. EKSEKUSI ANTREAN WHATSAPP
    WaGatewayManager::resetDailyCountersIfNeeded();
    $waReactivated = WaQueueManager::reactivateExhaustedItems();
    if ($waReactivated > 0) {
        echo "[" . date('Y-m-d H:i:s') . "] Counter Gateway WA reset. {$waReactivated} pesan WA diaktifkan kembali.\n";
    }

    $waBatchSize = (int)getSetting('wa_batch_size', '5');
    $waMinDelay = max(1, (int)getSetting('wa_min_delay_seconds', '4'));
    $waMaxDelay = max($waMinDelay, (int)getSetting('wa_max_delay_seconds', '9'));
    $waSent = 0;
    $waFailed = 0;

    while (true) {
        $waItems = WaQueueManager::getPendingItems($waBatchSize);

        if (empty($waItems)) {
            echo "[" . date('Y-m-d H:i:s') . "] Tidak ada antrean WhatsApp pending tersisa.\n";
            break;
        }

        $waExhausted = false;

        foreach ($waItems as $waItem) {
            WaQueueManager::markItemStatus((int)$waItem['queue_id'], 'processing');

            $res = WhatsappMailer::sendItemWithRotation($waItem);

            if ($res['success']) {
                WaQueueManager::markItemStatus((int)$waItem['queue_id'], 'sent', $res['gateway_id']);
                $waSent++;
                echo " [WA-SUCCESS] +{$waItem['phone']} via [{$res['gateway_title']}]\n";
            } elseif (!empty($res['gateway_exhausted'])) {
                WaQueueManager::markItemStatus((int)$waItem['queue_id'], 'exhausted', null, $res['error']);
                WaQueueManager::markRemainingExhausted((int)$waItem['campaign_id']);
                WaQueueManager::syncCampaignStats((int)$waItem['campaign_id']);
                $waExhausted = true;
                echo " [WA-LIMIT] Semua Gateway WA penuh/limit. Antrean WA dijeda sampai besok.\n";
                break;
            } else {
                WaQueueManager::markItemStatus((int)$waItem['queue_id'], 'failed', $res['gateway_id'], $res['error']);
                $waFailed++;
                echo " [WA-FAILED] +{$waItem['phone']} - {$res['error']}\n";
            }

            WaQueueManager::syncCampaignStats((int)$waItem['campaign_id']);

            $randomWait = random_int($waMinDelay, $waMaxDelay);
            sleep($randomWait);
        }

        if ($waExhausted) {
            echo "[" . date('Y-m-d H:i:s') . "] Semua Gateway WA limit tercapai. Cron berhenti dan akan lanjut besok.\n";
            break;
        }
    }

    echo "[" . date('Y-m-d H:i:s') . "] Cron selesai. Email (Terkirim: {$totalSent}, Gagal: {$totalFailed}) | WhatsApp (Terkirim: {$waSent}, Gagal: {$waFailed}).\n";
} catch (Throwable $e) {
    echo "[" . date('Y-m-d H:i:s') . "] Error Cron: " . $e->getMessage() . "\n";
} finally {
    flock($lockHandle, LOCK_UN);
    fclose($lockHandle);
}
