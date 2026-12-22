<?php
$pages = editorPages($section);
$rawSelected = $_GET['file'] ?? '';
$isNewRequest = $rawSelected === 'new' && $section !== 'pages';
$selected = is_string($rawSelected) && ($isNewRequest || isset($pages[$rawSelected])) ? $rawSelected : '';
$draft = $_SESSION['editor_draft'][$section] ?? null;
if (!is_array($draft)) {
    $draft = null;
}
$showWizard = $isNewRequest && (($_GET['step'] ?? '') !== 'editor' || $draft === null);
$isNew = $isNewRequest && !$showWizard;
$template = $isNew ? ($section === 'articles' ? 'statya-pilot.html' : 'kontrol-siz.html') : $selected;

$libraryTitles = ['pages' => 'Страницы сайта', 'articles' => 'Статьи', 'features' => 'Возможности'];
$newTitles = ['articles' => 'Новая статья', 'features' => 'Новая возможность'];
$createLabels = ['articles' => 'Создать статью', 'features' => 'Создать возможность'];
$libraryTitle = $libraryTitles[$section] ?? 'Страницы';
$currentLabel = $isNewRequest
    ? ($newTitles[$section] ?? 'Новый материал')
    : ($selected !== '' ? $pages[$selected] : '');
$selectedTitle = $isNewRequest ? ($newTitles[$section] ?? 'Новый материал') : $currentLabel;
$selectedType = $isNewRequest
    ? ($section === 'articles' ? 'Статья' : 'Возможность')
    : ($selected !== '' ? editorPageType($selected) : '');
$newFilePrefix = $section === 'articles' ? 'statya-' : 'vozmozhnost-';

$revisions = [];
$currentHash = '';
if ($selected !== '' && !$isNewRequest) {
    try {
        $currentHash = hash_file('sha256', SITE_ROOT . '/' . $selected) ?: '';
        $revisions = getPageRevisions($db, $selected);
    } catch (Throwable $error) {
        $revisions = [];
    }
}
$mediaItems = mediaLibrary();

$wizardErrors = is_array($wizardErrors ?? null) ? $wizardErrors : [];
$wizardTitle = (string) ($wizardOld['title'] ?? $draft['title'] ?? '');
$wizardSlug = (string) ($wizardOld['slug'] ?? '');
$wizardDescription = (string) ($wizardOld['description'] ?? $draft['description'] ?? '');
$wizardCover = (string) ($wizardOld['cover'] ?? $draft['cover'] ?? '');
$wizardTags = (string) ($wizardOld['tags'] ?? $draft['tags'] ?? '');
?>
<details class="editor-library"<?= $selected === '' && !$isNewRequest ? ' open' : '' ?>>
  <summary class="editor-library-summary">
    <span class="editor-library-summary-main">
      <span class="editor-library-heading"><?= escape($libraryTitle) ?></span>
      <span class="editor-library-current"><?= $currentLabel !== '' ? 'Выбрано: ' . escape($currentLabel) : 'Выберите страницу для редактирования' ?></span>
    </span>
    <span class="editor-library-count" aria-label="Всего страниц: <?= count($pages) ?>"><?= count($pages) ?></span>
  </summary>
  <div class="editor-library-body">
    <div class="editor-library-tools">
      <div class="editor-library-search">
        <label class="admin-visually-hidden" for="editor-page-search">Поиск страницы</label>
        <input id="editor-page-search" type="search" placeholder="Поиск по названию, адресу или типу…" autocomplete="off">
      </div>
      <?php if (isset($createLabels[$section])): ?>
        <a class="admin-btn admin-btn--primary admin-btn--sm" href="./?section=<?= escape($section) ?>&amp;file=new"><?= escape($createLabels[$section]) ?></a>
      <?php endif; ?>
    </div>
    <p class="editor-library-meta" id="editor-pages-count">Всего: <?= count($pages) ?></p>
    <div class="editor-page-list" id="editor-pages">
      <?php foreach ($pages as $file => $title): ?>
        <?php $type = editorPageType($file); ?>
        <a class="editor-page-item<?= $selected === $file ? ' is-selected' : '' ?>" href="./?section=<?= escape($section) ?>&amp;file=<?= escape(rawurlencode($file)) ?>" data-search="<?= escape(mb_strtolower($title . ' ' . $file . ' ' . $type)) ?>"<?= $selected === $file ? ' aria-current="true"' : '' ?>>
          <span class="admin-chip admin-chip--neutral"><?= escape($type) ?></span>
          <span class="editor-page-item-title"><?= escape($title) ?></span>
          <span class="editor-page-item-file"><?= escape($file) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
    <p class="editor-pages-empty" id="editor-pages-empty" hidden>Страницы не найдены. Измените запрос.</p>
  </div>
