<?php
declare(strict_types=1);
require_once __DIR__ . '/revisions.php';

function editorPageType(string $file): string
{
    if ($file === 'index.html') return 'Главная';
    if ($file === 'brief.html') return 'Бриф';
    if ($file === 'kontakty.html') return 'Контакты';
    if ($file === 'stati.html') return 'Каталог статей';
    if ($file === 'vozmozhnosti.html') return 'Каталог возможностей';
    if (str_starts_with($file, 'statya-')) return 'Статья';
    if (str_starts_with($file, 'vozmozhnost-')
        || in_array($file, ['kontrol-kachestva.html', 'kontrol-siz.html', 'kpp-i-pogruzka.html', 'prostoi-i-prohody.html'], true)) {
        return 'Возможность';
    }
    return 'Страница';
}

function editorPageLabel(string $file, string $html): string
{
    $labels = [
        'index.html' => 'Главная',
        'brief.html' => 'Обсудить задачу',
        'kak-eto-rabotaet.html' => 'Как это работает',
        'sklady.html' => 'Склады и логистика',
        'proizvodstvo.html' => 'Производство и цеха',
        'magaziny.html' => 'Магазины',
        'selskoe-khozyajstvo.html' => 'Сельское хозяйство',
        'vozmozhnosti.html' => 'Возможности',
        'stati.html' => 'Статьи',
        'o-kompanii.html' => 'О компании',
        'kontakty.html' => 'Контакты',
        'politika.html' => 'Политика конфиденциальности',
    ];
    if (isset($labels[$file])) {
        return $labels[$file];
    }
    if (preg_match('~<title>(.*?)</title>~is', $html, $match)) {
        $title = trim(html_entity_decode(strip_tags($match[1]), ENT_QUOTES, 'UTF-8'));
        if ($title !== '') {
            return $title;
        }
    }
    return $file;
}

function editorPages(string $section): array
{
    $pages = [];
    $root = defined('SITE_ROOT') ? SITE_ROOT : dirname(__DIR__);
    foreach (glob($root . '/*.html') as $path) {
        $file = basename($path);
        if ($file === 'otrasli.html') continue;
        $html = file_get_contents($path);
        $article = str_starts_with($file, 'statya-');
        $scenario = str_starts_with($file, 'vozmozhnost-')
            || in_array($file, ['kontrol-kachestva.html', 'kontrol-siz.html', 'kpp-i-pogruzka.html', 'prostoi-i-prohody.html'], true);
        if (($section === 'articles' && !$article) || ($section === 'features' && !$scenario)) continue;
        $pages[$file] = editorPageLabel($file, $html);
    }
    return $pages;
}

function writeEditorFile(string $path, string $html): void
{
    $temp = tempnam(dirname($path), '.editor-');
    if ($temp === false) throw new RuntimeException('Cannot prepare file');
    try {
        if (file_put_contents($temp, $html) !== strlen($html) || !rename($temp, $path)) {
            throw new RuntimeException('Cannot publish file');
        }
    } finally {
        if (is_file($temp)) unlink($temp);
    }
}

