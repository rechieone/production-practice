<?php
$mediaItems = mediaLibrary();
$mediaUsage = mediaUsageMap();
$totalMediaSize = array_sum(array_column($mediaItems, 'size'));
$imageCount = count(array_filter($mediaItems, static fn(array $item): bool => $item['type'] === 'image'));
$videoCount = count($mediaItems) - $imageCount;
?>
<section class="media-page" data-media-page>
  <div class="media-toolbar">
    <div class="media-search">
      <label class="admin-visually-hidden" for="media-search">Поиск по медиатеке</label>
      <input id="media-search" type="search" placeholder="Поиск по имени файла…" autocomplete="off">
    </div>
    <div class="media-tabs" role="group" aria-label="Тип файла">
      <button type="button" class="media-tab is-active" data-media-page-filter="all">Все <span><?= count($mediaItems) ?></span></button>
      <button type="button" class="media-tab" data-media-page-filter="image">Изображения <span><?= $imageCount ?></span></button>
      <button type="button" class="media-tab" data-media-page-filter="video">Видео <span><?= $videoCount ?></span></button>
    </div>
    <label class="admin-btn admin-btn--primary editor-media-upload">
      Загрузить файл
      <input type="file" id="media-page-file" accept=".jpg,.jpeg,.png,.webp,.gif,.avif,.mp4,.webm" hidden>
    </label>
  </div>
  <p class="media-hint">Изображения: JPG, PNG, WebP, GIF, AVIF до 8 МБ. Видео: MP4, WebM до 64 МБ. Файлы, которые используются на сайте (в страницах, скриптах или стилях), защищены от удаления.</p>
  <div class="media-summary">
    <span id="media-page-count">Всего файлов: <span data-media-total-count><?= count($mediaItems) ?></span> · <span data-media-total-size><?= escape(formatMediaSize($totalMediaSize)) ?></span></span>
    <span class="media-page-status" id="media-page-status" role="status"></span>
  </div>

  <div class="media-grid" id="media-page-grid" data-csrf="<?= escape($_SESSION['csrf']) ?>" data-total-size="<?= (int) $totalMediaSize ?>">
    <?php foreach ($mediaItems as $media): ?>
      <?php
      $usedPages = $mediaUsage[$media['path']] ?? [];
      $usedLabel = $usedPages ? 'Используется: ' . count($usedPages) : 'Не используется';
      ?>
      <article class="media-card" data-media-path="<?= escape($media['path']) ?>" data-media-type="<?= escape($media['type']) ?>" data-media-name="<?= escape($media['name']) ?>" data-media-size="<?= (int) $media['size'] ?>">
        <div class="media-card-thumb">
          <?php if ($media['type'] === 'image'): ?>
            <img src="../<?= escape($media['path']) ?>" alt="" loading="lazy">
          <?php else: ?>
            <video src="../<?= escape($media['path']) ?>" muted preload="metadata" playsinline></video>
            <span class="editor-media-play" aria-hidden="true">▶</span>
          <?php endif; ?>
          <span class="media-type-badge"><?= $media['type'] === 'image' ? 'Изображение' : 'Видео' ?></span>
        </div>
        <div class="media-card-body">
          <strong class="media-card-name" title="<?= escape($media['path']) ?>"><?= escape($media['name']) ?></strong>
          <span class="media-card-meta"><?= escape(formatMediaSize((int) $media['size'])) ?></span>
          <span class="media-card-usage<?= $usedPages ? ' is-used' : '' ?>" title="<?= escape($usedPages ? 'Используется в файлах: ' . implode(', ', $usedPages) : 'Файл не используется на сайте') ?>">
            <?= escape($usedLabel) ?><?php if ($usedPages): ?> · <?= escape(implode(', ', array_slice($usedPages, 0, 2))) ?><?= count($usedPages) > 2 ? '…' : '' ?><?php endif; ?>
          </span>
          <div class="media-card-actions">
            <?php if ($usedPages): ?>
              <button type="button" class="admin-btn admin-btn--ghost admin-btn--sm" disabled title="Файл используется на сайте">Удалить</button>
            <?php else: ?>
              <form method="post" data-confirm-form data-confirm="Удалить файл <?= escape($media['name']) ?>? Это действие нельзя отменить.">
                <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                <input type="hidden" name="action" value="delete_media">
                <input type="hidden" name="path" value="<?= escape($media['path']) ?>">
                <button class="admin-btn admin-btn--ghost admin-btn--sm" type="submit">Удалить</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <p class="media-empty" id="media-page-empty"<?= $mediaItems ? ' hidden' : '' ?>>Файлы не найдены. Измените запрос или загрузите новый файл.</p>
</section>