</details>

<?php if ($selected !== '' && !$isNewRequest): ?>
  <details class="editor-history">
    <summary class="editor-history-summary">
      <span class="editor-history-heading">История версий</span>
      <span class="editor-history-meta"><?= count($revisions) ?> сохранённых версий</span>
    </summary>
    <div class="editor-history-body">
      <?php if (!$revisions): ?>
        <p class="editor-history-empty">Сохранённых версий пока нет. Первая версия появится после публикации страницы.</p>
      <?php else: ?>
        <div class="editor-history-list">
          <?php $currentMarked = false; ?>
          <?php foreach ($revisions as $revision): ?>
            <?php
            $isCurrent = !$currentMarked
                && $currentHash !== ''
                && is_string($revision['content_hash'])
                && hash_equals(strtolower($revision['content_hash']), $currentHash);
            if ($isCurrent) {
                $currentMarked = true;
            }
            $revisionDate = new DateTimeImmutable($revision['created_at']);
            ?>
            <div class="editor-history-item">
              <div class="editor-history-info">
                <strong>Версия #<?= (int) $revision['id'] ?><?= $revision['note'] !== '' ? ' · ' . escape($revision['note']) : '' ?></strong>
                <span><?= escape($revisionDate->format('d.m.Y, H:i')) ?> · <?= (int) $revision['chars'] ?> симв.</span>
              </div>
              <?php if ($isCurrent): ?>
                <span class="admin-chip admin-chip--closed">Текущая</span>
              <?php else: ?>
                <form method="post" class="editor-history-restore" data-confirm-form data-confirm="Восстановить версию #<?= (int) $revision['id'] ?>? Текущее содержимое страницы будет заменено.">
                  <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                  <input type="hidden" name="action" value="rollback_revision">
                  <input type="hidden" name="section" value="<?= escape($section) ?>">
                  <input type="hidden" name="file" value="<?= escape($selected) ?>">
                  <input type="hidden" name="revision_id" value="<?= (int) $revision['id'] ?>">
                  <button class="admin-btn admin-btn--secondary admin-btn--sm" type="submit">Восстановить</button>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </details>
<?php endif; ?>

