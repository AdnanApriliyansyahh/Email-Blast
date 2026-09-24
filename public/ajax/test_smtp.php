<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/SmtpManager.php';
require_once __DIR__ . '/../../core/Mailer.php';

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesi tidak sah. Harap login kembali.']);
    exit;
}

$smtpId = (int)($_POST['smtp_id'] ?? 0);
if ($smtpId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Parameter smtp_id tidak valid.']);
    exit;
}

$smtp = SmtpManager::getById($smtpId);
if (!$smtp) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Server SMTP tidak ditemukan.']);
    exit;
}

$result = Mailer::testConnection($smtp);
echo json_encode($result);
exit;
