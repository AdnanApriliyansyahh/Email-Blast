<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

@set_time_limit(180);
@ini_set('max_execution_time', '180');

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/QueueManager.php';
require_once __DIR__ . '/../../core/Mailer.php';
require_once __DIR__ . '/../../core/SmtpManager.php';

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$campaignId = !empty($_POST['campaign_id']) ? (int)$_POST['campaign_id'] : null;
$batchSize = !empty($_POST['batch_size']) ? (int)$_POST['batch_size'] : (int)getSetting('global_batch_size', '15');
$batchSize = max(1, min(50, $batchSize));

SmtpManager::resetDailyCountersIfNeeded();

$reactivated = QueueManager::reactivateExhaustedItems();

$pendingItems = QueueManager::getPendingItems($batchSize, $campaignId);

if (empty($pendingItems)) {
    if ($campaignId) {
        QueueManager::syncCampaignStats($campaignId);
    }
    echo json_encode([
        'success' => true,
        'done' => true,
        'processed' => 0,
        'sent' => 0,
        'failed' => 0,
        'remaining' => 0,
        'smtp_exhausted' => false,
        'logs' => [
            ['type' => 'info', 'text' => 'Seluruh antrean email telah selesai diproses.']
        ]
    ]);
    exit;
}

$sentCount = 0;
$failedCount = 0;
$smtpExhausted = false;
$logs = [];

if ($reactivated > 0) {
    $logs[] = ['type' => 'info', 'text' => "SMTP limit sudah reset. {$reactivated} email diaktifkan kembali untuk dikirim."];
}

foreach ($pendingItems as $item) {
    QueueManager::markItemStatus((int)$item['queue_id'], 'processing');

    $sendResult = Mailer::sendItemWithRotation($item);

    if ($sendResult['success']) {
        QueueManager::markItemStatus((int)$item['queue_id'], 'sent', $sendResult['smtp_id']);
        $sentCount++;
        $logs[] = [
            'type' => 'success',
            'text' => "Terkirim ke {$item['email']} via [{$sendResult['smtp_title']}]"
        ];
    } elseif (!empty($sendResult['smtp_exhausted'])) {
        QueueManager::markItemStatus((int)$item['queue_id'], 'exhausted', null, $sendResult['error']);
        $smtpExhausted = true;
        $logs[] = [
            'type' => 'warn',
            'text' => "SMTP limit tercapai. Sisa email dijeda sampai besok."
        ];
        QueueManager::markRemainingExhausted($campaignId);
        if ($campaignId) {
            QueueManager::syncCampaignStats($campaignId);
        }
        break;
    } else {
        QueueManager::markItemStatus((int)$item['queue_id'], 'failed', $sendResult['smtp_id'], $sendResult['error']);
        $failedCount++;
        $logs[] = [
            'type' => 'error',
            'text' => "Gagal ke {$item['email']}: {$sendResult['error']}"
        ];
    }

    if ($campaignId) {
        QueueManager::syncCampaignStats($campaignId);
    }
}

$currentStats = QueueManager::getQueueStats($campaignId);
$remaining = (int)$currentStats['pending'] + (int)$currentStats['exhausted'];

echo json_encode([
    'success' => true,
    'done' => (!$smtpExhausted && $remaining === 0),
    'processed' => $sentCount + $failedCount,
    'sent' => $sentCount,
    'failed' => $failedCount,
    'remaining' => $remaining,
    'smtp_exhausted' => $smtpExhausted,
    'logs' => $logs
]);
exit;
