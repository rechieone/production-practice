<?php
declare(strict_types=1);

function ensureRequestSchema(PDO $db): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }
    $columns = [
        'updated_at' => 'ALTER TABLE contact_requests ADD COLUMN updated_at TIMESTAMP NULL DEFAULT NULL AFTER created_at',
        'manager' => "ALTER TABLE contact_requests ADD COLUMN manager VARCHAR(120) NOT NULL DEFAULT '' AFTER status",
        'note' => 'ALTER TABLE contact_requests ADD COLUMN note TEXT NULL AFTER manager',
    ];
    foreach ($columns as $column => $alterSql) {
        $check = $db->prepare('SHOW COLUMNS FROM contact_requests LIKE ?');
        $check->execute([$column]);
        if ($check->fetchColumn() === false) {
            $db->exec($alterSql);
        }
    }
    $db->exec(
        "CREATE TABLE IF NOT EXISTS request_status_history (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            request_id BIGINT UNSIGNED NOT NULL,
            old_status VARCHAR(30) NOT NULL DEFAULT '',
            new_status VARCHAR(30) NOT NULL,
            changed_by VARCHAR(60) NOT NULL DEFAULT 'admin',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_request_history_request (request_id, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $ensured = true;
}

function logRequestStatusChange(PDO $db, int $requestId, string $oldStatus, string $newStatus, string $changedBy = 'admin'): void
{
    ensureRequestSchema($db);
    $statement = $db->prepare('INSERT INTO request_status_history (request_id, old_status, new_status, changed_by) VALUES (?, ?, ?, ?)');
    $statement->execute([$requestId, $oldStatus, $newStatus, $changedBy]);
}

function getRequestHistory(PDO $db, int $requestId): array
{
    ensureRequestSchema($db);
    $statement = $db->prepare('SELECT id, old_status, new_status, changed_by, created_at FROM request_status_history WHERE request_id = :id ORDER BY id DESC LIMIT 50');
    $statement->execute([':id' => $requestId]);
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function exportRequestsCsv(PDO $db): never
{
    ensureRequestSchema($db);
    $rows = $db->query(
        'SELECT id, created_at, name, phone, email, source, status, manager, note, message
         FROM contact_requests ORDER BY id DESC'
    )->fetchAll(PDO::FETCH_ASSOC);
    $statuses = ['new' => 'Новая', 'in_progress' => 'В работе', 'closed' => 'Закрыта'];
    $sources = ['brief' => 'Бриф', 'contact' => 'Форма контактов'];

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="requests-' . date('Y-m-d-His') . '.csv"');
    header('Cache-Control: no-store');
    $output = fopen('php://output', 'wb');
    if ($output === false) {
        exit;
    }
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['ID', 'Дата', 'Имя', 'Телефон', 'Email', 'Источник', 'Статус', 'Ответственный', 'Заметка', 'Сообщение']);
    foreach ($rows as $row) {
        fputcsv($output, [
            $row['id'],
            $row['created_at'],
            $row['name'],
            $row['phone'],
            $row['email'],
            $sources[$row['source']] ?? $row['source'],
            $statuses[$row['status']] ?? $row['status'],
            $row['manager'] ?? '',
            $row['note'] ?? '',
            $row['message'],
        ]);
    }
    fclose($output);
    exit;
}
