<a class="back" href="<?= linkTo(['date'=>$day]) ?>">← Каталог</a>
<div class="product-head"><div><p class="overline"><?= h($product['category']) ?> · <?= h($product['code']) ?></p><h1><?= h($product['name']) ?></h1></div>
  <form class="date-form" method="get" action="./"><input type="hidden" name="page" value="product"><input type="hidden" name="code" value="<?= h($product['code']) ?>"><label>Цены на дату<input type="date" required name="date" value="<?= h($day) ?>"></label><button>Показать</button></form>
</div>
<?php if ($calendar && !$offers) { require __DIR__ . '/price-calendar.php'; } ?>
<?php if (!$calendar || $offers): ?>
<?php if ($calendar): ?><a class="calendar-jump" href="#calendar">Календарь цен по месяцам ↓</a><?php endif; ?>
<dl class="metrics"><div><dt>Минимум</dt><dd><?= money($stats['min']) ?></dd></div><div><dt>Максимум</dt><dd><?= money($stats['max']) ?></dd></div><div><dt>Разброс</dt><dd><?= money($stats['spread']) ?></dd></div></dl>
<?php endif; ?>
<h2>Предложения магазинов</h2>
<?php if ($offers): ?>
<p class="note"><?= $stats['count'] ? 'В расчёт входят доступные предложения. Для каждого магазина взята последняя запись к выбранной дате.' : 'По последним наблюдениям товар закончился во всех магазинах.' ?></p>
<div class="table-scroll"><table><thead><tr><th>Магазин</th><th>Артикул</th><th>Дата записи</th><th>Наличие</th><th class="right">Цена</th></tr></thead><tbody>
<?php foreach ($offers as $offer): ?><tr class="<?= $offer['in_stock'] ? '' : 'unavailable' ?>"><th scope="row"><?php if ($offer['source_url']): ?><a class="source" href="<?= h($offer['source_url']) ?>" target="_blank" rel="noopener noreferrer"><?= h($offer['shop']) ?> ↗</a><?php else: ?><?= h($offer['shop']) ?><?php endif; ?></th><td><?= h($offer['sku']) ?></td><td><?= h($offer['day']) ?></td><td><?= $offer['in_stock'] ? 'В наличии' : 'Нет в наличии' ?></td><td class="right <?= $offer['in_stock'] && (int) $offer['price_kop'] === $stats['min'] ? 'best' : '' ?>"><?= money((int) $offer['price_kop']) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<?php elseif ($calendar && $calendar['first_store']): ?>
<p class="note">Первая прямая проверка магазинов — <a class="source" href="<?= linkTo(['page'=>'product','code'=>$product['code'],'date'=>$calendar['first_store']]) ?>"><?= h($calendar['first_store']) ?></a>.</p>
<?php else: ?><p class="empty">К выбранной дате наблюдений по этой модели ещё нет.</p><?php endif; ?>
<p class="note">Тот же срез в формате JSON: <a class="source" href="<?= linkTo(['page'=>'api','code'=>$product['code'],'date'=>$day]) ?>">?page=api&amp;code=<?= h($product['code']) ?>&amp;date=<?= h($day) ?></a></p>
<?php if ($calendar && $offers) { require __DIR__ . '/price-calendar.php'; } ?>
<?php if ($history || !$calendar): ?>
<h2 class="history-title">История наблюдений</h2>
<?php if ($history): ?><div class="table-scroll"><table><thead><tr><th>Дата</th><th>Магазин</th><th>Наличие</th><th class="right">Цена</th></tr></thead><tbody>
<?php foreach ($history as $record): ?><tr><td><?= h($record['day']) ?></td><td><?= h($record['shop']) ?></td><td><?= $record['in_stock'] ? 'В наличии' : 'Нет в наличии' ?></td><td class="right"><?= money((int) $record['price_kop']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php else: ?><p class="note">История появится с первого наблюдения.</p><?php endif; ?>
<?php endif; ?>
