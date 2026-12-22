<?php
declare(strict_types=1);

function handleMediaUpload(array $files, ?PDO $db = null): array
{
    $result = uploadMediaFile($files);
    if ($result['ok']) {
        if ($db) {
            logAudit($db, 'media_upload', 'Загружен файл ' . $result['item']['path']);
        }
        return [
            'http' => 200,
            'payload' => [
                'ok' => true,
                'item' => $result['item'],
                'message' => 'Файл загружен и добавлен в медиатеку.',
            ],
        ];
    }
    return [
        'http' => (int) ($result['http'] ?? 422),
        'payload' => [
            'ok' => false,
            'message' => $result['message'] ?? 'Не удалось загрузить файл.',
        ],
    ];
}

function handleMediaDelete(?PDO $db, array $post): array
{
    $path = is_string($post['path'] ?? null) ? trim($post['path']) : '';
    if (!preg_match('~^(img|video)/[A-Za-z0-9._-]+$~D', $path) || str_contains($path, '..')) {
        return ['message' => 'Некорректный путь к файлу.', 'flash' => null, 'redirect' => null];
    }
    $fullPath = mediaRoot() . '/' . $path;
    if (!is_file($fullPath)) {
        return ['message' => 'Файл не найден. Возможно, он уже удалён.', 'flash' => null, 'redirect' => null];
    }
    $usage = mediaUsageMap();
    $pages = $usage[$path] ?? [];
    if ($pages) {
        return [
            'message' => 'Файл используется на страницах: ' . implode(', ', array_slice($pages, 0, 5)) . '. Сначала уберите ссылки на него.',
            'flash' => null,
            'redirect' => null,
        ];
    }
    if (!@unlink($fullPath)) {
        return ['message' => 'Не удалось удалить файл. Проверьте права доступа к папке.', 'flash' => null, 'redirect' => null];
    }
    if ($db) {
        logAudit($db, 'media_delete', 'Удалён файл ' . $path);
    }
    return ['message' => '', 'flash' => 'Файл ' . $path . ' удалён.', 'redirect' => './?section=media'];
}