<?php if ($showWizard): ?>
  <section class="editor-wizard" aria-labelledby="editor-wizard-title">
    <div class="editor-wizard-head">
      <span class="admin-chip admin-chip--neutral">Шаг 1 из 2</span>
      <h2 id="editor-wizard-title"><?= escape($newTitles[$section] ?? 'Новый материал') ?></h2>
      <p>Заполните основные параметры материала. После этого откроется редактор с полями страницы и предпросмотром.</p>
    </div>
    <form method="post" class="admin-form editor-wizard-form" id="editor-wizard" novalidate>
      <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
      <div class="admin-field<?= isset($wizardErrors['title']) ? ' has-error' : '' ?>">
        <label for="wizard-title">Заголовок материала</label>
        <input id="wizard-title" name="title" type="text" value="<?= escape($wizardTitle) ?>" maxlength="200" required autocomplete="off" aria-describedby="wizard-title-hint<?= isset($wizardErrors['title']) ? ' wizard-title-error' : '' ?>"<?= isset($wizardErrors['title']) ? ' aria-invalid="true"' : '' ?>>
        <p class="admin-field-hint" id="wizard-title-hint">Показывается в карточке материала, на странице и во вкладке браузера.</p>
        <?php if (isset($wizardErrors['title'])): ?><p class="admin-field-error" id="wizard-title-error" role="alert"><?= escape($wizardErrors['title']) ?></p><?php endif; ?>
      </div>

      <div class="editor-wizard-grid">
        <div class="admin-field<?= isset($wizardErrors['slug']) ? ' has-error' : '' ?>">
          <label for="wizard-slug">Адрес страницы латиницей</label>
          <input id="wizard-slug" name="slug" type="text" value="<?= escape($wizardSlug) ?>" maxlength="70" required pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="kontrol-upakovki" autocomplete="off" spellcheck="false" aria-describedby="wizard-slug-hint<?= isset($wizardErrors['slug']) ? ' wizard-slug-error' : '' ?>"<?= isset($wizardErrors['slug']) ? ' aria-invalid="true"' : '' ?>>
          <p class="admin-field-hint" id="wizard-slug-hint">Строчные латинские буквы, цифры и дефис. Файл: <code><?= escape($newFilePrefix) ?>…html</code>. Подставится из заголовка.</p>
          <?php if (isset($wizardErrors['slug'])): ?><p class="admin-field-error" id="wizard-slug-error" role="alert"><?= escape($wizardErrors['slug']) ?></p><?php endif; ?>
        </div>

        <div class="admin-field<?= isset($wizardErrors['cover']) ? ' has-error' : '' ?>">
          <label for="wizard-cover">Обложка</label>
          <div class="editor-media-field" data-media-field data-media-label="Обложка">
            <div class="editor-media-preview is-empty" data-media-preview><span class="editor-media-preview-empty">Файл не выбран</span></div>
            <div class="editor-media-input-row">
              <input id="wizard-cover" name="cover" type="text" value="<?= escape($wizardCover) ?>" data-media-input readonly placeholder="Файл не выбран" aria-label="Обложка материала">
              <div class="editor-media-actions">
                <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm" data-media-open>Выбрать из медиатеки</button>
                <button type="button" class="admin-btn admin-btn--ghost admin-btn--sm" data-media-clear>Очистить</button>
              </div>
            </div>
          </div>
          <p class="admin-field-hint">Необязательно. Можно выбрать изображение или видео из медиатеки.</p>
          <?php if (isset($wizardErrors['cover'])): ?><p class="admin-field-error" id="wizard-cover-error" role="alert"><?= escape($wizardErrors['cover']) ?></p><?php endif; ?>
        </div>
      </div>

      <div class="admin-field<?= isset($wizardErrors['description']) ? ' has-error' : '' ?>">
        <label for="wizard-description">Краткое описание</label>
        <textarea id="wizard-description" name="description" rows="3" maxlength="600" placeholder="Коротко о материале…" aria-describedby="wizard-description-hint<?= isset($wizardErrors['description']) ? ' wizard-description-error' : '' ?>"<?= isset($wizardErrors['description']) ? ' aria-invalid="true"' : '' ?>><?= escape($wizardDescription) ?></textarea>
        <p class="admin-field-hint" id="wizard-description-hint">Короткий анонс для карточки и SEO-описания. Можно изменить позже в редакторе.</p>
        <?php if (isset($wizardErrors['description'])): ?><p class="admin-field-error" id="wizard-description-error" role="alert"><?= escape($wizardErrors['description']) ?></p><?php endif; ?>
      </div>

      <div class="admin-field<?= isset($wizardErrors['tags']) ? ' has-error' : '' ?>">
        <label for="wizard-tags">Теги</label>
        <input id="wizard-tags" name="tags" type="text" value="<?= escape($wizardTags) ?>" placeholder="склад, СИЗ, видеоаналитика" autocomplete="off" aria-describedby="wizard-tags-hint<?= isset($wizardErrors['tags']) ? ' wizard-tags-error' : '' ?>"<?= isset($wizardErrors['tags']) ? ' aria-invalid="true"' : '' ?>>
        <p class="admin-field-hint" id="wizard-tags-hint"><?= $section === 'features' ? 'Через запятую, до 10 тегов. Для фильтров используйте: sklad — склад, proiz — производство, safe — охрана труда.' : 'Через запятую, до 10 тегов. Первый тег станет категорией на карточке статьи.' ?></p>
        <?php if (isset($wizardErrors['tags'])): ?><p class="admin-field-error" id="wizard-tags-error" role="alert"><?= escape($wizardErrors['tags']) ?></p><?php endif; ?>
      </div>

      <div class="admin-form-actions">
        <button class="admin-btn admin-btn--primary" name="action" value="create_wizard">Перейти в редактор</button>
        <a class="admin-btn admin-btn--ghost" href="./?section=<?= escape($section) ?>">Отмена</a>
      </div>
    </form>
  </section>
