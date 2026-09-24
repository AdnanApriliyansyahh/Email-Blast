<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/SubscriberManager.php';

Auth::requireAuth();

if (ob_get_level()) {
    ob_end_clean();
}

$status = $_GET['status'] ?? 'all';
SubscriberManager::exportCsv($status);
