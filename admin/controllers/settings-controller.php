<?php
declare(strict_types=1);

function handleSaveSettings(PDO $db, array $post): array
{
    $rawPhone = $post['phone'] ?? '';
    $rawEmail = $post['email'] ?? '';
    $submittedPhone = is_string($rawPhone) ? trim($rawPhone) : '';
    $submittedEmail = is_string($rawEmail) ? trim($rawEmail) : '';
    $errors = [];

    if ($submittedPhone === '') {
        $errors['phone'] = 'Укажите телефон сайта.';
    } elseif (!preg_match('/^\+[0-9 ()-]{7,39}$/D', $submittedPhone)
        || !preg_match('/^[0-9]{8,15}$/D', preg_replace('/[^0-9]/', '', $submittedPhone))) {
        $errors['phone'] = 'Укажите номер с плюсом и кодом страны, например +7 (495) 120-45-90.';
    }

    if ($submittedEmail === '') {
        $errors['email'] = 'Укажите адрес электронной почты.';
    } elseif (strlen($submittedEmail) > 254 || !filter_var($submittedEmail, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Введите корректный адрес, например info@videocontrol-ai.ru.';
    }

    if ($errors) {
        return [
            'errors' => $errors,
            'old' => ['phone' => $submittedPhone, 'email' => $submittedEmail],
            'message' => 'Проверьте выделенные поля.',
            'flash' => null,
            'redirect' => null,
        ];
    }

    $db->prepare('UPDATE site_settings SET phone = ?, email = ? WHERE id = 1')
        ->execute([$submittedPhone, $submittedEmail]);
    logAudit($db, 'settings_save', 'Обновлены контакты сайта');

    return [
        'errors' => [],
        'old' => null,
        'message' => '',
        'flash' => 'Контакты сайта сохранены.',
        'redirect' => './?section=settings',
    ];
}

function handleChangePassword(PDO $db, string $existingHash, array $post, string $adminLogin): array
{
    $currentPassword = $post['current_password'] ?? '';
    $newPassword = $post['new_password'] ?? '';
    $confirmPassword = $post['new_password_confirm'] ?? '';
    $errors = [];

    if (!is_string($currentPassword) || $currentPassword === '' || !password_verify($currentPassword, $existingHash)) {
        $errors['current_password'] = 'Текущий пароль указан неверно.';
    }
    if (!is_string($newPassword) || strlen($newPassword) < 12 || strlen($newPassword) > 72) {
        $errors['new_password'] = 'Новый пароль должен быть длиной от 12 до 72 символов.';
    } elseif (is_string($currentPassword) && $currentPassword === $newPassword) {
        $errors['new_password'] = 'Новый пароль должен отличаться от текущего.';
    }
    if (!is_string($confirmPassword) || $confirmPassword !== $newPassword) {
        $errors['new_password_confirm'] = 'Пароли не совпадают.';
    }

    if ($errors) {
        return [
            'errors' => $errors,
            'message' => 'Проверьте поля смены пароля.',
            'flash' => null,
            'redirect' => null,
        ];
    }

    $db->prepare('UPDATE site_admin SET password_hash = ? WHERE id = 1')
        ->execute([password_hash($newPassword, PASSWORD_DEFAULT)]);
    session_regenerate_id(true);
    $_SESSION['admin_login'] = $adminLogin;
    logAudit($db, 'password_change', 'Пароль администратора изменён');

    return [
        'errors' => [],
        'message' => '',
        'flash' => 'Пароль администратора изменён.',
        'redirect' => './?section=settings',
    ];
}
