<?php
$settingsPhoneValue = is_array($submittedSettings) ? ($submittedSettings['phone'] ?? '') : $phone;
$settingsEmailValue = is_array($submittedSettings) ? ($submittedSettings['email'] ?? '') : $email;
$phoneDigits = preg_replace('/[^0-9]/', '', $settingsPhoneValue);
$previewPhoneHref = $phoneDigits !== '' ? 'tel:+' . $phoneDigits : '#';
$previewEmailHref = filter_var($settingsEmailValue, FILTER_VALIDATE_EMAIL) ? 'mailto:' . $settingsEmailValue : '#';
$phoneError = $settingsErrors['phone'] ?? '';
$emailError = $settingsErrors['email'] ?? '';
$currentPasswordError = $passwordErrors['current_password'] ?? '';
$newPasswordError = $passwordErrors['new_password'] ?? '';
$confirmPasswordError = $passwordErrors['new_password_confirm'] ?? '';
?>
<div class="admin-settings-grid">
  <section class="admin-settings-card" aria-labelledby="settings-contacts-title">
    <div class="admin-settings-card-head">
      <h2 id="settings-contacts-title">Контакты на сайте</h2>
      <p>Телефон и почта подставляются в шапку, подвал и контактные ссылки сайта.</p>
    </div>
    <form class="admin-form admin-settings-form" method="post" data-contact-form>
      <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
      <div class="admin-field<?= $phoneError !== '' ? ' has-error' : '' ?>">
        <label for="phone">Телефон сайта</label>
        <input id="phone" name="phone" type="tel" value="<?= escape($settingsPhoneValue) ?>" maxlength="40" required autocomplete="tel" inputmode="tel" aria-describedby="phone-hint<?= $phoneError !== '' ? ' phone-error' : '' ?>"<?= $phoneError !== '' ? ' aria-invalid="true"' : '' ?>>
        <p class="admin-field-hint" id="phone-hint">Формат: +7 (495) 120-45-90. Ссылка «Позвонить» на сайте использует цифры номера.</p>
        <?php if ($phoneError !== ''): ?><p class="admin-field-error" id="phone-error" role="alert"><?= escape($phoneError) ?></p><?php endif; ?>
      </div>
      <div class="admin-field<?= $emailError !== '' ? ' has-error' : '' ?>">
        <label for="email">Почта сайта</label>
        <input id="email" name="email" type="email" value="<?= escape($settingsEmailValue) ?>" maxlength="254" required autocomplete="email" aria-describedby="email-hint<?= $emailError !== '' ? ' email-error' : '' ?>"<?= $emailError !== '' ? ' aria-invalid="true"' : '' ?>>
        <p class="admin-field-hint" id="email-hint">На этот адрес будут приходить письма с форм сайта.</p>
        <?php if ($emailError !== ''): ?><p class="admin-field-error" id="email-error" role="alert"><?= escape($emailError) ?></p><?php endif; ?>
      </div>

      <div class="admin-contact-preview" aria-label="Предпросмотр контактов на сайте">
        <p class="admin-preview-title">Предпросмотр на сайте</p>
        <div class="admin-preview-list">
          <a class="admin-preview-row" href="<?= escape($previewPhoneHref) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 3h4l2 5-3 2a14 14 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2C10 21 3 14 3 5a2 2 0 0 1 2-2Z"/></svg>
            <span data-preview-phone><?= escape($settingsPhoneValue) ?></span>
          </a>
          <a class="admin-preview-row" href="<?= escape($previewEmailHref) ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="1"/><path d="m4 7 8 6 8-6"/></svg>
            <span data-preview-email><?= escape($settingsEmailValue) ?></span>
          </a>
        </div>
      </div>

      <div class="admin-form-actions">
        <button class="admin-btn admin-btn--primary" name="action" value="save">Сохранить контакты</button>
      </div>
    </form>
  </section>

  <section class="admin-settings-card" aria-labelledby="settings-security-title">
    <div class="admin-settings-card-head">
      <h2 id="settings-security-title">Безопасность</h2>
      <p>Смена пароля администратора. После сохранения текущая сессия останется активной.</p>
    </div>
    <form class="admin-form admin-settings-form" method="post" data-password-form>
      <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
      <div class="admin-field<?= $currentPasswordError !== '' ? ' has-error' : '' ?>">
        <label for="current_password">Текущий пароль</label>
        <input id="current_password" name="current_password" type="password" required autocomplete="current-password" aria-describedby="<?= $currentPasswordError !== '' ? 'current-password-error' : '' ?>"<?= $currentPasswordError !== '' ? ' aria-invalid="true"' : '' ?>>
        <?php if ($currentPasswordError !== ''): ?><p class="admin-field-error" id="current-password-error" role="alert"><?= escape($currentPasswordError) ?></p><?php endif; ?>
      </div>
      <div class="admin-field<?= $newPasswordError !== '' ? ' has-error' : '' ?>">
        <label for="new_password">Новый пароль</label>
        <input id="new_password" name="new_password" type="password" required minlength="12" maxlength="72" autocomplete="new-password" aria-describedby="new-password-hint<?= $newPasswordError !== '' ? ' new-password-error' : '' ?>"<?= $newPasswordError !== '' ? ' aria-invalid="true"' : '' ?>>
        <p class="admin-field-hint" id="new-password-hint">От 12 до 72 символов. Не используйте этот пароль на других сайтах.</p>
        <?php if ($newPasswordError !== ''): ?><p class="admin-field-error" id="new-password-error" role="alert"><?= escape($newPasswordError) ?></p><?php endif; ?>
      </div>
      <div class="admin-field<?= $confirmPasswordError !== '' ? ' has-error' : '' ?>">
        <label for="new_password_confirm">Повторите новый пароль</label>
        <input id="new_password_confirm" name="new_password_confirm" type="password" required minlength="12" maxlength="72" autocomplete="new-password" aria-describedby="<?= $confirmPasswordError !== '' ? 'confirm-password-error' : '' ?>"<?= $confirmPasswordError !== '' ? ' aria-invalid="true"' : '' ?>>
        <?php if ($confirmPasswordError !== ''): ?><p class="admin-field-error" id="confirm-password-error" role="alert"><?= escape($confirmPasswordError) ?></p><?php endif; ?>
      </div>
      <div class="admin-form-actions">
        <button class="admin-btn admin-btn--primary" name="action" value="change_password">Изменить пароль</button>
      </div>
    </form>
  </section>
</div>
