<?php
declare(strict_types=1);

function authAttempt(PDO $db, string $adminLogin, bool $needsSetup, string $existingHash, array $post): array
{
    $username = $post['username'] ?? '';
    $password = $post['password'] ?? '';
    $action = $post['action'] ?? '';

    if ($action === 'setup' && $needsSetup && $username === $adminLogin
        && is_string($password) && strlen($password) >= 12 && strlen($password) <= 72) {
        $db->prepare('INSERT INTO site_admin (id, password_hash) VALUES (1, ?)')
            ->execute([password_hash($password, PASSWORD_DEFAULT)]);
        return ['ok' => true, 'message' => ''];
    }

    if ($action === 'login' && !$needsSetup && $username === $adminLogin
        && is_string($password) && password_verify($password, $existingHash)) {
        return ['ok' => true, 'message' => ''];
    }

    return [
        'ok' => false,
        'message' => $needsSetup
            ? 'Нужен пароль длиной от 12 до 72 байт.'
            : 'Проверьте логин и пароль.',
    ];
}
