<?php
declare(strict_types=1);

function formatByteSize(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' Б';
    }
    if ($bytes < 1024 * 1024) {
        return number_format($bytes / 1024, 0, '.', ' ') . ' КБ';
    }
    if ($bytes < 1024 * 1024 * 1024) {
        return number_format($bytes / (1024 * 1024), 1, '.', ' ') . ' МБ';
    }
    return number_format($bytes / (1024 * 1024 * 1024), 2, '.', ' ') . ' ГБ';
}

function siteSizeStats(): array
{
    $root = defined('SITE_ROOT') ? SITE_ROOT : dirname(__DIR__);
    $definitions = [
        'video' => ['label' => 'Видео', 'color' => '#1f4fd8'],
        'img' => ['label' => 'Изображения', 'color' => '#00b4d8'],
        'html' => ['label' => 'HTML-страницы', 'color' => '#f59e0b'],
        'assets' => ['label' => 'Стили и скрипты', 'color' => '#8b5cf6'],
        'admin' => ['label' => 'Админка', 'color' => '#10b981'],
        'other' => ['label' => 'Прочее', 'color' => '#ef4444'],
    ];
    $groups = [];
    foreach ($definitions as $key => $definition) {
        $groups[$key] = $definition + ['bytes' => 0, 'files' => 0];
    }
    $largest = [];
    $total = 0;

    try {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($iterator as $file) {
            if (!$file->isFile()) {
                continue;
            }
            $path = $file->getPathname();
            $relative = str_replace('\\', '/', substr($path, strlen($root) + 1));
            if ($relative === '' || str_starts_with($relative, '.git/') || str_contains($relative, '/.editor-')) {
                continue;
            }
            $bytes = (int) $file->getSize();
            $total += $bytes;
            $firstSegment = explode('/', $relative)[0];
            if (!str_contains($relative, '/') && str_ends_with(strtolower($relative), '.html')) {
                $groupKey = 'html';
            } elseif (isset($groups[$firstSegment])) {
                $groupKey = $firstSegment;
            } elseif ($firstSegment === 'css' || $firstSegment === 'js') {
                $groupKey = 'assets';
            } else {
                $groupKey = 'other';
            }
            $groups[$groupKey]['bytes'] += $bytes;
            $groups[$groupKey]['files']++;
            $largest[] = ['path' => $relative, 'bytes' => $bytes];
        }
    } catch (Throwable $error) {
        error_log('Site stats failed: ' . $error->getMessage());
    }

    usort($largest, static fn(array $a, array $b): int => $b['bytes'] <=> $a['bytes']);
    $largest = array_slice($largest, 0, 5);
    $list = [];
    foreach ($groups as $group) {
        $group['percent'] = $total > 0 ? round($group['bytes'] / $total * 100, 1) : 0.0;
        $list[] = $group;
    }

    return [
        'total' => $total,
        'groups' => $list,
        'largest' => $largest,
    ];
}

function requestDailyStats(PDO $db, int $days = 14): array
{
    ensureRequestSchema($db);
    $days = max(1, min(60, $days));
    $todayRaw = $db->query('SELECT CURDATE()')->fetchColumn();
    $today = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $todayRaw) ?: new DateTimeImmutable('today');
    $start = $today->modify('-' . ($days - 1) . ' days');

    $range = max(0, $days - 1);
    $rows = $db->query(
        "SELECT DATE(created_at) AS day, COUNT(*) AS total
         FROM contact_requests
         WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL $range DAY)
         GROUP BY DATE(created_at)"
    )->fetchAll(PDO::FETCH_KEY_PAIR);

    $series = [];
    $max = 0;
    $total = 0;
    for ($index = 0; $index < $days; $index++) {
        $date = $start->modify('+' . $index . ' days');
        $key = $date->format('Y-m-d');
        $count = (int) ($rows[$key] ?? 0);
        $series[] = [
            'date' => $key,
            'label' => $date->format('d.m'),
            'short' => $date->format('d'),
            'count' => $count,
        ];
        $max = max($max, $count);
        $total += $count;
    }

    return [
        'days' => $days,
        'series' => $series,
        'max' => $max,
        'total' => $total,
    ];
}
