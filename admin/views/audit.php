<?php
$auditEntries = getAuditLog($db, 150);
$auditLabels = [
    'login' => 'Вход в админку',
    'admin_setup' => 'Первичная настройка',
    'settings_save' => 'Настройки сайта',
    'password_change' => 'Смена пароля',
    'request_status' => 'Статус заявки',
    'request_meta' => 'Заметка к заявке',
    'page_publish' => 'Публикация страницы',
    'page_rollback' => 'Откат версии',
    'media_upload' => 'Загрузка файла',
    'media_delete' => 'Удаление файла',
    'chrome_save' => 'Шапка и подвал',
    'scripts_save' => 'Скрипты сайта',
];
?>
<?php if (!$auditEntries): ?>
  <div class="admin-empty admin-empty--list">
    <p>Журнал пока пуст. Здесь появятся входы в админку, публикации, смена статусов, загрузка файлов и другие действия.</p>
  </div>
<?php else: ?>
  <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Журнал действий">
    <table class="audit-table">
      <thead>
        <tr>
          <th scope="col">Дата</th>
          <th scope="col">Действие</th>
          <th scope="col">Подробности</th>
          <th scope="col">Пользователь</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($auditEntries as $entry): ?>
          <?php $entryDate = new DateTimeImmutable($entry['created_at']); ?>
          <tr>
            <td class="audit-date"><?= escape($entryDate->format('d.m.Y, H:i')) ?></td>
            <td><span class="admin-chip admin-chip--neutral"><?= escape($auditLabels[$entry['action']] ?? $entry['action']) ?></span></td>
            <td class="audit-details"><?= escape($entry['details']) ?></td>
            <td><?= escape($entry['admin_login']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
