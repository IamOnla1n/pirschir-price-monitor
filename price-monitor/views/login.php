<section class="login">
  <h1>Вход</h1>
  <p class="lead">Цены смотрят без входа. Войти нужно оператору данных, чтобы загрузить прайс-лист или обновить цены с сайтов, и администратору, чтобы управлять карточками магазинов и учётными записями.</p>
  <?php if ($flash): ?><p class="flash <?= h($flash[0]) ?>" role="status"><?= h($flash[1]) ?></p><?php endif; ?>
  <form method="post" action="./?page=login" class="login-form">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <label>Логин<input name="login" required autocomplete="username" maxlength="32"></label>
    <label>Пароль<input name="password" type="password" required autocomplete="current-password"></label>
    <button>Войти</button>
  </form>
  <p class="note">Учётные записи для демонстрации: <code>operator</code> / <code>operator2026</code> и <code>admin</code> / <code>admin2026</code>.</p>
</section>
