<?php
declare(strict_types=1);

function ensureAuditTable(PDO $db): void
{
    $db->exec(
        "CREATE TABLE IF NOT EXISTS admin_audit_log (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            admin_login VARCHAR(60) NOT NULL DEFAULT 'admin',
            action VARCHAR(80) NOT NULL,
            details VARCHAR(500) NOT NULL DEFAULT '',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_audit_created (created_at, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function logAudit(PDO $db, string $action, string $details = '', string $adminLogin = 'admin'): void
{
    try {
        ensureAuditTable($db);
        $statement = $db->prepare('INSERT INTO admin_audit_log (admin_login, action, details) VALUES (?, ?, ?)');
        $statement->execute([$adminLogin, mb_substr($action, 0, 80), mb_substr($details, 0, 500)]);
    } catch (Throwable $error) {
        error_log('Audit log failed: ' . $error->getMessage());
    }
}

function getAuditLog(PDO $db, int $limit = 100): array
{
    ensureAuditTable($db);
    $limit = max(1, min(500, $limit));
    $statement = $db->prepare('SELECT id, admin_login, action, details, created_at FROM admin_audit_log ORDER BY id DESC LIMIT :limit');
    $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}
