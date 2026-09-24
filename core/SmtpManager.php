<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

final class SmtpManager {
    private static bool $schemaChecked = false;

    public static function ensureSchema(): void {
        if (self::$schemaChecked) return;
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->query("SHOW COLUMNS FROM smtp_servers LIKE 'last_used_at'");
            if ($stmt && !$stmt->fetch()) {
                $pdo->exec("ALTER TABLE smtp_servers ADD COLUMN last_used_at DATETIME(6) NULL DEFAULT NULL AFTER last_error_message");
                $pdo->exec("CREATE INDEX idx_smtp_rotation ON smtp_servers (is_active, sent_today, daily_limit, last_used_at)");
            }
            self::$schemaChecked = true;
        } catch (Throwable $e) {
            // Silently continue if cannot alter
        }
    }

    public static function resetDailyCountersIfNeeded(): void {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $pdo->exec("UPDATE smtp_servers SET sent_today = 0, last_reset_date = CURRENT_DATE() WHERE last_reset_date < CURRENT_DATE()");
    }

    public static function getAll(): array {
        self::resetDailyCountersIfNeeded();
        $pdo = Database::getConnection();
        return $pdo->query("SELECT * FROM smtp_servers ORDER BY id DESC")->fetchAll();
    }

    public static function getById(int $id): ?array {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM smtp_servers WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function save(array $data, ?int $id = null): int {
        $pdo = Database::getConnection();
        if ($id) {
            $sql = "UPDATE smtp_servers SET title = :title, host = :host, port = :port, encryption = :encryption,
                    username = :username, " . (!empty($data['password']) ? "password = :password, " : "") . "
                    from_name = :from_name, from_email = :from_email, reply_to = :reply_to, daily_limit = :daily_limit,
                    is_active = :is_active WHERE id = :id";
            $params = [
                'title' => $data['title'],
                'host' => $data['host'],
                'port' => (int)$data['port'],
                'encryption' => $data['encryption'],
                'username' => $data['username'],
                'from_name' => $data['from_name'],
                'from_email' => $data['from_email'],
                'reply_to' => $data['reply_to'] ?? null,
                'daily_limit' => (int)$data['daily_limit'],
                'is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1,
                'id' => $id
            ];
            if (!empty($data['password'])) {
                $params['password'] = $data['password'];
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $id;
        } else {
            $sql = "INSERT INTO smtp_servers (title, host, port, encryption, username, password, from_name, from_email, reply_to, daily_limit, is_active)
                    VALUES (:title, :host, :port, :encryption, :username, :password, :from_name, :from_email, :reply_to, :daily_limit, :is_active)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'title' => $data['title'],
                'host' => $data['host'],
                'port' => (int)$data['port'],
                'encryption' => $data['encryption'],
                'username' => $data['username'],
                'password' => $data['password'],
                'from_name' => $data['from_name'],
                'from_email' => $data['from_email'],
                'reply_to' => $data['reply_to'] ?? null,
                'daily_limit' => (int)$data['daily_limit'],
                'is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1
            ]);
            return (int)$pdo->lastInsertId();
        }
    }

    public static function delete(int $id): bool {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM smtp_servers WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public static function getAvailableSmtp(array $excludeIds = []): ?array {
        self::resetDailyCountersIfNeeded();
        $pdo = Database::getConnection();

        $excludeClause = "";
        $params = [];
        if (!empty($excludeIds)) {
            $inPlaceholders = implode(',', array_fill(0, count($excludeIds), '?'));
            $excludeClause = "AND id NOT IN ($inPlaceholders)";
            $params = array_values($excludeIds);
        }

        // True Round-Robin: bergantian secara sekuensial (yang belum dipakai/paling lama dipakai jalan lebih dulu)
        $sql = "SELECT * 
                FROM smtp_servers 
                WHERE is_active = 1 AND sent_today < daily_limit {$excludeClause}
                ORDER BY (last_used_at IS NOT NULL), last_used_at ASC, id ASC 
                LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $server = $stmt->fetch();
        return $server ?: null;
    }

    public static function recordSuccess(int $smtpId): void {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE smtp_servers SET sent_today = sent_today + 1, last_used_at = NOW(6) WHERE id = :id");
        $stmt->execute(['id' => $smtpId]);
    }

    public static function recordFailure(int $smtpId, string $errorMessage): void {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE smtp_servers SET fail_count = fail_count + 1, last_used_at = NOW(6), last_error_message = :err WHERE id = :id");
        $stmt->execute(['err' => mb_substr($errorMessage, 0, 1000), 'id' => $smtpId]);
    }

    public static function getStatsSummary(): array {
        self::resetDailyCountersIfNeeded();
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT COUNT(*) AS total_servers,
                                    COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active_servers,
                                    COALESCE(SUM(daily_limit), 0) AS total_daily_limit,
                                    COALESCE(SUM(sent_today), 0) AS total_sent_today
                             FROM smtp_servers");
        return $stmt->fetch() ?: [
            'total_servers' => 0,
            'active_servers' => 0,
            'total_daily_limit' => 0,
            'total_sent_today' => 0
        ];
    }
}
