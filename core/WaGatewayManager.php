<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

final class WaGatewayManager {
    private static bool $schemaChecked = false;

    public static function ensureSchema(): void {
        if (self::$schemaChecked) return;
        try {
            $pdo = Database::getConnection();
            $pdo->exec("CREATE TABLE IF NOT EXISTS `wa_gateways` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `title` VARCHAR(100) NOT NULL,
                `provider` ENUM('fonnte', 'wablas', 'waha', 'gowa', 'meta', 'custom') NOT NULL DEFAULT 'fonnte',
                `api_url` VARCHAR(500) NOT NULL,
                `api_token` VARCHAR(500) NULL,
                `sender_number` VARCHAR(100) NULL,
                `extra_config` TEXT NULL,
                `daily_limit` INT NOT NULL DEFAULT 300,
                `sent_today` INT NOT NULL DEFAULT 0,
                `last_reset_date` DATE NOT NULL DEFAULT (CURRENT_DATE),
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `fail_count` INT NOT NULL DEFAULT 0,
                `last_error_message` TEXT NULL,
                `last_used_at` DATETIME(6) NULL DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_wa_rotation` (`is_active`, `sent_today`, `daily_limit`, `last_used_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            self::$schemaChecked = true;
        } catch (Throwable $e) {
            // Silently continue
        }
    }

    public static function resetDailyCountersIfNeeded(): void {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $pdo->exec("UPDATE wa_gateways SET sent_today = 0, last_reset_date = CURRENT_DATE() WHERE last_reset_date < CURRENT_DATE()");
    }

    public static function getAll(): array {
        self::resetDailyCountersIfNeeded();
        $pdo = Database::getConnection();
        return $pdo->query("SELECT * FROM wa_gateways ORDER BY id DESC")->fetchAll();
    }

    public static function getById(int $id): ?array {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM wa_gateways WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function save(array $data, ?int $id = null): int {
        self::ensureSchema();
        $pdo = Database::getConnection();

        $provider = $data['provider'] ?? 'fonnte';
        if (!in_array($provider, ['fonnte', 'wablas', 'waha', 'gowa', 'meta', 'custom'], true)) {
            $provider = 'fonnte';
        }

        if ($id) {
            $tokenClause = !empty($data['api_token']) ? "api_token = :api_token, " : "";
            $sql = "UPDATE wa_gateways SET
                    title = :title,
                    provider = :provider,
                    api_url = :api_url,
                    {$tokenClause}
                    sender_number = :sender_number,
                    extra_config = :extra_config,
                    daily_limit = :daily_limit,
                    is_active = :is_active
                    WHERE id = :id";
            $params = [
                'title' => trim($data['title']),
                'provider' => $provider,
                'api_url' => trim($data['api_url']),
                'sender_number' => trim($data['sender_number'] ?? ''),
                'extra_config' => trim($data['extra_config'] ?? ''),
                'daily_limit' => (int)($data['daily_limit'] ?? 300),
                'is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1,
                'id' => $id
            ];
            if (!empty($data['api_token'])) {
                $params['api_token'] = trim($data['api_token']);
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $id;
        } else {
            $sql = "INSERT INTO wa_gateways (title, provider, api_url, api_token, sender_number, extra_config, daily_limit, is_active)
                    VALUES (:title, :provider, :api_url, :api_token, :sender_number, :extra_config, :daily_limit, :is_active)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'title' => trim($data['title']),
                'provider' => $provider,
                'api_url' => trim($data['api_url']),
                'api_token' => trim($data['api_token'] ?? ''),
                'sender_number' => trim($data['sender_number'] ?? ''),
                'extra_config' => trim($data['extra_config'] ?? ''),
                'daily_limit' => (int)($data['daily_limit'] ?? 300),
                'is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1
            ]);
            return (int)$pdo->lastInsertId();
        }
    }

    public static function delete(int $id): bool {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM wa_gateways WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public static function getAvailableGateway(array $excludeIds = []): ?array {
        self::resetDailyCountersIfNeeded();
        $pdo = Database::getConnection();

        $excludeClause = "";
        $params = [];
        if (!empty($excludeIds)) {
            $inPlaceholders = implode(',', array_fill(0, count($excludeIds), '?'));
            $excludeClause = "AND id NOT IN ($inPlaceholders)";
            $params = array_values($excludeIds);
        }

        // True Round-Robin antar nomor/device WhatsApp
        $sql = "SELECT * 
                FROM wa_gateways 
                WHERE is_active = 1 AND sent_today < daily_limit {$excludeClause}
                ORDER BY (last_used_at IS NOT NULL), last_used_at ASC, id ASC 
                LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $gateway = $stmt->fetch();
        return $gateway ?: null;
    }

    public static function recordSuccess(int $gatewayId): void {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE wa_gateways SET sent_today = sent_today + 1, last_used_at = NOW(6) WHERE id = :id");
        $stmt->execute(['id' => $gatewayId]);
    }

    public static function recordFailure(int $gatewayId, string $errorMessage): void {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE wa_gateways SET fail_count = fail_count + 1, last_used_at = NOW(6), last_error_message = :err WHERE id = :id");
        $stmt->execute(['err' => mb_substr($errorMessage, 0, 1000), 'id' => $gatewayId]);
    }

    public static function getStatsSummary(): array {
        self::resetDailyCountersIfNeeded();
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT COUNT(*) AS total_gateways,
                                    COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active_gateways,
                                    COALESCE(SUM(daily_limit), 0) AS total_daily_limit,
                                    COALESCE(SUM(sent_today), 0) AS total_sent_today
                             FROM wa_gateways");
        return $stmt->fetch() ?: [
            'total_gateways' => 0,
            'active_gateways' => 0,
            'total_daily_limit' => 0,
            'total_sent_today' => 0
        ];
    }
}
