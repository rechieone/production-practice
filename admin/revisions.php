<?php
declare(strict_types=1);

function ensurePageRevisionsTable(PDO $db): void
{
    $db->exec(
        "CREATE TABLE IF NOT EXISTS page_revisions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            page_file VARCHAR(160) NOT NULL,
            note VARCHAR(160) NOT NULL DEFAULT '',
            html LONGTEXT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_page_revisions_file (page_file, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function pageHasRevisions(PDO $db, string $file): bool
{
    ensurePageRevisionsTable($db);
    $statement = $db->prepare('SELECT 1 FROM page_revisions WHERE page_file = ? LIMIT 1');
    $statement->execute([$file]);
    return $statement->fetchColumn() !== false;
}

function saveRevision(PDO $db, string $file, string $html, string $note = 'Публикация'): int
{
    ensurePageRevisionsTable($db);
    $statement = $db->prepare('INSERT INTO page_revisions (page_file, note, html) VALUES (?, ?, ?)');
    $statement->execute([$file, mb_substr($note, 0, 160), $html]);
    $revisionId = (int) $db->lastInsertId();

    $prune = $db->prepare(
        'DELETE FROM page_revisions
         WHERE page_file = ?
           AND id NOT IN (
               SELECT id FROM (
                   SELECT id FROM page_revisions WHERE page_file = ? ORDER BY id DESC LIMIT 30
               ) AS keep_revisions
           )'
    );
    $prune->execute([$file, $file]);

    return $revisionId;
}

function getPageRevisions(PDO $db, string $file, int $limit = 30): array
{
    ensurePageRevisionsTable($db);
    $limit = max(1, min(100, $limit));
    $statement = $db->prepare(
        'SELECT id, note, created_at, CHAR_LENGTH(html) AS chars, SHA2(html, 256) AS content_hash
         FROM page_revisions
         WHERE page_file = :file
         ORDER BY id DESC
         LIMIT :limit'
    );
    $statement->bindValue(':file', $file, PDO::PARAM_STR);
    $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function getPageRevision(PDO $db, int $id): ?array
{
    ensurePageRevisionsTable($db);
    $statement = $db->prepare('SELECT id, page_file, note, html, created_at FROM page_revisions WHERE id = :id');
    $statement->execute([':id' => $id]);
    $revision = $statement->fetch(PDO::FETCH_ASSOC);
    return $revision ?: null;
}
