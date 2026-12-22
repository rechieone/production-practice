<?php
declare(strict_types=1);

function handleRequestStatus(PDO $db, array $post, array $statuses): array
{
    ensureRequestSchema($db);
    $id = filter_var($post['request_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $status = $post['status'] ?? '';
    if (!$id || !is_string($status) || !isset($statuses[$status])) {
        return [
            'ok' => false,
            'http' => 422,
            'message' => 'Некорректный номер заявки или статус.',
        ];
    }

    $currentStatement = $db->prepare('SELECT status FROM contact_requests WHERE id = ?');
    $currentStatement->execute([$id]);
    $currentStatus = $currentStatement->fetchColumn();
    if ($currentStatus === false) {
        return [
            'ok' => false,
            'http' => 404,
            'message' => 'Заявка не найдена.',
        ];
    }

    if ($currentStatus !== $status) {
        $statement = $db->prepare('UPDATE contact_requests SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $statement->execute([$status, $id]);
        logRequestStatusChange($db, (int) $id, (string) $currentStatus, $status);
        logAudit($db, 'request_status', 'Заявка #' . (int) $id . ': ' . ($statuses[$currentStatus] ?? $currentStatus) . ' — ' . $statuses[$status]);
    }

    $newCount = (int) $db->query("SELECT COUNT(*) FROM contact_requests WHERE status = 'new'")->fetchColumn();

    return [
        'ok' => true,
        'http' => 200,
        'id' => (int) $id,
        'status' => $status,
        'statusLabel' => $statuses[$status],
        'newCount' => $newCount,
        'message' => 'Статус сохранён: ' . $statuses[$status],
        'flash' => 'Статус сохранён.',
        'redirect' => './?section=requests&id=' . (int) $id . '#request-detail',
    ];
}

function handleRequestMeta(PDO $db, array $post): array
{
    ensureRequestSchema($db);
    $id = filter_var($post['request_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) {
        return ['ok' => false, 'http' => 422, 'message' => 'Некорректный номер заявки.'];
    }
    $exists = $db->prepare('SELECT 1 FROM contact_requests WHERE id = ?');
    $exists->execute([$id]);
    if ($exists->fetchColumn() === false) {
        return ['ok' => false, 'http' => 404, 'message' => 'Заявка не найдена.'];
    }

    $manager = editorInputValue($post, 'manager');
    $note = editorInputValue($post, 'note');
    if (mb_strlen($manager) > 120) {
        return ['ok' => false, 'http' => 422, 'message' => 'Имя ответственного слишком длинное (до 120 символов).'];
    }
    if (mb_strlen($note) > 2000) {
        return ['ok' => false, 'http' => 422, 'message' => 'Заметка слишком длинная (до 2000 символов).'];
    }

    $statement = $db->prepare('UPDATE contact_requests SET manager = ?, note = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
    $statement->execute([$manager, $note, $id]);
    logAudit($db, 'request_meta', 'Заявка #' . (int) $id . ': обновлены ответственный и заметка');

    return [
        'ok' => true,
        'http' => 200,
        'id' => (int) $id,
        'manager' => $manager,
        'note' => $note,
        'message' => 'Заметка и ответственный сохранены.',
        'flash' => 'Заметка и ответственный сохранены.',
        'redirect' => './?section=requests&id=' . (int) $id . '#request-detail',
    ];
}
