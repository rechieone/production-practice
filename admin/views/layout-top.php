<?php
/** @var bool $signedIn */
/** @var string $adminLogin */
/** @var string $pageTitle */
/** @var string $pageSubtitle */
/** @var string $pageAction */
/** @var array $navGroups */
/** @var string $message */
/** @var string $noticeType */
/** @var string $publishedFile */
/** @var string $panelClass */
$navIcons = [
    'Обзор' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>',
    'Заявки' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4z"/><path d="M4 13h5l2 3h2l2-3h5"/></svg>',
    'Страницы сайта' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/></svg>',
    'Статьи' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>',
    'Возможности' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 8 4-8 4-8-4z"/><path d="m4 12 8 4 8-4M4 17l8 4 8-4"/></svg>',
    'Медиатека' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16"/><circle cx="8" cy="9" r="1.5"/><path d="m3 17 5-5 4 4 3-3 6 6"/></svg>',
    'Шапка и подвал' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16"/><path d="M3 9h18M3 15h18"/></svg>',
    'Скрипты сайта' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m8 8-4 4 4 4M16 8l4 4-4 4M13 5l-2 14"/></svg>',
    'Настройки' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></svg>',
    'Журнал действий' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
];
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Админка · Видеоконтроль.ИИ</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400..800&amp;family=Onest:wght@600..700&amp;display=swap" rel="stylesheet">
  <link rel="icon" type="image/svg+xml" href="../img/favicon.svg">
  <link rel="stylesheet" href="tokens.css?v=<?= (int) filemtime(ADMIN_ROOT . '/tokens.css') ?>">
  <link rel="stylesheet" href="admin.css?v=<?= (int) filemtime(ADMIN_ROOT . '/admin.css') ?>">
</head>
<body class="admin-page<?= $signedIn ? ' admin-page--workspace' : '' ?>">
<header class="admin-header">
  <div class="w admin-toolbar">
    <a class="site-brand admin-brand" href="../index.html" aria-label="Видеоконтроль.ИИ — на главную">
      <img src="../img/logo-camera-scan.svg" width="30" height="34" alt="">
      <span>Видеоконтроль<span class="site-brand-accent">.ИИ</span></span>
    </a>
    <div class="admin-toolbar-actions">
      <a class="admin-link admin-link--site" href="../index.html" target="_blank" rel="noopener">Открыть сайт</a>
  <?php if (!$signedIn): ?>
      <span class="admin-toolbar-sep" aria-hidden="true"></span>
      <span class="admin-account"><small>Панель управления</small>Администратор</span>
  <?php endif; ?>
    </div>
  </div>
</header>
<main>
  <section class="admin-shell">
    <div class="w admin-layout<?= $signedIn ? ' admin-layout--signed-in' : '' ?>">
      <?php if ($signedIn): ?>
        <div class="admin-mobilebar">
          <button type="button" class="admin-menu-toggle" data-admin-nav-open aria-controls="admin-sidebar" aria-expanded="false">
            <span class="admin-menu-icon" aria-hidden="true"><span></span><span></span><span></span></span>
            Меню
          </button>
          <span class="admin-mobile-title"><?= escape($pageTitle) ?></span>
        </div>
        <div class="admin-backdrop" data-admin-nav-close aria-hidden="true"></div>
        <aside class="admin-sidebar" id="admin-sidebar" aria-label="Боковое меню">
          <div class="admin-sidebar-head">
            <span>Меню</span>
            <button type="button" class="admin-sidebar-close" data-admin-nav-close aria-label="Закрыть меню">
              <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
          </div>
          <nav class="admin-sections" aria-label="Разделы админки">
            <?php foreach ($navGroups as $groupTitle => $items): ?>
              <div class="admin-nav-group">
                <p class="admin-nav-title"><?= escape($groupTitle) ?></p>
                <ul>
                  <?php foreach ($items as $item): ?>
                    <li>
                      <a href="<?= escape($item['href']) ?>"<?= $item['active'] ? ' aria-current="page"' : '' ?>>
                        <span class="admin-nav-link">
                          <span class="admin-nav-icon" aria-hidden="true"><?= $navIcons[$item['label']] ?? '' ?></span>
                          <span><?= escape($item['label']) ?></span>
                        </span>
                        <?php if ($item['badge'] !== null): ?>
                          <span class="admin-nav-badge"<?= $item['badge'] === 0 ? ' hidden' : '' ?>><span data-new-count><?= (int) $item['badge'] ?></span><span class="admin-visually-hidden"> новых</span></span>
                        <?php endif; ?>
                      </a>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endforeach; ?>
          </nav>
          <div class="admin-sidebar-footer">
            <a class="admin-sidebar-site" href="../index.html" target="_blank" rel="noopener">Открыть сайт</a>
            <div class="admin-sidebar-user">
              <span class="admin-avatar" aria-hidden="true"><?= escape(mb_strtoupper(mb_substr($adminLogin, 0, 1))) ?></span>
              <span class="admin-user-info"><strong><?= escape($adminLogin) ?></strong><small>Администратор</small></span>
              <form class="admin-logout" method="post">
                <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                <button class="admin-sidebar-logout" name="action" value="logout" aria-label="Выйти" title="Выйти">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M10 5H5v14h5M14 8l4 4-4 4M18 12H9"/></svg>
                </button>
              </form>
            </div>
          </div>
        </aside>
      <?php endif; ?>
      <div class="admin-main<?= !$signedIn ? ' admin-main--auth' : '' ?>">
        <?php if ($signedIn): ?>
          <div class="admin-topbar">
            <nav class="admin-breadcrumbs" aria-label="Навигация по разделам">
              <a href="./">Админка</a>
              <span aria-hidden="true">/</span>
              <span aria-current="page"><?= escape($pageTitle) ?></span>
            </nav>
            <div class="admin-topbar-actions">
              <span class="admin-version-chip">Локальная версия</span>
              <a class="admin-refresh-btn" href="<?= escape($_SERVER['REQUEST_URI'] ?? './') ?>">Обновить</a>
            </div>
          </div>
        <?php endif; ?>
        <header class="admin-page-head">
          <div class="admin-page-heading">
            <h1><?= escape($pageTitle) ?></h1>
            <p class="admin-page-sub"><?= escape($pageSubtitle) ?></p>
          </div>
          <?php if ($pageAction !== ''): ?>
            <div class="admin-page-actions"><?= $pageAction ?></div>
          <?php endif; ?>
        </header>
        <?php if ($message !== ''): ?>
          <div class="admin-notice admin-notice--<?= $noticeType ?>" role="<?= $noticeType === 'error' ? 'alert' : 'status' ?>">
            <span class="admin-notice-icon" aria-hidden="true">
              <?php if ($noticeType === 'error'): ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5"/><circle cx="12" cy="16.5" r="1" fill="currentColor" stroke="none"/></svg>
              <?php else: ?>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8.2 12.2 2.4 2.4 5.2-5.2"/></svg>
              <?php endif; ?>
            </span>
            <span>
              <?= escape($message) ?>
              <?php if ($publishedFile !== ''): ?>
                <a class="admin-notice-link" href="../<?= escape(rawurlencode($publishedFile)) ?>" target="_blank" rel="noopener">Открыть страницу</a>
              <?php endif; ?>
            </span>
          </div>
        <?php endif; ?>
        <div class="admin-panel<?= $panelClass ?>">
