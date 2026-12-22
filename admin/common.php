<?php
declare(strict_types=1);

function appConfig(): array
{
    static $config = null;
    if ($config === null) {
        $config = [];
        $path = __DIR__ . '/config.php';
        if (is_file($path)) {
            $loaded = require $path;
            if (is_array($loaded)) {
                $config = $loaded;
            }
        }
    }
    return $config;
}

function appConfigValue(string $key, string $envName, string $default = ''): string
{
    $config = appConfig();
    if (isset($config[$key]) && is_scalar($config[$key])) {
        return (string) $config[$key];
    }
    $env = getenv($envName);
    return $env === false || $env === '' ? $default : (string) $env;
}

function database(): PDO
{
    return new PDO(
        appConfigValue('db_dsn', 'RENATA_DB_DSN', 'mysql:host=127.0.0.1;dbname=videocontrol_ai_site;charset=utf8mb4'),
        appConfigValue('db_user', 'RENATA_DB_USER', 'root'),
        appConfigValue('db_password', 'RENATA_DB_PASSWORD', ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
}

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function is_json_request(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}
