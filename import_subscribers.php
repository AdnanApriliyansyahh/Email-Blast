<?php
declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    die("Script ini hanya dapat dijalankan melalui terminal CLI.\n");
}

@set_time_limit(0);
@ini_set('memory_limit', '512M');

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/core/SubscriberManager.php';

$csvFile = $argv[1] ?? 'mailist.csv';
$csvPath = realpath($csvFile) ?: realpath(__DIR__ . '/' . $csvFile);

if (!$csvPath || !file_exists($csvPath)) {
    echo "Error: File CSV tidak ditemukan: {$csvFile}\n";
    echo "Penggunaan: php import_subscribers.php [path_file.csv]\n";
    exit(1);
}

echo "Memulai import file: {$csvPath}\n";
$startTime = microtime(true);

try {
    $res = SubscriberManager::importCsv($csvPath);
    $elapsed = round(microtime(true) - $startTime, 2);

    echo "Import selesai dalam {$elapsed} detik.\n";
    echo "- Total baris : {$res['total']}\n";
    echo "- Berhasil    : {$res['imported']}\n";
    echo "- Dilewati    : {$res['skipped']}\n";
} catch (Throwable $e) {
    echo "Import gagal: " . $e->getMessage() . "\n";
    exit(1);
}
