<?php
declare(strict_types=1);
require __DIR__ . '/common.php';
require_once __DIR__ . '/site-chrome.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

try {
    $db = database();
    $contact = $db->query('SELECT phone, email FROM site_settings WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
    $phone = $contact['phone'] ?? null;
    if (!is_string($phone)) {
        throw new RuntimeException('Missing phone setting');
    }
    $digits = preg_replace('/[^0-9]/', '', $phone);
    echo json_encode([
        'phone' => $phone,
        'href' => 'tel:+' . $digits,
        'email' => $contact['email'] ?? '',
        'chrome' => getSiteChrome($db),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    http_response_code(503);
    echo '{}';
}
