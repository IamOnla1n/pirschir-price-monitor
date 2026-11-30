<?php
$categories = [];
foreach ($products as $item) {
    $categories[$item['category']][] = $item;
}
$allCategories = ['Микрофон', 'Веб-камера', 'Карта видеозахвата', 'Накопитель', 'Клавиатура'];
$rank = array_flip($allCategories);
uksort($categories, static fn(string $a, string $b): int => ($rank[$a] ?? 99) <=> ($rank[$b] ?? 99));
?>
<section class="hero">
  <p class="overline">Оборудование для записи игрового видео</p>
  <h1>Где дешевле <span>на&nbsp;выбранную дату</span></h1>
  <p class="lead">Сервис сравнивает одну и ту же модификацию товара в разных магазинах. Для каждой цены видно, когда её зафиксировали и был ли товар в наличии.</p>
  <form class="filters" method="get" action="./">
    <label>Название или код<input type="search" name="q" value="<?= h($search) ?>" placeholder="Например, Seiren или Kiyo"></label>
    <label>Цены на дату<input type="date" required name="date" value="<?= h($day) ?>"></label>
    <button>Показать</button>
  </form>
  <nav class="chips" aria-label="Категории">
    <a href="<?= linkTo(['date' => $day]) ?>" <?= $search === '' ? 'aria-current="true"' : '' ?>>Все</a>
    <?php foreach ($allCategories as $category): ?>
      <a href="<?= linkTo(['q' => $category, 'date' => $day]) ?>" <?= $search === $category ? 'aria-current="true"' : '' ?>><?= h($category) ?></a>
    <?php endforeach; ?>
  </nav>
</section>

<?php foreach ($categories as $category => $items): ?>
<section class="group">
  <h2 class="group-title"><?= h($category) ?> <span><?= count($items) ?></span></h2>
  <div class="cards">
  <?php foreach ($items as $item): ?>
    <a class="card <?= $item['source_count'] ? 'live' : 'demo' ?>" href="<?= linkTo(['page'=>'product','code'=>$item['code'],'date'=>$day]) ?>">
      <span class="badge"><?= $item['source_count'] ? 'Цены магазинов' : 'Учебный набор' ?></span>
      <h3><?= h($item['name']) ?></h3>
      <span class="code"><?= h($item['code']) ?></span>
      <?php if (!$item['known_count'] && $item['archive_price'] !== null): ?>
        <div class="card-price"><?= money((int) $item['archive_price']) ?></div>
        <div class="mini-scale empty" aria-hidden="true"></div>
        <p class="card-foot">Архивная цена за <?= h($item['archive_day']) ?></p>
      <?php else: ?>
        <div class="card-price"><?= $item['minimum'] !== null ? '<small>от</small> ' . money((int) $item['minimum']) : '<span class="none">нет в наличии</span>' ?></div>
        <?= miniScale($item['available_prices']) ?>
        <p class="card-foot">
          <?php if (!$item['known_count']): ?>Наблюдений ещё нет
          <?php else: ?>В наличии <?= (int) $item['available_count'] ?> из <?= (int) $item['known_count'] ?><?php if ($item['maximum'] !== null && $item['maximum'] !== $item['minimum']): ?> · до <?= money((int) $item['maximum']) ?><?php endif; ?>
          <?php endif; ?>
        </p>
      <?php endif; ?>
    </a>
  <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
<?php if (!$products): ?><p class="empty">Ничего не найдено. Введите часть названия, например «Kiyo», или код модели.</p><?php endif; ?>
