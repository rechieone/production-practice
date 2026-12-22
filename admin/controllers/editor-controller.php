<?php
declare(strict_types=1);

function editorInputValue(array $post, string $key): string
{
    $value = $post[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function parseEditorTags(string $raw): array
{
    $tags = [];
    foreach (explode(',', $raw) as $tag) {
        $tag = trim(preg_replace('/\s+/u', ' ', $tag) ?? '');
        if ($tag !== '') {
            $tags[] = $tag;
        }
    }
    return array_values(array_unique($tags));
}

function handleCreateWizard(string $section, array $post): array
{
    if (!in_array($section, ['articles', 'features'], true)) {
        return ['errors' => [], 'old' => null, 'message' => 'Создание материалов доступно только в разделах «Статьи» и «Возможности».', 'redirect' => null];
    }

    $title = editorInputValue($post, 'title');
    $slug = editorInputValue($post, 'slug');
    $description = editorInputValue($post, 'description');
    $cover = editorInputValue($post, 'cover');
    $rawTags = editorInputValue($post, 'tags');
    $tags = parseEditorTags($rawTags);
    $errors = [];
    $prefix = $section === 'articles' ? 'statya-' : 'vozmozhnost-';

    if ($title === '') {
        $errors['title'] = 'Укажите заголовок материала.';
    } elseif (mb_strlen($title) > 200) {
        $errors['title'] = 'Заголовок слишком длинный (до 200 символов).';
    }

    if ($slug === '') {
        $errors['slug'] = 'Укажите адрес страницы латиницей.';
    } elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) || strlen($slug) > 70) {
        $errors['slug'] = 'Адрес может содержать только строчные латинские буквы, цифры и дефис, до 70 символов.';
    } elseif (file_exists(SITE_ROOT . '/' . $prefix . $slug . '.html')) {
        $errors['slug'] = 'Этот адрес уже занят. Выберите другой.';
    }

    if (mb_strlen($description) > 600) {
        $errors['description'] = 'Краткое описание слишком длинное (до 600 символов).';
    }

    if ($cover !== '') {
        $validCover = preg_match('~^(?:img|video)/[A-Za-z0-9._/-]+$~D', $cover)
            && !str_contains($cover, '..')
            && is_file(SITE_ROOT . '/' . $cover);
        if (!$validCover) {
            $errors['cover'] = 'Выберите обложку из медиатеки или оставьте поле пустым.';
        }
    }

    if (count($tags) > 10) {
        $errors['tags'] = 'Укажите не больше 10 тегов.';
    } else {
        foreach ($tags as $tag) {
            if (mb_strlen($tag) > 40) {
                $errors['tags'] = 'Каждый тег должен быть не длиннее 40 символов.';
                break;
            }
        }
    }

    if ($errors) {
        return [
            'errors' => $errors,
            'old' => [
                'title' => $title,
                'slug' => $slug,
                'description' => $description,
                'cover' => $cover,
                'tags' => $rawTags,
            ],
            'message' => 'Проверьте поля мастера.',
            'redirect' => null,
        ];
    }

    $_SESSION['editor_draft'][$section] = [
        'title' => $title,
        'slug' => $slug,
        'description' => $description,
        'cover' => $cover,
        'tags' => implode(', ', $tags),
    ];

    return [
        'errors' => [],
        'old' => null,
        'message' => '',
        'redirect' => './?section=' . rawurlencode($section) . '&file=new&step=editor',
    ];
}

function handlePublishPage(PDO $db, string $section, array $post): array
{
    try {
        $published = publishEditorPage($section, $post, $db);
        if (($post['file'] ?? '') === 'new') {
            unset($_SESSION['editor_draft'][$section]);
        }
        logAudit($db, 'page_publish', 'Опубликована страница ' . $published);
        return [
            'message' => '',
            'redirect' => './?section=' . rawurlencode($section) . '&file=' . rawurlencode($published),
            'flash' => 'Страница опубликована.',
            'published_file' => $published,
        ];
    } catch (InvalidArgumentException $error) {
        return ['message' => $error->getMessage(), 'redirect' => null, 'flash' => null, 'published_file' => null];
    } catch (Throwable $error) {
        error_log('Page publish failed: ' . $error->getMessage());
        return [
            'message' => 'Публикация не удалась. Проверьте доступ к файлам сайта.',
            'redirect' => null,
            'flash' => null,
            'published_file' => null,
        ];
    }
}

function handleRollbackRevision(PDO $db, string $section, array $post): array
{
    $file = editorInputValue($post, 'file');
    $revisionId = filter_var($post['revision_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($file === '' || !isset(editorPages($section)[$file])) {
        return ['message' => 'Страница не найдена. Обновите редактор.', 'redirect' => null, 'flash' => null, 'published_file' => null];
    }
    if (!$revisionId) {
        return ['message' => 'Не указана версия для восстановления.', 'redirect' => null, 'flash' => null, 'published_file' => null];
    }
    $revision = getPageRevision($db, (int) $revisionId);
    if (!$revision || $revision['page_file'] !== $file) {
        return ['message' => 'Версия не найдена или относится к другой странице.', 'redirect' => null, 'flash' => null, 'published_file' => null];
    }

    $path = SITE_ROOT . '/' . $file;
    $lock = fopen(sys_get_temp_dir() . '/videocontrol-editor-' . hash('sha256', SITE_ROOT) . '.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) {
        return ['message' => 'Не удалось заблокировать файл страницы. Попробуйте ещё раз.', 'redirect' => null, 'flash' => null, 'published_file' => null];
    }
    try {
        writeEditorFile($path, $revision['html']);
        saveRevision($db, $file, $revision['html'], 'Откат к версии #' . (int) $revision['id']);
        logAudit($db, 'page_rollback', 'Страница ' . $file . ' восстановлена из версии #' . (int) $revision['id']);
        return [
            'message' => '',
            'redirect' => './?section=' . rawurlencode($section) . '&file=' . rawurlencode($file),
            'flash' => 'Страница восстановлена из версии #' . (int) $revision['id'] . '.',
            'published_file' => $file,
        ];
    } catch (Throwable $error) {
        error_log('Page rollback failed: ' . $error->getMessage());
        return ['message' => 'Не удалось восстановить версию. Проверьте доступ к файлам сайта.', 'redirect' => null, 'flash' => null, 'published_file' => null];
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}
