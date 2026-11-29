<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/WaGatewayManager.php';
require_once __DIR__ . '/../../core/WhatsappMailer.php';
require_once __DIR__ . '/../../core/SubscriberManager.php';

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesi tidak sah. Harap login kembali.']);
    exit;
}

$gatewayId = (int)($_POST['gateway_id'] ?? 0);
$rawPhone = trim($_POST['test_phone'] ?? '');
$normPhone = SubscriberManager::normalizePhone($rawPhone);

if ($gatewayId <= 0 || !$normPhone) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Nomor tujuan atau ID Gateway tidak valid.']);
    exit;
}

$gateway = WaGatewayManager::getById($gatewayId);
if (!$gateway) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Gateway WhatsApp tidak ditemukan.']);
    exit;
}

$appTitle = getSetting('app_title', 'Multi-SMTP & WA Blaster');
$testMessage = "✅ *Test Koneksi WhatsApp Berhasil!*\n\n"
    . "Gateway: *{$gateway['title']}*\n"
    . "Provider: `" . strtoupper($gateway['provider']) . "`\n"
    . "Waktu: " . date('Y-m-d H:i:s') . " WIB\n\n"
    . "_Dikirim otomatis dari {$appTitle}_";

$res = WhatsappMailer::sendSingle($gateway, $normPhone, $testMessage);

if ($res['success']) {
    echo json_encode([
        'success' => true,
        'message' => "Pesan uji berhasil dikirim ke +{$normPhone} via [{$gateway['title']}]!"
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Gagal mengirim pesan uji: ' . ($res['error'] ?? 'Unknown error')
    ]);
}
exit;
