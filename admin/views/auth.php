<form class="admin-form" method="post">
  <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
  <label for="username">Логин</label>
  <input id="username" name="username" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" required<?= $needsSetup ? ' value="admin" readonly' : '' ?>>
  <label for="password">Пароль<?= $needsSetup ? ' (минимум 12 символов)' : '' ?></label>
  <input id="password" name="password" type="password" autocomplete="<?= $needsSetup ? 'new-password' : 'current-password' ?>" required>
  <button class="admin-btn admin-btn--primary admin-btn--block" name="action" value="<?= $needsSetup ? 'setup' : 'login' ?>"><?= $needsSetup ? 'Создать и войти' : 'Войти' ?></button>
</form>
