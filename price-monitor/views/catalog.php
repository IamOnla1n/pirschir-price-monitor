<div class="intro"><p class="overline">Оборудование для игровой студии</p><h1>Каталог товаров</h1>
<p>Накопители для монтажа, карты захвата игрового видео и периферия. Выберите модель для сравнения цен.</p></div>
<form class="filters" method="get" action="./">
  <label>Название или код<input type="search" name="q" value="<?= h($search) ?>" placeholder="Например, Atlas A1"></label>
  <label>Цены на дату<input type="date" required name="date" value="<?= h($day) ?>"></label>
  <button>Показать</button>
</form>
<div class="cards">
<?php foreach ($products as $item): ?>
  <a class="card" href="<?= linkTo(['page'=>'product','code'=>$item['code'],'date'=>$day]) ?>">
    <p class="overline"><?= h($item['category']) ?> · <?= $item['source_count'] ? 'Данные магазинов' : 'Учебный набор' ?></p><h2><?= h($item['name']) ?></h2><p class="code"><?= h($item['code']) ?></p>
    <div class="card-price"><?= $item['minimum'] !== null ? 'от ' . money((int) $item['minimum']) : '—' ?></div>
    <div class="card-foot"><span><?= $item['known_count'] ? 'В наличии у магазинов: ' . (int) $item['available_count'] : 'Наблюдений ещё нет' ?></span><span aria-hidden="true">→</span></div>
  </a>
<?php endforeach; ?>
</div>
<?php if (!$products): ?><p class="empty">По вашему запросу товаров не найдено. Попробуйте часть названия или код модели.</p><?php endif; ?>
