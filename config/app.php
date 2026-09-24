<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

function getSetting(string $key, string $default = ''): string {
    static $settingsCache = null;
    if ($settingsCache === null) {
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->query("SELECT key_name, value_content FROM app_settings");
            $settingsCache = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
        } catch (Throwable) {
            $settingsCache = [];
        }
    }
    return $settingsCache[$key] ?? $default;
}

function updateSetting(string $key, string $value): bool {
    try {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("INSERT INTO app_settings (key_name, value_content) VALUES (:key, :val) ON DUPLICATE KEY UPDATE value_content = :val2");
        return $stmt->execute(['key' => $key, 'val' => $value, 'val2' => $value]);
    } catch (Throwable $e) {
        error_log("Update setting error: " . $e->getMessage());
        return false;
    }
}

function getBaseUrl(): string {
    if (isset($_SERVER['HTTP_HOST'])) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
        if (str_ends_with($scriptDir, '/ajax')) {
            $scriptDir = dirname($scriptDir);
        }
        return rtrim("{$scheme}://{$_SERVER['HTTP_HOST']}{$scriptDir}", '/');
    }
    return 'http://localhost:8000';
}
