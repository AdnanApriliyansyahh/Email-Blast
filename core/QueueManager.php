<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

final class QueueManager {
    public static function createCampaign(array $data): int {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("INSERT INTO campaigns (title, subject, body_html, status) VALUES (:title, :subject, :body_html, 'draft')");
        $stmt->execute([
            'title' => trim($data['title']),
            'subject' => trim($data['subject']),
            'body_html' => $data['body_html']
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function updateCampaign(int $id, array $data): bool {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE campaigns SET title = :title, subject = :subject, body_html = :body_html WHERE id = :id");
        return $stmt->execute([
            'title' => trim($data['title']),
            'subject' => trim($data['subject']),
            'body_html' => $data['body_html'],
            'id' => $id
        ]);
    }

    public static function getCampaign(int $id): ?array {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM campaigns WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function getAllCampaigns(): array {
        $pdo = Database::getConnection();
        return $pdo->query("SELECT * FROM campaigns ORDER BY id DESC")->fetchAll();
    }

    public static function deleteCampaign(int $id): bool {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM campaigns WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public static function populateQueue(int $campaignId): int {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $deleteStmt = $pdo->prepare("DELETE FROM email_queue WHERE campaign_id = :cid");
            $deleteStmt->execute(['cid' => $campaignId]);

            $sql = "INSERT INTO email_queue (campaign_id, subscriber_id, status)
                    SELECT :cid, id, 'pending'
                    FROM subscribers
                    WHERE status = 'active' AND email IS NOT NULL AND email != ''";
            $insertStmt = $pdo->prepare($sql);
            $insertStmt->execute(['cid' => $campaignId]);
            $count = $insertStmt->rowCount();

            $updateStmt = $pdo->prepare("UPDATE campaigns 
                                         SET total_recipients = :total, sent_count = 0, failed_count = 0, status = 'queued' 
                                         WHERE id = :cid");
            $updateStmt->execute(['total' => $count, 'cid' => $campaignId]);

            $pdo->commit();
            return $count;
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log("Populate queue failed: " . $e->getMessage());
            throw $e;
        }
    }

    public static function getQueueStats(?int $campaignId = null): array {
        $pdo = Database::getConnection();
        $where = $campaignId ? "WHERE campaign_id = :cid" : "";
        $sql = "SELECT COUNT(*) AS total,
                       COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending,
                       COALESCE(SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END), 0) AS processing,
                       COALESCE(SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END), 0) AS sent,
                       COALESCE(SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END), 0) AS failed,
                       COALESCE(SUM(CASE WHEN status = 'exhausted' THEN 1 ELSE 0 END), 0) AS exhausted
                FROM email_queue {$where}";
        $stmt = $pdo->prepare($sql);
        if ($campaignId) {
            $stmt->execute(['cid' => $campaignId]);
        } else {
            $stmt->execute();
        }
        return $stmt->fetch() ?: ['total' => 0, 'pending' => 0, 'processing' => 0, 'sent' => 0, 'failed' => 0, 'exhausted' => 0];
    }

    public static function getPendingItems(int $limit = 15, ?int $campaignId = null): array {
        $pdo = Database::getConnection();
        $where = ["q.status = 'pending'"];
        $params = [];

        if ($campaignId) {
            $where[] = "q.campaign_id = :cid";
            $params['cid'] = $campaignId;
        }

        $whereClause = implode(' AND ', $where);
        $sql = "SELECT q.id AS queue_id, q.campaign_id, q.subscriber_id, q.attempts,
                       s.email, s.name, s.unsubscribe_token,
                       c.title AS campaign_title, c.subject, c.body_html
                FROM email_queue q
                JOIN subscribers s ON q.subscriber_id = s.id
                JOIN campaigns c ON q.campaign_id = c.id
                WHERE {$whereClause} AND s.status = 'active' AND s.email IS NOT NULL AND s.email != ''
                ORDER BY q.id ASC
                LIMIT {$limit}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function markItemStatus(int $queueId, string $status, ?int $smtpId = null, ?string $error = null): void {
        $pdo = Database::getConnection();
        $fields = ["status = :status", "attempts = attempts + 1"];
        $params = ['status' => $status, 'qid' => $queueId];

        if ($smtpId !== null) {
            $fields[] = "smtp_id = :smtp_id";
            $params['smtp_id'] = $smtpId;
        }

        if ($status === 'sent') {
            $fields[] = "sent_at = NOW()";
            $fields[] = "error_message = NULL";
        } elseif ($error !== null) {
            $fields[] = "error_message = :err";
            $params['err'] = mb_substr($error, 0, 1000);
        }

        $sql = "UPDATE email_queue SET " . implode(', ', $fields) . " WHERE id = :qid";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }

    public static function syncCampaignStats(int $campaignId): void {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT 
                                 COALESCE(SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END), 0) AS sent,
                                 COALESCE(SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END), 0) AS failed,
                                 COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending,
                                 COALESCE(SUM(CASE WHEN status = 'exhausted' THEN 1 ELSE 0 END), 0) AS exhausted
                               FROM email_queue WHERE campaign_id = :cid");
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

        $up = $pdo->prepare("UPDATE campaigns SET sent_count = :sent, failed_count = :failed, status = :st WHERE id = :cid");
        $up->execute([
            'sent' => $sent,
            'failed' => $failed,
            'st' => $newStatus,
            'cid' => $campaignId
        ]);
    }

    public static function reactivateExhaustedItems(): int {
        $pdo = Database::getConnection();
        $stmt = $pdo->exec("UPDATE email_queue SET status = 'pending' WHERE status = 'exhausted'");
        $count = (int)$stmt;
        if ($count > 0) {
            $pdo->exec("UPDATE campaigns SET status = 'processing' WHERE status = 'paused'");
        }
        return $count;
    }

    public static function markRemainingExhausted(?int $campaignId = null): int {
        $pdo = Database::getConnection();
        $where = "status IN ('pending', 'processing')";
        $params = [];
        if ($campaignId) {
            $where .= " AND campaign_id = :cid";
            $params['cid'] = $campaignId;
        }
        $stmt = $pdo->prepare("UPDATE email_queue SET status = 'exhausted' WHERE {$where}");
        $stmt->execute($params);
        return $stmt->rowCount();
    }
}