<?php elseif ($selected !== ''): ?>
  <?php if ($isNew && is_array($draft)): ?>
    <script type="application/json" id="editor-draft"><?= json_encode([
        'title' => $draft['title'] ?? '',
        'description' => $draft['description'] ?? '',
        'cover' => $draft['cover'] ?? '',
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
  <?php endif; ?>

  <form method="post" class="editor-form" id="page-editor" data-template="<?= escape($template) ?>" data-section="<?= escape($section) ?>">
    <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="publish_page">
    <input type="hidden" name="file" value="<?= escape($selected) ?>">
    <input type="hidden" name="version" value="<?= $isNew ? '' : hash_file('sha256', SITE_ROOT . '/' . $selected) ?>">
    <input type="hidden" name="tags" value="<?= escape($isNew ? ($draft['tags'] ?? '') : '') ?>">
    <input type="hidden" name="html">

    <div class="editor-toolbar">
      <div class="editor-toolbar-main">
        <span class="admin-chip admin-chip--neutral"><?= escape($selectedType) ?></span>
        <div class="editor-toolbar-title">
          <strong><?= escape($selectedTitle) ?></strong>
          <span class="editor-file"><?= $isNew ? 'Файл будет создан после публикации' : escape($selected) ?></span>
        </div>
      </div>
      <div class="editor-status" id="editor-state" role="status" data-state="loading">
        <span class="editor-status-dot" aria-hidden="true"></span>
        <span data-editor-state-label>Загружаю страницу…</span>
      </div>
      <div class="editor-toolbar-actions">
        <?php if (!$isNew): ?>
          <a class="editor-open-link" href="../<?= escape(rawurlencode($selected)) ?>" target="_blank" rel="noopener">Открыть на сайте</a>
        <?php endif; ?>
        <button class="admin-btn admin-btn--secondary admin-btn--sm" id="editor-expand-all" type="button" disabled>Развернуть всё</button>
        <button class="admin-btn admin-btn--secondary admin-btn--sm editor-preview-toggle" id="editor-preview-toggle" type="button" aria-controls="editor-preview-pane" aria-expanded="false" disabled><span data-preview-toggle-label>Предпросмотр</span></button>
        <button class="admin-btn admin-btn--primary admin-btn--sm" id="editor-publish" type="submit" disabled>Опубликовать</button>
      </div>
    </div>

    <div class="editor-layout">
      <div class="editor-pane editor-pane--fields">
        <?php if ($isNew): ?>
          <a class="editor-back-wizard" href="./?section=<?= escape($section) ?>&amp;file=new&amp;reset=1">Изменить параметры материала</a>
          <div class="editor-field editor-field--slug">
            <div class="editor-field-head">
              <label for="editor-slug">Адрес страницы латиницей<span class="editor-required" aria-hidden="true"> *</span></label>
            </div>
            <input id="editor-slug" name="slug" value="<?= escape($draft['slug'] ?? '') ?>" required maxlength="70" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="kontrol-upakovki" autocomplete="off" spellcheck="false">
            <p class="editor-field-hint">Используется в адресе страницы, например <?= escape($newFilePrefix) ?>kontrol-upakovki.html. Только латиница, цифры и дефис.</p>
          </div>
        <?php endif; ?>

        <div class="editor-fields-tools">
          <label class="admin-visually-hidden" for="editor-field-search">Поиск по полям</label>
          <input id="editor-field-search" type="search" placeholder="Поиск по названию или тексту поля…" autocomplete="off" disabled>
        </div>
        <div id="editor-fields"></div>
        <p class="editor-empty-search" id="editor-search-empty" hidden>Поля не найдены. Попробуйте изменить запрос.</p>
      </div>

      <aside class="editor-pane editor-pane--preview" id="editor-preview-pane" aria-label="Предпросмотр страницы">
        <div class="editor-preview-head">
          <strong>Предпросмотр</strong>
          <button class="admin-btn admin-btn--secondary admin-btn--sm" id="editor-preview-refresh" type="button" disabled>Обновить</button>
        </div>
        <div class="editor-preview-frame-wrap">
          <iframe id="editor-frame" title="Предпросмотр страницы" sandbox hidden></iframe>
          <div class="editor-preview-placeholder" id="editor-preview-placeholder">Предпросмотр появится после загрузки страницы.</div>
        </div>
        <p class="editor-preview-note">Показывает оформление и содержимое. Изменения попадут на сайт только после нажатия «Опубликовать».</p>
      </aside>
    </div>
  </form>
<?php endif; ?>

<?php if ($showWizard || $selected !== ''): ?>
  <div class="editor-media-modal" id="editor-media-modal" data-csrf="<?= escape($_SESSION['csrf']) ?>" hidden>
    <div class="editor-media-backdrop" data-media-close></div>
    <section class="editor-media-dialog" role="dialog" aria-modal="true" aria-labelledby="editor-media-title" tabindex="-1">
      <header class="editor-media-head">
        <div>
          <h2 id="editor-media-title">Медиатека</h2>
          <p>Выберите файл для поля «<span data-media-field-label>медиа</span>»</p>
        </div>
        <button type="button" class="editor-media-close" data-media-close aria-label="Закрыть медиатеку">
          <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
      </header>
      <div class="editor-media-tools">
        <div class="editor-media-search">
          <label class="admin-visually-hidden" for="editor-media-search">Поиск по медиатеке</label>
          <input id="editor-media-search" type="search" placeholder="Поиск по имени файла…" autocomplete="off">
        </div>
        <div class="editor-media-tabs" role="group" aria-label="Тип файла">
          <button type="button" class="editor-media-tab is-active" data-media-filter="all">Все</button>
          <button type="button" class="editor-media-tab" data-media-filter="image">Изображения</button>
          <button type="button" class="editor-media-tab" data-media-filter="video">Видео</button>
        </div>
        <label class="admin-btn admin-btn--primary admin-btn--sm editor-media-upload">
          Загрузить файл
          <input type="file" id="editor-media-file" accept=".jpg,.jpeg,.png,.webp,.gif,.avif,.mp4,.webm" hidden>
        </label>
      </div>
      <p class="editor-media-hint">Изображения: JPG, PNG, WebP, GIF, AVIF до 8 МБ. Видео: MP4, WebM до 64 МБ.</p>
      <p class="editor-media-status" id="editor-media-status" role="status"></p>
      <div class="editor-media-grid" id="editor-media-grid">
        <?php foreach ($mediaItems as $media): ?>
          <button type="button" class="editor-media-card" data-media-path="<?= escape($media['path']) ?>" data-media-type="<?= escape($media['type']) ?>" data-media-name="<?= escape($media['name']) ?>">
            <span class="editor-media-thumb">
              <?php if ($media['type'] === 'image'): ?>
                <img src="../<?= escape($media['path']) ?>" alt="" loading="lazy">
              <?php else: ?>
                <video src="../<?= escape($media['path']) ?>" muted preload="metadata" playsinline></video>
                <span class="editor-media-play" aria-hidden="true">▶</span>
              <?php endif; ?>
            </span>
            <span class="editor-media-name"><?= escape($media['path']) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
      <p class="editor-media-empty" id="editor-media-empty"<?= $mediaItems ? ' hidden' : '' ?>>Файлы не найдены.</p>
    </section>
  </div>
<?php endif; ?>

<script src="page-editor.js?v=<?= (int) filemtime(ADMIN_ROOT . '/page-editor.js') ?>" defer></script>
