<?php
declare(strict_types=1);

function chromePostString(array $post, string $key): string
{
    $value = $post[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function chromePostList(array $post, string $key): array
{
    $value = $post[$key] ?? [];
    return is_array($value) ? array_values($value) : [];
}

function normalizeChromeLinks(array $labels, array $urls, string $context, array &$errors): array
{
    $links = [];
    $count = max(count($labels), count($urls));
    for ($index = 0; $index < $count; $index++) {
        $label = is_string($labels[$index] ?? null) ? trim($labels[$index]) : '';
        $url = is_string($urls[$index] ?? null) ? trim($urls[$index]) : '';
        if ($label === '' && $url === '') {
            continue;
        }
        if ($label === '' || $url === '') {
            $errors[] = $context . ': заполните и название, и ссылку.';
            continue;
        }
        if (mb_strlen($label) > 120) {
            $errors[] = $context . ': название слишком длинное (до 120 символов).';
            continue;
        }
        if (!isAllowedChromeUrl($url)) {
            $errors[] = $context . ': недопустимая ссылка «' . $label . '».';
            continue;
        }
        $links[] = ['label' => $label, 'url' => $url];
    }
    return $links;
}

function handleSaveChrome(PDO $db, array $post): array
{
    $current = getSiteChrome($db);
    $errors = [];

    $ctaLabel = chromePostString($post, 'header_cta_label');
    $ctaUrl = chromePostString($post, 'header_cta_url');
    if ($ctaLabel === '' || mb_strlen($ctaLabel) > 80) {
        $errors[] = 'Кнопка в шапке: укажите текст до 80 символов.';
    }
    if (!isAllowedChromeUrl($ctaUrl)) {
        $errors[] = 'Кнопка в шапке: укажите корректную ссылку.';
    }

    $headerMenu = normalizeChromeLinks(
        chromePostList($post, 'header_menu_label'),
        chromePostList($post, 'header_menu_url'),
        'Меню в шапке',
        $errors
    );
    if (!$headerMenu) {
        $errors[] = 'Меню в шапке: добавьте хотя бы один пункт.';
    }

    $footerDescription = chromePostString($post, 'footer_description');
    if (mb_strlen($footerDescription) > 600) {
        $errors[] = 'Описание в подвале: не более 600 символов.';
    }

    $footerGroups = [];
    for ($groupIndex = 0; $groupIndex < 3; $groupIndex++) {
        $title = chromePostString($post, 'footer_group_title_' . $groupIndex);
        if ($title === '' || mb_strlen($title) > 80) {
            $errors[] = 'Подвал, колонка ' . ($groupIndex + 1) . ': укажите заголовок до 80 символов.';
        }
        $links = normalizeChromeLinks(
            chromePostList($post, 'footer_group_' . $groupIndex . '_label'),
            chromePostList($post, 'footer_group_' . $groupIndex . '_url'),
            'Подвал, колонка «' . ($title !== '' ? $title : ($groupIndex + 1)) . '»',
            $errors
        );
        $footerGroups[] = ['title' => $title, 'links' => $links];
    }

    $copyright = chromePostString($post, 'footer_copyright');
    $privacyLabel = chromePostString($post, 'footer_privacy_label');
    $privacyUrl = chromePostString($post, 'footer_privacy_url');
    $credits = chromePostString($post, 'footer_credits');
    if (mb_strlen($copyright) > 300) {
        $errors[] = 'Копирайт: не более 300 символов.';
    }
    if ($privacyLabel === '' || mb_strlen($privacyLabel) > 160) {
        $errors[] = 'Ссылка на политику: укажите текст до 160 символов.';
    }
    if (!isAllowedChromeUrl($privacyUrl)) {
        $errors[] = 'Ссылка на политику: укажите корректный адрес.';
    }
    if (mb_strlen($credits) > 300) {
        $errors[] = 'Подпись разработчика: не более 300 символов.';
    }

    $submitted = [
        'header_cta_label' => $ctaLabel,
        'header_cta_url' => $ctaUrl,
        'header_menu' => $headerMenu,
        'footer_description' => $footerDescription,
        'footer_groups' => $footerGroups,
        'footer_copyright' => $copyright,
        'footer_privacy_label' => $privacyLabel,
        'footer_privacy_url' => $privacyUrl,
        'footer_credits' => $credits,
        'head_scripts' => $current['head_scripts'] ?? '',
        'body_scripts' => $current['body_scripts'] ?? '',
    ];

    if ($errors) {
        return [
            'errors' => $errors,
            'old' => $submitted,
            'message' => implode(' ', array_slice($errors, 0, 3)),
            'flash' => null,
            'redirect' => null,
        ];
    }

    saveSiteChrome($db, $submitted);
    logAudit($db, 'chrome_save', 'Обновлены настройки шапки и подвала сайта');

    return [
        'errors' => [],
        'old' => null,
        'message' => '',
        'flash' => 'Настройки шапки и подвала сохранены.',
        'redirect' => './?section=chrome',
    ];
}

function handleSaveScripts(PDO $db, array $post): array
{
    $current = getSiteChrome($db);
    $headScripts = (string) ($post['head_scripts'] ?? '');
    $bodyScripts = (string) ($post['body_scripts'] ?? '');
    if (!is_string($post['head_scripts'] ?? null)) {
        $headScripts = '';
    }
    if (!is_string($post['body_scripts'] ?? null)) {
        $bodyScripts = '';
    }
    $errors = [];
    if (strlen($headScripts) > 20000) {
        $errors[] = 'Код для <head> слишком длинный (до 20 000 символов).';
    }
    if (strlen($bodyScripts) > 20000) {
        $errors[] = 'Код перед </body> слишком длинный (до 20 000 символов).';
    }
    $submitted = $current;
    $submitted['head_scripts'] = $headScripts;
    $submitted['body_scripts'] = $bodyScripts;
    if ($errors) {
        return [
            'errors' => $errors,
            'old' => $submitted,
            'message' => implode(' ', $errors),
            'flash' => null,
            'redirect' => null,
        ];
    }
    saveSiteChrome($db, $submitted);
    logAudit($db, 'scripts_save', 'Обновлены скрипты сайта');
    return [
        'errors' => [],
        'old' => null,
        'message' => '',
        'flash' => 'Скрипты сайта сохранены.',
        'redirect' => './?section=scripts',
    ];
}
