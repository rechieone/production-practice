<?php
$scriptSettings = is_array($scriptsOld ?? null)
    ? array_replace($chromeSettings, [
        'head_scripts' => (string) ($scriptsOld['head_scripts'] ?? ''),
        'body_scripts' => (string) ($scriptsOld['body_scripts'] ?? ''),
    ])
    : $chromeSettings;
?>
<div class="admin-settings-grid admin-scripts-grid">
  <section class="admin-settings-card" aria-labelledby="scripts-title">
    <div class="admin-settings-card-head">
      <h2 id="scripts-title">Скрипты сайта</h2>
      <p>Коды аналитики и другие сниппеты. Подключаются на всех страницах сайта после сохранения.</p>
    </div>
    <form method="post" class="admin-form admin-settings-form">
      <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
      <div class="admin-field">
        <label for="head_scripts">Код для &lt;head&gt;</label>
        <textarea id="head_scripts" name="head_scripts" rows="10" class="admin-code" spellcheck="false" placeholder="<script>...</script> или <meta ...>"><?= escape((string) ($scriptSettings['head_scripts'] ?? '')) ?></textarea>
        <p class="admin-field-hint">Вставляется в <code>&lt;head&gt;</code> всех страниц: мета-теги, стили, счётчики аналитики.</p>
      </div>
      <div class="admin-field">
        <label for="body_scripts">Код перед &lt;/body&gt;</label>
        <textarea id="body_scripts" name="body_scripts" rows="10" class="admin-code" spellcheck="false" placeholder="<script>...</script>"><?= escape((string) ($scriptSettings['body_scripts'] ?? '')) ?></textarea>
        <p class="admin-field-hint">Вставляется в конец <code>&lt;body&gt;</code>: чаты, пиксели, дополнительные скрипты.</p>
      </div>
      <div class="admin-form-actions">
        <button class="admin-btn admin-btn--primary" name="action" value="save_scripts">Сохранить скрипты</button>
      </div>
    </form>
  </section>

  <aside class="admin-settings-card admin-scripts-help" aria-labelledby="scripts-help-title">
    <div class="admin-settings-card-head">
      <h2 id="scripts-help-title">Как это работает</h2>
      <p>Безопасное подключение внешних сервисов без правки HTML-страниц.</p>
    </div>
    <ul class="admin-scripts-notes">
      <li>Код из первого поля добавляется в <code>&lt;head&gt;</code>, из второго — перед закрывающим <code>&lt;/body&gt;</code>.</li>
      <li>Теги <code>&lt;script&gt;</code>, <code>&lt;style&gt;</code> и <code>&lt;meta&gt;</code> подключаются динамически на всех страницах, где работает <code>js/script.js</code>.</li>
      <li>Подходят Яндекс.Метрика, Google Analytics, коды подтверждения поисковиков и онлайн-чаты.</li>
      <li>Перед сохранением проверьте код: ошибка в скрипте может повлиять на все страницы сайта.</li>
      <li>Изменения фиксируются в журнале действий.</li>
    </ul>
  </aside>
</div>
