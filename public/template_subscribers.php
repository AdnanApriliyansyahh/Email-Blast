<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../core/Auth.php';

Auth::requireAuth();

if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="template_subscribers.csv"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
fputcsv($out, ['email', 'name'], ',', '"', '\\');
fputcsv($out, ['john.doe@example.com', 'John Doe'], ',', '"', '\\');
fputcsv($out, ['jane.smith@example.com', 'Jane Smith'], ',', '"', '\\');
fclose($out);
exit;
