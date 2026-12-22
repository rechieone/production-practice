<?php
$chrome = normalizeSiteChrome(is_array($chromeOld ?? null) ? $chromeOld : $chromeSettings);
$headerMenu = is_array($chrome['header_menu']) ? $chrome['header_menu'] : [];
$footerGroups = is_array($chrome['footer_groups']) ? array_values($chrome['footer_groups']) : [];
?>
<form method="post" class="admin-form admin-chrome-form" id="chrome-form">
  <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">

  <section class="admin-settings-card" aria-labelledby="chrome-header-title">
    <div class="admin-settings-card-head">
      <h2 id="chrome-header-title">Шапка сайта</h2>
      <p>Пункты главного меню и кнопка-призыв в шапке. Телефон и почта меняются в разделе «Настройки».</p>
    </div>

    <div class="admin-chrome-grid">
      <div class="admin-field">
        <label for="header_cta_label">Текст кнопки в шапке</label>
        <input id="header_cta_label" name="header_cta_label" type="text" value="<?= escape($chrome['header_cta_label']) ?>" maxlength="80" placeholder="Обсудить задачу">
      </div>
      <div class="admin-field">
        <label for="header_cta_url">Ссылка кнопки в шапке</label>
        <input id="header_cta_url" name="header_cta_url" type="text" value="<?= escape($chrome['header_cta_url']) ?>" maxlength="300" placeholder="brief.html">
      </div>
    </div>

    <div class="admin-chrome-subhead">
      <h3>Пункты меню</h3>
      <p>Порядок строк соответствует порядку ссылок в шапке.</p>
    </div>
    <div class="admin-repeater" data-repeater>
      <div class="admin-repeater-list" data-repeater-list>
        <?php foreach ($headerMenu as $menuIndex => $menuItem): ?>
          <div class="admin-repeater-row" data-repeater-row>
            <div class="admin-field">
              <label class="admin-visually-hidden" for="header-menu-label-<?= (int) $menuIndex ?>">Название пункта меню</label>
              <input id="header-menu-label-<?= (int) $menuIndex ?>" name="header_menu_label[]" type="text" value="<?= escape($menuItem['label'] ?? '') ?>" maxlength="120" placeholder="Название пункта" aria-label="Название пункта меню">
            </div>
            <div class="admin-field">
              <label class="admin-visually-hidden" for="header-menu-url-<?= (int) $menuIndex ?>">Ссылка пункта меню</label>
              <input id="header-menu-url-<?= (int) $menuIndex ?>" name="header_menu_url[]" type="text" value="<?= escape($menuItem['url'] ?? '') ?>" maxlength="300" placeholder="sklady.html" aria-label="Ссылка пункта меню">
            </div>
            <button type="button" class="admin-btn admin-btn--ghost admin-btn--sm admin-repeater-remove" data-repeater-remove>Удалить</button>
          </div>
        <?php endforeach; ?>
      </div>
      <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm" data-repeater-add>Добавить пункт</button>
      <template data-repeater-template>
        <div class="admin-repeater-row" data-repeater-row>
          <div class="admin-field">
            <input name="header_menu_label[]" type="text" maxlength="120" placeholder="Название пункта" aria-label="Название пункта меню">
          </div>
          <div class="admin-field">
            <input name="header_menu_url[]" type="text" maxlength="300" placeholder="sklady.html" aria-label="Ссылка пункта меню">
          </div>
          <button type="button" class="admin-btn admin-btn--ghost admin-btn--sm admin-repeater-remove" data-repeater-remove>Удалить</button>
        </div>
      </template>
    </div>
    <p class="admin-field-hint">Ссылки можно указывать относительными (<code>sklady.html</code>), якорями (<code>#contact</code>) или полными <code>https://…</code>.</p>
  </section>

  <section class="admin-settings-card" aria-labelledby="chrome-footer-title">
    <div class="admin-settings-card-head">
      <h2 id="chrome-footer-title">Подвал сайта</h2>
      <p>Описание, три колонки ссылок и нижняя строка с копирайтом и политикой.</p>
    </div>

    <div class="admin-field">
      <label for="footer_description">Описание в подвале</label>
      <textarea id="footer_description" name="footer_description" rows="3" maxlength="600"><?= escape($chrome['footer_description']) ?></textarea>
    </div>

    <div class="admin-chrome-subhead">
      <h3>Колонки ссылок</h3>
      <p>Три колонки подвала. Контакты (телефон и почта) подставляются автоматически из настроек.</p>
    </div>
    <div class="admin-chrome-columns">
      <?php for ($groupIndex = 0; $groupIndex < 3; $groupIndex++): ?>
        <?php
        $group = $footerGroups[$groupIndex] ?? ['title' => '', 'links' => []];
        $groupTitle = is_array($group) ? (string) ($group['title'] ?? '') : '';
        $groupLinks = is_array($group['links'] ?? null) ? $group['links'] : [];
        ?>
        <section class="admin-chrome-column" aria-label="Колонка подвала <?= $groupIndex + 1 ?>">
          <div class="admin-field">
            <label for="footer_group_title_<?= $groupIndex ?>">Заголовок колонки <?= $groupIndex + 1 ?></label>
            <input id="footer_group_title_<?= $groupIndex ?>" name="footer_group_title_<?= $groupIndex ?>" type="text" value="<?= escape($groupTitle) ?>" maxlength="80" placeholder="<?= $groupIndex === 0 ? 'Отрасли' : ($groupIndex === 1 ? 'Платформа' : 'Связаться с нами') ?>">
          </div>
          <div class="admin-repeater" data-repeater>
            <div class="admin-repeater-list" data-repeater-list>
              <?php foreach ($groupLinks as $linkIndex => $link): ?>
                <div class="admin-repeater-row" data-repeater-row>
                  <div class="admin-field">
                    <input id="footer-group-<?= $groupIndex ?>-label-<?= (int) $linkIndex ?>" name="footer_group_<?= $groupIndex ?>_label[]" type="text" value="<?= escape($link['label'] ?? '') ?>" maxlength="120" placeholder="Название ссылки" aria-label="Название ссылки в колонке <?= $groupIndex + 1 ?>">
                  </div>
                  <div class="admin-field">
                    <input id="footer-group-<?= $groupIndex ?>-url-<?= (int) $linkIndex ?>" name="footer_group_<?= $groupIndex ?>_url[]" type="text" value="<?= escape($link['url'] ?? '') ?>" maxlength="300" placeholder="sklady.html" aria-label="Ссылка в колонке <?= $groupIndex + 1 ?>">
                  </div>
                  <button type="button" class="admin-btn admin-btn--ghost admin-btn--sm admin-repeater-remove" data-repeater-remove>Удалить</button>
                </div>
              <?php endforeach; ?>
            </div>
            <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm" data-repeater-add>Добавить ссылку</button>
            <template data-repeater-template>
              <div class="admin-repeater-row" data-repeater-row>
                <div class="admin-field">
                  <input name="footer_group_<?= $groupIndex ?>_label[]" type="text" maxlength="120" placeholder="Название ссылки" aria-label="Название ссылки в колонке <?= $groupIndex + 1 ?>">
                </div>
                <div class="admin-field">
                  <input name="footer_group_<?= $groupIndex ?>_url[]" type="text" maxlength="300" placeholder="sklady.html" aria-label="Ссылка в колонке <?= $groupIndex + 1 ?>">
                </div>
                <button type="button" class="admin-btn admin-btn--ghost admin-btn--sm admin-repeater-remove" data-repeater-remove>Удалить</button>
              </div>
            </template>
          </div>
        </section>
      <?php endfor; ?>
    </div>

    <div class="admin-chrome-subhead">
      <h3>Нижняя строка</h3>
    </div>
    <div class="admin-chrome-grid">
      <div class="admin-field">
        <label for="footer_copyright">Копирайт</label>
        <input id="footer_copyright" name="footer_copyright" type="text" value="<?= escape($chrome['footer_copyright']) ?>" maxlength="300">
      </div>
      <div class="admin-field">
        <label for="footer_credits">Подпись разработчика</label>
        <input id="footer_credits" name="footer_credits" type="text" value="<?= escape($chrome['footer_credits']) ?>" maxlength="300">
      </div>
      <div class="admin-field">
        <label for="footer_privacy_label">Текст ссылки на политику</label>
        <input id="footer_privacy_label" name="footer_privacy_label" type="text" value="<?= escape($chrome['footer_privacy_label']) ?>" maxlength="160">
      </div>
      <div class="admin-field">
        <label for="footer_privacy_url">Ссылка на политику</label>
        <input id="footer_privacy_url" name="footer_privacy_url" type="text" value="<?= escape($chrome['footer_privacy_url']) ?>" maxlength="300">
      </div>
    </div>
  </section>

  <div class="admin-form-actions">
    <button class="admin-btn admin-btn--primary" name="action" value="save_chrome">Сохранить шапку и подвал</button>
  </div>
</form>
