<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

final class SubscriberManager {
    public static function getAll(int $limit = 50, int $offset = 0, string $status = 'all', string $search = ''): array {
        $pdo = Database::getConnection();
        $where = [];
        $params = [];

        if ($status !== 'all' && in_array($status, ['active', 'unsubscribed', 'bounced'], true)) {
            $where[] = "status = :status";
            $params['status'] = $status;
        }

        if (!empty($search)) {
            $where[] = "(email LIKE :search_email OR name LIKE :search_name)";
            $params['search_email'] = '%' . $search . '%';
            $params['search_name'] = '%' . $search . '%';
        }

        $whereClause = !empty($where) ? "WHERE " . implode(' AND ', $where) : "";
        $sql = "SELECT * FROM subscribers {$whereClause} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function count(string $status = 'all', string $search = ''): int {
        $pdo = Database::getConnection();
        $where = [];
        $params = [];

        if ($status !== 'all' && in_array($status, ['active', 'unsubscribed', 'bounced'], true)) {
            $where[] = "status = :status";
            $params['status'] = $status;
        }

        if (!empty($search)) {
            $where[] = "(email LIKE :search_email OR name LIKE :search_name)";
            $params['search_email'] = '%' . $search . '%';
            $params['search_name'] = '%' . $search . '%';
        }

        $whereClause = !empty($where) ? "WHERE " . implode(' AND ', $where) : "";
        $sql = "SELECT COUNT(*) FROM subscribers {$whereClause}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public static function getStats(): array {
        $pdo = Database::getConnection();
        $sql = "SELECT COUNT(*) AS total,
                       COALESCE(SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END), 0) AS active,
                       COALESCE(SUM(CASE WHEN status = 'unsubscribed' THEN 1 ELSE 0 END), 0) AS unsubscribed,
                       COALESCE(SUM(CASE WHEN status = 'bounced' THEN 1 ELSE 0 END), 0) AS bounced
                FROM subscribers";
        return $pdo->query($sql)->fetch() ?: ['total' => 0, 'active' => 0, 'unsubscribed' => 0, 'bounced' => 0];
    }

    public static function save(array $data, ?int $id = null): int {
        $pdo = Database::getConnection();
        if ($id) {
            $stmt = $pdo->prepare("UPDATE subscribers SET email = :email, name = :name, status = :status WHERE id = :id");
            $stmt->execute([
                'email' => trim($data['email']),
                'name' => trim($data['name'] ?? ''),
                'status' => $data['status'] ?? 'active',
                'id' => $id
            ]);
            return $id;
        } else {
            $token = bin2hex(random_bytes(16));
            $stmt = $pdo->prepare("INSERT INTO subscribers (email, name, status, unsubscribe_token) VALUES (:email, :name, :status, :token)");
            $stmt->execute([
                'email' => trim($data['email']),
                'name' => trim($data['name'] ?? ''),
                'status' => $data['status'] ?? 'active',
                'token' => $token
            ]);
            return (int)$pdo->lastInsertId();
        }
    }

    public static function delete(int $id): bool {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM subscribers WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public static function unsubscribeByToken(string $token): bool {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE subscribers SET status = 'unsubscribed' WHERE unsubscribe_token = :token");
        $stmt->execute(['token' => $token]);
        return $stmt->rowCount() > 0;
    }

    public static function importCsv(string $filePath): array {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            throw new RuntimeException("File CSV tidak dapat dibaca.");
        }

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException("Gagal membuka file CSV.");
        }

        // BOM removal check
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $header = fgetcsv($handle, 0, ',', '"', '\\');
        if (!$header) {
            fclose($handle);
            throw new RuntimeException("Format CSV kosong atau tidak valid.");
        }

        $emailCol = null;
        $nameCol = null;
        foreach ($header as $idx => $col) {
            $clean = strtolower(trim((string)$col));
            if (in_array($clean, ['email', 'e-mail', 'alamat email'], true)) {
                $emailCol = $idx;
            } elseif (in_array($clean, ['name', 'nama', 'nama lengkap', 'full name'], true)) {
                $nameCol = $idx;
            }
        }

        if ($emailCol === null) {
            fclose($handle);
            throw new RuntimeException("Kolom 'email' tidak ditemukan pada baris header CSV.");
        }

        $pdo = Database::getConnection();
        $batch = [];
        $totalRows = 0;
        $validRows = 0;
        $skippedRows = 0;
        $batchSize = 500;

        $insertSql = "INSERT IGNORE INTO subscribers (email, name, unsubscribe_token, status) VALUES ";

        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            $totalRows++;
            $rawEmail = isset($row[$emailCol]) ? trim((string)$row[$emailCol]) : '';
            $rawName = ($nameCol !== null && isset($row[$nameCol])) ? trim((string)$row[$nameCol]) : '';

            if (empty($rawEmail) || !filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) {
                $skippedRows++;
                continue;
            }

            $token = bin2hex(random_bytes(16));
            $batch[] = [
                'email' => mb_substr($rawEmail, 0, 150),
                'name' => mb_substr($rawName, 0, 100),
                'token' => $token
            ];

            if (count($batch) >= $batchSize) {
                $inserted = self::insertBatch($pdo, $batch);
                $validRows += $inserted;
                $batch = [];
            }
        }

        if (!empty($batch)) {
            $inserted = self::insertBatch($pdo, $batch);
            $validRows += $inserted;
        }

        fclose($handle);

        return [
            'total' => $totalRows,
            'imported' => $validRows,
            'skipped' => $skippedRows
        ];
    }

    private static function insertBatch(PDO $pdo, array $items): int {
        if (empty($items)) {
            return 0;
        }

        $placeholders = [];
        $values = [];
        foreach ($items as $item) {
            $placeholders[] = "(?, ?, ?, 'active')";
            $values[] = $item['email'];
            $values[] = $item['name'];
            $values[] = $item['token'];
        }

        $sql = "INSERT IGNORE INTO subscribers (email, name, unsubscribe_token, status) VALUES " . implode(',', $placeholders);
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($values);
            $count = $stmt->rowCount();
            $pdo->commit();
            return $count;
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log("Batch insert failed: " . $e->getMessage());
            return 0;
        }
    }

    public static function exportCsv(string $status = 'all'): void {
        $pdo = Database::getConnection();

        $whereClause = "";
        $params = [];
        if ($status !== 'all' && in_array($status, ['active', 'unsubscribed', 'bounced'], true)) {
            $whereClause = "WHERE status = :status";
            $params['status'] = $status;
        }

        if (ob_get_level()) {
            ob_end_clean();
        }

        $filename = "subscribers_export_" . date('Ymd_His') . ".csv";
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['email', 'name', 'status', 'created_at'], ',', '"', '\\');

        $stmt = $pdo->prepare("SELECT email, name, status, created_at FROM subscribers {$whereClause} ORDER BY id ASC");
        $stmt->execute($params);

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($out, [
                $row['email'],
                $row['name'],
                $row['status'],
                $row['created_at']
            ], ',', '"', '\\');
        }

        fclose($out);
        exit;
    }
}
