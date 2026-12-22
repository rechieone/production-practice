<?php
declare(strict_types=1);

function ensureSiteChromeTable(PDO $db): void
{
    $db->exec(
        "CREATE TABLE IF NOT EXISTS site_chrome (
            id TINYINT UNSIGNED PRIMARY KEY,
            settings_json LONGTEXT NOT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function defaultSiteChrome(): array
{
    return [
        'header_cta_label' => 'Обсудить задачу',
        'header_cta_url' => 'brief.html',
        'header_menu' => [
            ['label' => 'Как это работает', 'url' => 'kak-eto-rabotaet.html'],
            ['label' => 'Отрасли', 'url' => 'sklady.html'],
            ['label' => 'Возможности', 'url' => 'vozmozhnosti.html'],
            ['label' => 'Статьи', 'url' => 'stati.html'],
            ['label' => 'О компании', 'url' => 'o-kompanii.html'],
            ['label' => 'Контакты', 'url' => 'kontakty.html'],
        ],
        'footer_description' => 'Интеллектуальная система видеоаналитики и собственное приложение мониторинга для предприятий России и СНГ.',
        'footer_groups' => [
            [
                'title' => 'Отрасли',
                'links' => [
                    ['label' => 'Склады и логистика', 'url' => 'sklady.html'],
                    ['label' => 'Производство и цеха', 'url' => 'proizvodstvo.html'],
                    ['label' => 'Розничные магазины', 'url' => 'magaziny.html'],
                    ['label' => 'Сельское хозяйство', 'url' => 'selskoe-khozyaystvo.html'],
                ],
            ],
            [
                'title' => 'Платформа',
                'links' => [
                    ['label' => 'Возможности системы', 'url' => 'vozmozhnosti.html'],
                    ['label' => 'Как это работает', 'url' => 'kak-eto-rabotaet.html'],
                    ['label' => 'Статьи и исследования', 'url' => 'stati.html'],
                    ['label' => 'О компании', 'url' => 'o-kompanii.html'],
                ],
            ],
            [
                'title' => 'Связаться с нами',
                'links' => [
                    ['label' => 'Офисы и карта проезда', 'url' => 'kontakty.html'],
                    ['label' => 'Посмотреть возможности', 'url' => 'vozmozhnosti.html'],
                ],
            ],
        ],
        'footer_copyright' => '© 2026 Видеоконтроль.ИИ. Все права защищены.',
        'footer_privacy_label' => 'Политика обработки персональных данных',
        'footer_privacy_url' => 'politika.html',
        'footer_credits' => 'Сайт разработан: [название]',
        'head_scripts' => '',
        'body_scripts' => '',
    ];
}

function normalizeSiteChrome(array $settings): array
{
    $defaults = defaultSiteChrome();
    $merged = array_replace($defaults, $settings);
    if (!is_array($merged['header_menu'])) {
        $merged['header_menu'] = $defaults['header_menu'];
    }
    if (!is_array($merged['footer_groups'])) {
        $merged['footer_groups'] = $defaults['footer_groups'];
    }
    foreach (['header_cta_label', 'header_cta_url', 'footer_description', 'footer_copyright', 'footer_privacy_label', 'footer_privacy_url', 'footer_credits', 'head_scripts', 'body_scripts'] as $key) {
        $merged[$key] = is_string($merged[$key] ?? null) ? $merged[$key] : (string) ($defaults[$key] ?? '');
    }
    return $merged;
}

function getSiteChrome(?PDO $db): array
{
    $defaults = defaultSiteChrome();
    if (!$db) {
        return $defaults;
    }
    try {
        ensureSiteChromeTable($db);
        $raw = $db->query('SELECT settings_json FROM site_chrome WHERE id = 1')->fetchColumn();
        if (!is_string($raw) || $raw === '') {
            return $defaults;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? normalizeSiteChrome($decoded) : $defaults;
    } catch (Throwable $error) {
        return $defaults;
    }
}

function saveSiteChrome(PDO $db, array $settings): void
{
    ensureSiteChromeTable($db);
    $json = json_encode(normalizeSiteChrome($settings), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $statement = $db->prepare(
        'INSERT INTO site_chrome (id, settings_json) VALUES (1, ?)
         ON DUPLICATE KEY UPDATE settings_json = VALUES(settings_json)'
    );
    $statement->execute([$json]);
}

function isAllowedChromeUrl(string $url): bool
{
    $url = trim($url);
    if ($url === '' || strlen($url) > 300) {
        return false;
    }
    if (preg_match('~^javascript:~i', $url) || preg_match('~[\x00-\x1F\x7F]~', $url)) {
        return false;
    }
    if (preg_match('~^(?:https?:|mailto:|tel:|#|/|\./|\.\./|[a-z0-9][a-z0-9._/-]*(?:\?[^\s]*)?(?:#[^\s]*)?$)~i', $url)) {
        return true;
    }
    return false;
}