function publishEditorPage(string $section, array $data, ?PDO $db = null): string
{
    $root = defined('SITE_ROOT') ? SITE_ROOT : dirname(__DIR__);
    $file = $data['file'] ?? '';
    $html = $data['html'] ?? '';
    $version = $data['version'] ?? '';
    if (!is_string($file) || !is_string($html) || strlen($html) > 500000
        || !preg_match('~^<!doctype html>.*<main\b[^>]*>.*</main>.*</html>\s*$~is', $html)) {
        throw new InvalidArgumentException('Не удалось прочитать страницу. Откройте редактор заново.');
    }
    $lock = fopen(sys_get_temp_dir() . '/videocontrol-editor-' . hash('sha256', $root) . '.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Cannot lock editor');
    try {
        if (isset(editorPages($section)[$file])) {
            $path = $root . '/' . $file;
            if (!is_string($version) || !hash_equals(hash_file('sha256', $path), $version)) {
                throw new InvalidArgumentException('Страница уже изменилась. Откройте свежую версию перед публикацией.');
            }
            $previousHtml = file_get_contents($path);
            if ($db && !pageHasRevisions($db, $file)) {
                saveRevision($db, $file, $previousHtml !== false ? $previousHtml : '', 'Исходная версия');
            }
            writeEditorFile($path, $html);
            if ($db) {
                saveRevision($db, $file, $html, 'Публикация');
            }
            return $file;
        }

        $slug = $data['slug'] ?? '';
        if ($file !== 'new' || $section === 'pages' || !is_string($slug)
            || !preg_match('~^[a-z0-9]+(?:-[a-z0-9]+)*$~D', $slug) || strlen($slug) > 70) {
            throw new InvalidArgumentException('Для новой страницы укажите адрес латиницей, например kontrol-upakovki.');
        }
        $isArticle = $section === 'articles';
        $file = ($isArticle ? 'statya-' : 'vozmozhnost-') . $slug . '.html';
        $path = $root . '/' . $file;
        $catalogPath = $root . ($isArticle ? '/stati.html' : '/vozmozhnosti.html');
        if (file_exists($path)) throw new InvalidArgumentException('Этот адрес уже занят.');
        preg_match('~<title>(.*?)</title>~is', $html, $titleMatch);
        $title = escape(html_entity_decode($titleMatch[1] ?? '', ENT_QUOTES, 'UTF-8'));
        if ($title === '') throw new InvalidArgumentException('Укажите заголовок.');
        $html = str_replace('href="editor-new.html"', 'href="' . $file . '"', $html);
        $catalog = file_get_contents($catalogPath);
        $end = strrpos($catalog, '</article>');
        if ($end === false) throw new RuntimeException('Catalog unavailable');
        $rawTags = $data['tags'] ?? '';
        $tags = [];
        if (is_string($rawTags)) {
            foreach (explode(',', $rawTags) as $tag) {
                $tag = trim(preg_replace('/\s+/u', ' ', $tag) ?? '');
                if ($tag !== '' && mb_strlen($tag) <= 40) {
                    $tags[] = $tag;
                }
            }
            $tags = array_slice(array_values(array_unique($tags)), 0, 10);
        }

        $description = '';
        if (preg_match('~<meta\b[^>]*name=["\']description["\'][^>]*content=["\']([^"\']*)["\']~i', $html, $metaMatch)
            || preg_match('~<meta\b[^>]*content=["\']([^"\']*)["\'][^>]*name=["\']description["\']~i', $html, $metaMatch)) {
            $description = trim(html_entity_decode($metaMatch[1] ?? '', ENT_QUOTES, 'UTF-8'));
        }
        if ($description === '' && preg_match('~<p class="lead">(.*?)</p>~is', $html, $leadMatch)) {
            $description = trim(html_entity_decode(strip_tags($leadMatch[1]), ENT_QUOTES, 'UTF-8'));
        }

        $cover = '';
        $mainHtml = $html;
        if (preg_match('~<main\b[^>]*>(.*?)</main>~is', $html, $mainMatch)) {
            $mainHtml = $mainMatch[1];
        }
        if (preg_match('~<img\b[^>]*\bsrc=["\']([^"\']+)["\']~i', $mainHtml, $coverMatch)) {
            $candidateCover = trim(html_entity_decode($coverMatch[1], ENT_QUOTES, 'UTF-8'));
            if (preg_match('~^(?:img|video)/[A-Za-z0-9._/-]+$~D', $candidateCover)
                && !str_contains($candidateCover, '..')
                && is_file($root . '/' . $candidateCover)) {
                $cover = $candidateCover;
            }
        }

        $months = [
            1 => 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня',
            'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря',
        ];
        $dateLabel = date('d') . ' ' . $months[(int) date('n')] . ' ' . date('Y');

        if ($isArticle) {
            $badge = $tags[0] ?? 'Статья';
            $card = "\n<article class=\"col-6\">"
                . '<div class="grid-card u-plan-surface">'
                . ($cover !== '' ? '<a class="article-cover" href="' . $file . '"><img src="' . escape($cover) . '" alt="' . $title . '" width="1344" height="756"></a>' : '')
                . '<div class="article-preview">'
                . '<div class="article-preview-meta"><span class="badge-blue">' . escape($badge) . '</span><span>' . escape($dateLabel) . '</span></div>'
                . '<h3>' . $title . '</h3>'
                . ($description !== '' ? '<p>' . escape($description) . '</p>' : '')
                . '<a class="article-preview-link" href="' . $file . '">Читать статью полностью</a>'
                . '</div></div></article>';
        } else {
            $tagMap = [
                'sklad' => 'sklad', 'склад' => 'sklad', 'логистика' => 'sklad', 'склад и логистика' => 'sklad',
                'proiz' => 'proiz', 'производство' => 'proiz', 'производство и цеха' => 'proiz', 'цех' => 'proiz', 'цеха' => 'proiz',
                'safe' => 'safe', 'безопасность' => 'safe', 'охрана труда' => 'safe', 'охрана труда и безопасность' => 'safe', 'сиз' => 'safe',
            ];
            $filterKeys = [];
            foreach ($tags as $tag) {
                $normalizedTag = mb_strtolower($tag);
                if (isset($tagMap[$normalizedTag])) {
                    $filterKeys[$tagMap[$normalizedTag]] = true;
                }
            }
            $tagsAttribute = ' data-tags="' . escape(implode(' ', array_keys($filterKeys))) . '"';
            $badge = $tags ? implode(' • ', array_slice($tags, 0, 2)) : 'Видеоаналитика';
            $coverHtml = '';
            if ($cover !== '') {
                $isVideoCover = (bool) preg_match('~\.(?:mp4|webm)$~i', $cover);
                $coverHtml = '<div class="col-5"><div class="scenario-media">'
                    . ($isVideoCover
                        ? '<video preload="metadata" src="' . escape($cover) . '" autoplay loop controls muted playsinline></video>'
                        : '<img src="' . escape($cover) . '" alt="' . $title . '" style="display:block;width:100%;aspect-ratio:16/9;object-fit:cover">')
                    . '<div class="scenario-caption">Модуль: ' . escape($badge) . '</div></div></div>';
            }
            $textColumn = $coverHtml !== '' ? 'col-7' : 'col-12';
            $cardId = escape(pathinfo($file, PATHINFO_FILENAME));
            $card = "\n<article id=\"" . $cardId . "\" class=\"grid-card u-mb-32\"" . $tagsAttribute . '>'
                . '<div class="grid-12 u-items-center">' . $coverHtml
                . '<div class="' . $textColumn . '">'
                . '<span class="badge-blue">' . escape($badge) . '</span>'
                . '<h2>' . $title . '</h2>'
                . ($description !== '' ? '<p>' . escape($description) . '</p>' : '')
                . '<a class="btn scenario-more" href="' . $file . '" aria-label="Подробнее: ' . $title . '">Подробнее</a>'
                . '</div></div></article>';
        }
        $catalog = substr_replace($catalog, $card, $end + strlen('</article>'), 0);
        if (!$isArticle) {
            $catalog = preg_replace_callback('~(Все возможности\s*\()(\d+)(\))~u',
                static fn(array $match): string => $match[1] . ((int) $match[2] + 1) . $match[3],
                $catalog, 1);
        }
        writeEditorFile($path, $html);
        try {
            writeEditorFile($catalogPath, $catalog);
        } catch (Throwable $error) {
            unlink($path);
            throw $error;
        }
        if ($db) {
            saveRevision($db, $file, $html, 'Создана');
        }
        return $file;
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

