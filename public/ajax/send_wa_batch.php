<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

@set_time_limit(180);
@ini_set('max_execution_time', '180');

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/WaQueueManager.php';
require_once __DIR__ . '/../../core/WhatsappMailer.php';
require_once __DIR__ . '/../../core/WaGatewayManager.php';

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$campaignId = !empty($_POST['campaign_id']) ? (int)$_POST['campaign_id'] : null;
$batchSize = !empty($_POST['batch_size']) ? (int)$_POST['batch_size'] : (int)getSetting('wa_batch_size', '5');
$batchSize = max(1, min(30, $batchSize));

WaGatewayManager::resetDailyCountersIfNeeded();
$reactivated = WaQueueManager::reactivateExhaustedItems();
$pendingItems = WaQueueManager::getPendingItems($batchSize, $campaignId);

if (empty($pendingItems)) {
    if ($campaignId) {
        WaQueueManager::syncCampaignStats($campaignId);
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
            ['type' => 'info', 'text' => 'Seluruh antrean pesan WhatsApp telah selesai diproses.']
        ]
    ]);
    exit;
}

$sentCount = 0;
$failedCount = 0;
$gatewayExhausted = false;
$logs = [];

if ($reactivated > 0) {
    $logs[] = ['type' => 'info', 'text' => "Kuota harian Gateway WA direset. {$reactivated} pesan diaktifkan kembali."];
}

foreach ($pendingItems as $idx => $item) {
    WaQueueManager::markItemStatus((int)$item['queue_id'], 'processing');

    $sendResult = WhatsappMailer::sendItemWithRotation($item);

    if ($sendResult['success']) {
        WaQueueManager::markItemStatus((int)$item['queue_id'], 'sent', $sendResult['gateway_id']);
        $sentCount++;
        $logs[] = [
            'type' => 'success',
            'text' => "WA terkirim ke +{$item['phone']} ({$item['name']}) via [{$sendResult['gateway_title']}]"
        ];
    } elseif (!empty($sendResult['gateway_exhausted'])) {
        WaQueueManager::markItemStatus((int)$item['queue_id'], 'exhausted', null, $sendResult['error']);
        $gatewayExhausted = true;
        $logs[] = [
            'type' => 'warn',
            'text' => "Limit harian Gateway WA tercapai. Sisa pesan WA dijeda sampai besok."
        ];
        WaQueueManager::markRemainingExhausted($campaignId);
        if ($campaignId) {
            WaQueueManager::syncCampaignStats($campaignId);
        }
        break;
    } else {
        WaQueueManager::markItemStatus((int)$item['queue_id'], 'failed', $sendResult['gateway_id'], $sendResult['error']);
        $failedCount++;
        $logs[] = [
            'type' => 'error',
            'text' => "Gagal ke +{$item['phone']}: {$sendResult['error']}"
        ];
    }

    if ($campaignId) {
        WaQueueManager::syncCampaignStats($campaignId);
    }

    // Jeda mikro 1 detik antar pesan di dalam batch yang sama untuk mencegah spam burst
    if ($idx < count($pendingItems) - 1) {
        sleep(1);
    }
}

$currentStats = WaQueueManager::getQueueStats($campaignId);
$remaining = (int)$currentStats['pending'] + (int)$currentStats['exhausted'];

echo json_encode([
    'success' => true,
    'done' => (!$gatewayExhausted && $remaining === 0),
    'processed' => $sentCount + $failedCount,
    'sent' => $sentCount,
    'failed' => $failedCount,
    'remaining' => $remaining,
    'smtp_exhausted' => $gatewayExhausted,
    'logs' => $logs
]);
exit;
