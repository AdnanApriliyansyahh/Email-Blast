<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/SubscriberManager.php';
require_once __DIR__ . '/WaGatewayManager.php';

final class WaQueueManager {
    private static bool $schemaChecked = false;

    public static function ensureSchema(): void {
        if (self::$schemaChecked) return;
        try {
            SubscriberManager::ensureSchema();
            WaGatewayManager::ensureSchema();

            $pdo = Database::getConnection();
            $pdo->exec("CREATE TABLE IF NOT EXISTS `wa_campaigns` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `title` VARCHAR(150) NOT NULL,
                `message_text` LONGTEXT NOT NULL,
                `media_type` ENUM('none', 'image', 'document') NOT NULL DEFAULT 'none',
                `media_url` VARCHAR(500) NULL,
                `media_caption` VARCHAR(255) NULL,
                `total_recipients` INT DEFAULT 0,
                `sent_count` INT DEFAULT 0,
                `failed_count` INT DEFAULT 0,
                `status` ENUM('draft', 'queued', 'processing', 'completed', 'paused') NOT NULL DEFAULT 'draft',
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS `wa_queue` (
                `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                `wa_campaign_id` INT NOT NULL,
                `subscriber_id` INT NOT NULL,
                `wa_gateway_id` INT NULL,
                `status` ENUM('pending', 'processing', 'sent', 'failed', 'exhausted') NOT NULL DEFAULT 'pending',
                `attempts` INT DEFAULT 0,
                `error_message` TEXT NULL,
                `sent_at` DATETIME NULL,
                FOREIGN KEY (`wa_campaign_id`) REFERENCES `wa_campaigns`(`id`) ON DELETE CASCADE,
                FOREIGN KEY (`subscriber_id`) REFERENCES `subscribers`(`id`) ON DELETE CASCADE,
                FOREIGN KEY (`wa_gateway_id`) REFERENCES `wa_gateways`(`id`) ON DELETE SET NULL,
                INDEX `idx_wa_queue_status` (`status`, `wa_campaign_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            self::$schemaChecked = true;
        } catch (Throwable $e) {
            // Silently continue
        }
    }

    public static function createCampaign(array $data): int {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $mediaType = in_array($data['media_type'] ?? 'none', ['none', 'image', 'document'], true) ? $data['media_type'] : 'none';
        $mediaUrl = ($mediaType !== 'none' && !empty($data['media_url'])) ? trim($data['media_url']) : null;

        $stmt = $pdo->prepare("INSERT INTO wa_campaigns (title, message_text, media_type, media_url, media_caption, status)
                               VALUES (:title, :message_text, :media_type, :media_url, :media_caption, 'draft')");
        $stmt->execute([
            'title' => trim($data['title']),
            'message_text' => $data['message_text'],
            'media_type' => $mediaType,
            'media_url' => $mediaUrl,
            'media_caption' => trim($data['media_caption'] ?? '')
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function updateCampaign(int $id, array $data): bool {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $mediaType = in_array($data['media_type'] ?? 'none', ['none', 'image', 'document'], true) ? $data['media_type'] : 'none';
        $mediaUrl = ($mediaType !== 'none' && !empty($data['media_url'])) ? trim($data['media_url']) : null;

        $stmt = $pdo->prepare("UPDATE wa_campaigns
                               SET title = :title, message_text = :message_text, media_type = :media_type,
                                   media_url = :media_url, media_caption = :media_caption
                               WHERE id = :id");
        return $stmt->execute([
            'title' => trim($data['title']),
            'message_text' => $data['message_text'],
            'media_type' => $mediaType,
            'media_url' => $mediaUrl,
            'media_caption' => trim($data['media_caption'] ?? ''),
            'id' => $id
        ]);
    }

    public static function getCampaign(int $id): ?array {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM wa_campaigns WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function getAllCampaigns(): array {
        self::ensureSchema();
        $pdo = Database::getConnection();
        return $pdo->query("SELECT * FROM wa_campaigns ORDER BY id DESC")->fetchAll();
    }

    public static function deleteCampaign(int $id): bool {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM wa_campaigns WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public static function populateQueue(int $campaignId): int {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $deleteStmt = $pdo->prepare("DELETE FROM wa_queue WHERE wa_campaign_id = :cid");
            $deleteStmt->execute(['cid' => $campaignId]);

            $sql = "INSERT INTO wa_queue (wa_campaign_id, subscriber_id, status)
                    SELECT :cid, id, 'pending'
                    FROM subscribers
                    WHERE status = 'active' AND phone IS NOT NULL AND phone != ''";
            $insertStmt = $pdo->prepare($sql);
            $insertStmt->execute(['cid' => $campaignId]);
            $count = $insertStmt->rowCount();

            $updateStmt = $pdo->prepare("UPDATE wa_campaigns
                                         SET total_recipients = :total, sent_count = 0, failed_count = 0, status = 'queued'
                                         WHERE id = :cid");
            $updateStmt->execute(['total' => $count, 'cid' => $campaignId]);

            $pdo->commit();
            return $count;
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log("Populate WA queue failed: " . $e->getMessage());
            throw $e;
        }
    }

    public static function getQueueStats(?int $campaignId = null): array {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $where = $campaignId ? "WHERE wa_campaign_id = :cid" : "";
        $sql = "SELECT COUNT(*) AS total,
                       COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending,
                       COALESCE(SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END), 0) AS processing,
                       COALESCE(SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END), 0) AS sent,
                       COALESCE(SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END), 0) AS failed,
                       COALESCE(SUM(CASE WHEN status = 'exhausted' THEN 1 ELSE 0 END), 0) AS exhausted
                FROM wa_queue {$where}";
        $stmt = $pdo->prepare($sql);
        if ($campaignId) {
            $stmt->execute(['cid' => $campaignId]);
        } else {
            $stmt->execute();
        }
        return $stmt->fetch() ?: ['total' => 0, 'pending' => 0, 'processing' => 0, 'sent' => 0, 'failed' => 0, 'exhausted' => 0];
    }

    public static function getPendingItems(int $limit = 5, ?int $campaignId = null): array {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $where = ["q.status = 'pending'"];
        $params = [];

        if ($campaignId) {
            $where[] = "q.wa_campaign_id = :cid";
            $params['cid'] = $campaignId;
        }

        $whereClause = implode(' AND ', $where);
        $sql = "SELECT q.id AS queue_id, q.wa_campaign_id AS campaign_id, q.subscriber_id, q.attempts,
                       s.phone, s.email, s.name, s.unsubscribe_token,
                       c.title AS campaign_title, c.message_text, c.media_type, c.media_url, c.media_caption
                FROM wa_queue q
                JOIN subscribers s ON q.subscriber_id = s.id
                JOIN wa_campaigns c ON q.wa_campaign_id = c.id
                WHERE {$whereClause} AND s.status = 'active' AND s.phone IS NOT NULL AND s.phone != ''
                ORDER BY q.id ASC
                LIMIT {$limit}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function markItemStatus(int $queueId, string $status, ?int $gatewayId = null, ?string $error = null): void {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $fields = ["status = :status", "attempts = attempts + 1"];
        $params = ['status' => $status, 'qid' => $queueId];

        if ($gatewayId !== null) {
            $fields[] = "wa_gateway_id = :gw_id";
            $params['gw_id'] = $gatewayId;
        }

        if ($status === 'sent') {
            $fields[] = "sent_at = NOW()";
            $fields[] = "error_message = NULL";
        } elseif ($error !== null) {
            $fields[] = "error_message = :err";
            $params['err'] = mb_substr($error, 0, 1000);
        }

        $sql = "UPDATE wa_queue SET " . implode(', ', $fields) . " WHERE id = :qid";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }

    public static function syncCampaignStats(int $campaignId): void {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT
                                 COALESCE(SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END), 0) AS sent,
                                 COALESCE(SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END), 0) AS failed,
                                 COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending,
                                 COALESCE(SUM(CASE WHEN status = 'exhausted' THEN 1 ELSE 0 END), 0) AS exhausted
                               FROM wa_queue WHERE wa_campaign_id = :cid");
        $stmt->execute(['cid' => $campaignId]);
        $stats = $stmt->fetch();

        $sent = (int)($stats['sent'] ?? 0);
        $failed = (int)($stats['failed'] ?? 0);
        $pending = (int)($stats['pending'] ?? 0);
        $exhausted = (int)($stats['exhausted'] ?? 0);

        $newStatus = 'processing';
        if ($exhausted > 0 && $pending === 0) {
            $newStatus = 'paused';
        } elseif ($pending === 0 && $exhausted === 0 && ($sent > 0 || $failed > 0)) {
            $newStatus = 'completed';
        }

        $up = $pdo->prepare("UPDATE wa_campaigns SET sent_count = :sent, failed_count = :failed, status = :st WHERE id = :cid");
        $up->execute([
            'sent' => $sent,
            'failed' => $failed,
            'st' => $newStatus,
            'cid' => $campaignId
        ]);
    }

    public static function reactivateExhaustedItems(): int {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $stmt = $pdo->exec("UPDATE wa_queue SET status = 'pending' WHERE status = 'exhausted'");
        $count = (int)$stmt;
        if ($count > 0) {
            $pdo->exec("UPDATE wa_campaigns SET status = 'processing' WHERE status = 'paused'");
        }
        return $count;
    }

    public static function markRemainingExhausted(?int $campaignId = null): int {
        self::ensureSchema();
        $pdo = Database::getConnection();
        $where = "status IN ('pending', 'processing')";
        $params = [];
        if ($campaignId) {
            $where .= " AND wa_campaign_id = :cid";
            $params['cid'] = $campaignId;
        }
        $stmt = $pdo->prepare("UPDATE wa_queue SET status = 'exhausted' WHERE {$where}");
        $stmt->execute($params);
        return $stmt->rowCount();
    }
}
