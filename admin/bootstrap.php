<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

// Optional IP allowlist for the admin panel. Leave empty to allow access from any
// IP after login, or set allowed_admin_ips in admin/config.php.
$allowedAdminIps = trim(appConfigValue('allowed_admin_ips', 'ADMIN_ALLOWED_IPS', ''));
if ($allowedAdminIps !== '') {
    $ipList = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $allowedAdminIps) ?: [])));
    if ($ipList && !in_array($_SERVER['REMOTE_ADDR'] ?? '', $ipList, true)) {
        http_response_code(403);
        exit;
    }
}

define('ADMIN_ROOT', __DIR__);
define('SITE_ROOT', dirname(__DIR__));

header('Cache-Control: no-store');
$isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
    || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
session_start([
    'use_strict_mode' => 1,
    'cookie_httponly' => 1,
    'cookie_samesite' => 'Strict',
    'cookie_secure' => $isHttps,
]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

require_once ADMIN_ROOT . '/brief-view.php';
require_once ADMIN_ROOT . '/audit.php';
require_once ADMIN_ROOT . '/revisions.php';
require_once ADMIN_ROOT . '/requests-lib.php';
require_once ADMIN_ROOT . '/site-chrome.php';
require_once ADMIN_ROOT . '/stats.php';
require_once ADMIN_ROOT . '/page-files.php';
require_once ADMIN_ROOT . '/media.php';
require_once ADMIN_ROOT . '/controllers/auth-controller.php';
require_once ADMIN_ROOT . '/controllers/requests-controller.php';
require_once ADMIN_ROOT . '/controllers/settings-controller.php';
require_once ADMIN_ROOT . '/controllers/editor-controller.php';
require_once ADMIN_ROOT . '/controllers/media-controller.php';
require_once ADMIN_ROOT . '/controllers/chrome-controller.php';
