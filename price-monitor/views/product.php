<a class="back" href="<?= linkTo(['date'=>$day]) ?>">← Каталог</a>
<div class="product-head">
  <div><p class="overline"><?= h($product['category']) ?> · <span class="code"><?= h($product['code']) ?></span></p><h1><?= h($product['name']) ?></h1></div>
  <form class="date-form" method="get" action="./"><input type="hidden" name="page" value="product"><input type="hidden" name="code" value="<?= h($product['code']) ?>"><label>Цены на дату<input type="date" required name="date" value="<?= h($day) ?>"></label><button>Показать</button></form>
</div>
<?php if ($calendar && !$offers) { require __DIR__ . '/price-calendar.php'; } ?>
<?php if (!$calendar || $offers): ?>
<section class="verdict" aria-label="Показатели на <?= h($day) ?>">
  <dl class="metrics">
    <div class="metric-main"><dt>Дешевле всего</dt><dd><?= money($stats['min']) ?></dd>
      <?php if ($stats['count']): ?><p><?= h(implode(', ', array_column(array_filter($offers, static fn($o) => (int) $o['in_stock'] === 1 && (int) $o['price_kop'] === $stats['min']), 'shop'))) ?></p><?php endif; ?></div>
    <div><dt>Дороже всего</dt><dd><?= money($stats['max']) ?></dd></div>
    <div><dt>Разброс</dt><dd><?= money($stats['spread']) ?></dd>
      <?php if ($stats['count'] > 1 && $stats['min']): ?><p>+<?= round(100 * $stats['spread'] / $stats['min']) ?>% к минимуму</p><?php endif; ?></div>
  </dl>
  <?= priceScale($offers) ?>
  <?php
  $buy = null;
  foreach ($offers as $offer) {
      if ((int) $offer['in_stock'] === 1 && $offer['source_url'] && ($buy === null || (int) $offer['price_kop'] < (int) $buy['price_kop'])) {
          $buy = $offer;
      }
  }
  ?>
  <?php if ($buy): ?><a class="buy" href="<?= h($buy['source_url']) ?>" target="_blank" rel="noopener noreferrer">Открыть в <?= h($buy['shop']) ?> за <?= money((int) $buy['price_kop']) ?> ↗</a>
  <?php elseif ($offers && !array_filter(array_column($offers, 'source_url'))): ?><p class="demo-note">Учебный пример: магазины условные, ссылок на витрины нет.</p><?php endif; ?>
  <?php if ($offers): ?><p class="scale-key"><span><i class="in-stock"></i>в наличии</span><span><i class="sold-out"></i>нет в наличии — в расчёт не входит</span></p><?php endif; ?>
</section>
<?php if ($calendar): ?><a class="calendar-jump" href="#calendar">Календарь цен по месяцам ↓</a><?php endif; ?>
<?php endif; ?>
<h2>Предложения магазинов</h2>
<?php if ($offers): ?>
<p class="note"><?= $stats['count'] ? 'Для каждого магазина взята последняя запись не позже выбранной даты.' : 'По последним наблюдениям товар закончился во всех магазинах.' ?></p>
<div class="table-scroll"><table><thead><tr><th>Магазин</th><th>Артикул</th><th>Дата записи</th><th>Наличие</th><th class="right">Цена</th></tr></thead><tbody>
<?php foreach ($offers as $offer): ?><tr class="<?= $offer['in_stock'] ? '' : 'unavailable' ?>"><th scope="row"><?php if ($offer['source_url']): ?><a class="source" href="<?= h($offer['source_url']) ?>" target="_blank" rel="noopener noreferrer"><?= h($offer['shop']) ?> ↗</a><?php else: ?><?= h($offer['shop']) ?><?php endif; ?></th><td class="code"><?= h($offer['sku']) ?></td><td><?= h($offer['day']) ?><?php if ($offer['day'] !== $day): ?> <span class="stale">раньше даты</span><?php endif; ?></td><td><span class="pill <?= $offer['in_stock'] ? 'yes' : 'no' ?>"><?= $offer['in_stock'] ? 'В наличии' : 'Нет в наличии' ?></span></td><td class="right price <?= $offer['in_stock'] && (int) $offer['price_kop'] === $stats['min'] ? 'best' : '' ?>"><?= money((int) $offer['price_kop']) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<p class="api-link">JSON для других программ: <a class="source" href="<?= linkTo(['page'=>'api','code'=>$product['code'],'date'=>$day]) ?>">?page=api&amp;code=<?= h($product['code']) ?>&amp;date=<?= h($day) ?></a></p>
<?php elseif ($calendar && $calendar['first_store']): ?>
<p class="note">Первая прямая проверка магазинов — <a class="source" href="<?= linkTo(['page'=>'product','code'=>$product['code'],'date'=>$calendar['first_store']]) ?>"><?= h($calendar['first_store']) ?></a>.</p>
<?php else: ?><p class="empty">К выбранной дате наблюдений по этой модели ещё нет.</p><?php endif; ?>
<?php if ($calendar && $offers) { require __DIR__ . '/price-calendar.php'; } ?>
<?php if ($history || !$calendar): ?>
<h2 class="history-title">История наблюдений</h2>
<?php if ($history): ?><div class="table-scroll"><table><thead><tr><th>Дата</th><th>Магазин</th><th>Наличие</th><th class="right">Цена</th></tr></thead><tbody>
<?php foreach ($history as $record): ?><tr class="<?= $record['in_stock'] ? '' : 'unavailable' ?>"><td><?= h($record['day']) ?></td><td><?= h($record['shop']) ?></td><td><?= $record['in_stock'] ? 'В наличии' : 'Нет в наличии' ?></td><td class="right price"><?= money((int) $record['price_kop']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php else: ?><p class="note">История появится с первого наблюдения.</p><?php endif; ?>
<?php endif; ?>
