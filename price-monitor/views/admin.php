<?php
$csrf = '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
$rightNames = [
    'view' => 'Просмотр каталога, карточек и API',
    'import' => 'Загрузка прайс-листа CSV',
    'refresh' => 'Сбор цен с сайтов магазинов',
    'register' => 'Регистрация карточек магазинов (JSON)',
    'audit' => 'Просмотр журнала действий',
    'users' => 'Создание учётных записей',
];
?>
<p class="overline">Роль: <?= h(Access::ROLES[$role]) ?></p>
<h1>Управление данными</h1>
<?php if ($flash): ?><p class="flash <?= h($flash[0]) ?>" role="status"><?= h($flash[1]) ?></p><?php endif; ?>

<dl class="stats">
  <div><dt>Наблюдений цен</dt><dd><?= (int) $summary['observations'] ?></dd></div>
  <div><dt>Последняя дата</dt><dd><?= h((string) $summary['last_day']) ?></dd></div>
  <div><dt>Магазинов</dt><dd><?= (int) $summary['shops'] ?></dd></div>
  <div><dt>Карточек на сайтах</dt><dd><?= (int) $summary['sources'] ?></dd></div>
</dl>

<div class="panels">
  <section class="panel">
    <h2>Загрузить прайс-лист</h2>
    <p class="note">CSV в UTF-8 со столбцами <code>shop,sku,day,price_rub,in_stock</code>. Файл принимается целиком или не принимается совсем.</p>
    <form method="post" action="./?page=admin" enctype="multipart/form-data"><?= $csrf ?>
      <input type="hidden" name="action" value="import">
      <label>Файл CSV<input type="file" name="csv" accept=".csv,text/csv" required></label>
      <button>Загрузить</button>
    </form>
  </section>
  <section class="panel">
    <h2>Обновить цены с сайтов</h2>
    <p class="note">Читает зарегистрированные карточки 4FRAG, XCOM-SHOP и KNS и записывает цены за сегодняшнюю московскую дату. Нужен интернет, занимает до минуты.</p>
    <form method="post" action="./?page=admin"><?= $csrf ?>
      <input type="hidden" name="action" value="refresh">
      <button>Обновить цены</button>
    </form>
  </section>
  <?php if (Access::can($role, 'register')): ?>
  <section class="panel">
    <h2>Карточки магазинов</h2>
    <p class="note">JSON-список «магазин, артикул, модель, артикул производителя, адрес карточки». Пример — <code>data/retail-sources.json</code>.</p>
    <form method="post" action="./?page=admin" enctype="multipart/form-data"><?= $csrf ?>
      <input type="hidden" name="action" value="register">
      <label>Файл JSON<input type="file" name="json" accept=".json,application/json" required></label>
      <button>Зарегистрировать</button>
    </form>
  </section>
  <section class="panel">
    <h2>Новая учётная запись</h2>
    <form method="post" action="./?page=admin" class="user-form"><?= $csrf ?>
      <input type="hidden" name="action" value="user">
      <label>Логин<input name="login" required pattern="[a-z0-9_.\-]{3,32}"></label>
      <label>Имя<input name="name" required maxlength="60"></label>
      <label>Роль<select name="role"><option value="operator">Оператор данных</option><option value="admin">Администратор</option></select></label>
      <label>Пароль<input name="password" type="password" required minlength="8"></label>
      <button>Создать</button>
    </form>
  </section>
  <?php endif; ?>
</div>

<h2>Права ролей</h2>
<div class="table-scroll"><table class="rights"><thead><tr><th>Действие</th><?php foreach (Access::ROLES as $name): ?><th class="center"><?= h($name) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach (Access::matrix() as $right => $roles): ?><tr><td><?= h($rightNames[$right]) ?></td><?php foreach ($roles as $allowed): ?><td class="center"><?= $allowed ? '<span class="yes">✓</span>' : '<span class="no">—</span>' ?></td><?php endforeach; ?></tr><?php endforeach; ?>
</tbody></table></div>

<?php if ($accounts): ?>
<h2>Учётные записи</h2>
<div class="table-scroll"><table><thead><tr><th>Логин</th><th>Имя</th><th>Роль</th></tr></thead><tbody>
<?php foreach ($accounts as $account): ?><tr><td class="code"><?= h($account['login']) ?></td><td><?= h($account['name']) ?></td><td><?= h(Access::ROLES[$account['role']]) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>

<?php if (Access::can($role, 'audit')): ?>
<h2>Журнал действий</h2>
<?php if ($journal): ?>
<div class="table-scroll"><table><thead><tr><th>Время (МСК)</th><th>Пользователь</th><th>Действие</th><th>Подробности</th></tr></thead><tbody>
<?php foreach ($journal as $entry): ?><tr><td><?= h($entry['at']) ?></td><td><?= h($entry['name']) ?> <span class="code"><?= h($entry['login']) ?></span></td><td><?= h($entry['action']) ?></td><td><?= h($entry['details']) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php else: ?><p class="note">Действий пока не было.</p><?php endif; ?>
<?php endif; ?>
