<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/QueueManager.php';

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$campaignId = !empty($_GET['campaign_id']) ? (int)$_GET['campaign_id'] : null;
$stats = QueueManager::getQueueStats($campaignId);
$pending = (int)$stats['pending'] + (int)$stats['exhausted'];

echo json_encode([
    'success' => true,
    'total' => (int)$stats['total'],
    'pending' => $pending,
    'processing' => (int)$stats['processing'],
    'sent' => (int)$stats['sent'],
    'failed' => (int)$stats['failed']
]);
exit;
