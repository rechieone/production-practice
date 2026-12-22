<?php
declare(strict_types=1);

function mediaRoot(): string
{
    return defined('SITE_ROOT') ? SITE_ROOT : dirname(__DIR__);
}

function mediaLibrary(): array
{
    $root = mediaRoot();
    $items = [];
    $folders = [
        'img' => ['type' => 'image', 'extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'svg']],
        'video' => ['type' => 'video', 'extensions' => ['mp4', 'webm']],
    ];
    foreach ($folders as $folder => $config) {
        foreach (glob($root . '/' . $folder . '/*') ?: [] as $path) {
            if (!is_file($path)) {
                continue;
            }
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (!in_array($extension, $config['extensions'], true)) {
                continue;
            }
            $name = basename($path);
            if ($name === '' || $name[0] === '.') {
                continue;
            }
            $items[] = [
                'path' => $folder . '/' . $name,
                'name' => $name,
                'type' => $config['type'],
                'mtime' => filemtime($path) ?: 0,
                'size' => filesize($path) ?: 0,
            ];
        }
    }
    usort($items, static function (array $a, array $b): int {
        return ($b['mtime'] <=> $a['mtime']) ?: strcmp($a['name'], $b['name']);
    });
    return $items;
}

function mediaUsageMap(): array
{
    $root = mediaRoot();
    $paths = [];
    foreach (mediaLibrary() as $item) {
        $paths[$item['path']] = [];
    }
    if (!$paths) {
        return [];
    }
    $sources = [];
    foreach (glob($root . '/*.html') ?: [] as $sourcePath) {
        $sources[] = [$sourcePath, basename($sourcePath)];
    }
    foreach (array_merge(glob($root . '/js/*.js') ?: [], glob($root . '/css/*.css') ?: []) as $sourcePath) {
        $sources[] = [$sourcePath, substr(str_replace('\\', '/', $sourcePath), strlen(rtrim(str_replace('\\', '/', $root), '/')) + 1)];
    }
    foreach ($sources as [$sourcePath, $sourceName]) {
        $content = file_get_contents($sourcePath);
        if ($content === false) {
            continue;
        }
        foreach ($paths as $path => $usedIn) {
            if (str_contains($content, $path)) {
                $paths[$path][] = $sourceName;
            }
        }
    }
    return $paths;
}

function formatMediaSize(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' Б';
    }
    if ($bytes < 1024 * 1024) {
        return number_format($bytes / 1024, 0, '.', ' ') . ' КБ';
    }
    return number_format($bytes / (1024 * 1024), 1, '.', ' ') . ' МБ';
}

function mediaSlugify(string $value): string
{
    $value = mb_strtolower($value);
    $map = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'e',
        'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm',
        'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
        'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch', 'ъ' => '',
        'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
    ];
    $value = strtr($value, $map);
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
    $value = trim($value, '-');
    $value = substr($value, 0, 80);
    return $value !== '' ? $value : 'file';
}

function uploadMediaFile(array $files): array
{
    $file = $files['file'] ?? null;
    if (!is_array($file) || !isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'http' => 422, 'message' => 'Выберите файл для загрузки.'];
    }
    $errorCode = (int) $file['error'];
    if ($errorCode !== UPLOAD_ERR_OK) {
        $message = match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Файл слишком большой для настроек сервера.',
            UPLOAD_ERR_NO_FILE => 'Выберите файл для загрузки.',
            UPLOAD_ERR_PARTIAL => 'Файл загрузился не полностью. Попробуйте ещё раз.',
            default => 'Не удалось загрузить файл.',
        };
        return ['ok' => false, 'http' => 422, 'message' => $message];
    }

    $originalName = (string) ($file['name'] ?? '');
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $imageExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'];
    $videoExtensions = ['mp4', 'webm'];
    if (in_array($extension, $imageExtensions, true)) {
        $kind = 'image';
        $maxSize = 8 * 1024 * 1024;
    } elseif (in_array($extension, $videoExtensions, true)) {
        $kind = 'video';
        $maxSize = 64 * 1024 * 1024;
    } else {
        return [
            'ok' => false,
            'http' => 422,
            'message' => 'Можно загружать изображения (JPG, PNG, WebP, GIF, AVIF) и видео (MP4, WebM).',
        ];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0) {
        return ['ok' => false, 'http' => 422, 'message' => 'Файл пустой или повреждён.'];
    }
    if ($size > $maxSize) {
        return [
            'ok' => false,
            'http' => 422,
            'message' => $kind === 'image'
                ? 'Изображение больше 8 МБ. Уменьшите файл перед загрузкой.'
                : 'Видео больше 64 МБ. Уменьшите файл перед загрузкой.',
        ];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_file($tmpName)) {
        return ['ok' => false, 'http' => 422, 'message' => 'Не удалось получить загруженный файл.'];
    }

    if ($kind === 'image') {
        if (@getimagesize($tmpName) === false) {
            return ['ok' => false, 'http' => 422, 'message' => 'Файл не является изображением.'];
        }
    } else {
        $mime = '';
        if (class_exists('finfo')) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file($tmpName);
        }
        if ($mime !== '' && !str_starts_with($mime, 'video/') && $mime !== 'application/octet-stream') {
            return ['ok' => false, 'http' => 422, 'message' => 'Файл не является видео.'];
        }
    }

    $folder = $kind === 'image' ? 'img' : 'video';
    $directory = mediaRoot() . '/' . $folder;
    if (!is_dir($directory) || !is_writable($directory)) {
        return ['ok' => false, 'http' => 500, 'message' => 'Папка для загрузки недоступна для записи.'];
    }

    $baseName = mediaSlugify((string) pathinfo($originalName, PATHINFO_FILENAME));
    $fileName = $baseName . '.' . $extension;
    $counter = 2;
    while (file_exists($directory . '/' . $fileName)) {
        $fileName = $baseName . '-' . $counter . '.' . $extension;
        $counter++;
    }

    if (!is_uploaded_file($tmpName) || !move_uploaded_file($tmpName, $directory . '/' . $fileName)) {
        return ['ok' => false, 'http' => 500, 'message' => 'Не удалось сохранить файл в папке сайта.'];
    }

    @chmod($directory . '/' . $fileName, 0644);

    return [
        'ok' => true,
        'http' => 200,
        'item' => [
            'path' => $folder . '/' . $fileName,
            'name' => $fileName,
            'type' => $kind,
            'size' => filesize($directory . '/' . $fileName) ?: $size,
        ],
    ];
}
