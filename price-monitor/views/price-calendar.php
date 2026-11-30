<?php
$dateLink = static fn(string $date): string =>
    linkTo(['page' => 'product', 'code' => $product['code'], 'date' => $date]) . '#calendar';
$record = $calendar['observation'];
?>
<section class="price-calendar" id="calendar" aria-labelledby="calendar-title">
  <h2 id="calendar-title">Календарь цен</h2>
  <p class="calendar-period">Дней с записями — <?= (int) $calendar['count'] ?> ·
    <a href="<?= $dateLink($calendar['first']) ?>"><?= h($calendar['first']) ?></a> —
    <a href="<?= $dateLink($calendar['last']) ?>"><?= h($calendar['last']) ?></a></p>
  <div class="calendar-selection">
    <strong><?= h($day) ?></strong>
    <?php if ($record === null): ?>
      <span>Наблюдения начались <a href="<?= $dateLink($calendar['first']) ?>"><?= h($calendar['first']) ?></a>.</span>
    <?php else: ?>
      <?php if ($record['day'] !== $day): ?>
        <span>В этот день записи нет. Последнее наблюдение за <a href="<?= $dateLink($record['day']) ?>"><?= h($record['day']) ?></a>.</span>
      <?php endif; ?>
      <?php if ($record['store_count'] > 0): ?>
        <span><?= $record['store_price'] !== null ? 'Минимум проверенных в тот день магазинов' : 'В проверенных магазинах товара не было' ?></span>
        <?php if ($record['store_price'] !== null): ?><b><?= money((int) $record['store_price']) ?></b><?php endif; ?>
      <?php endif; ?>
      <?php if ($record['archive_price'] !== null): ?>
        <span>Цена в архиве «<?= h($calendar['source']['publisher']) ?>»</span><b><?= money((int) $record['archive_price']) ?></b>
      <?php endif; ?>
    <?php endif; ?>
  </div>
  <div class="month-nav">
    <?php if ($calendar['previous']): ?>
      <a rel="prev" aria-label="Предыдущий месяц" href="<?= $dateLink($calendar['previous']) ?>">← Назад</a>
    <?php else: ?><span></span><?php endif; ?>
    <h3><?= h(monthTitle($day)) ?></h3>
    <?php if ($calendar['next']): ?>
      <a rel="next" aria-label="Следующий месяц" href="<?= $dateLink($calendar['next']) ?>">Вперёд →</a>
    <?php else: ?><span></span><?php endif; ?>
  </div>
  <table class="month-grid" aria-label="Цены по дням, <?= h(monthTitle($day)) ?>">
    <thead><tr><?php foreach (['Пн','Вт','Ср','Чт','Пт','Сб','Вс'] as $weekday): ?><th scope="col"><?= $weekday ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($calendar['weeks'] as $week): ?>
      <tr>
      <?php foreach ($week as $date): ?>
        <?php if (!$date): ?><td></td><?php continue; endif; ?>
        <?php
        $entry = $calendar['entries'][$date] ?? null;
        $direct = $entry !== null && $entry['store_count'] > 0
            && ($entry['store_price'] !== null || $entry['archive_price'] === null);
        $price = $entry['store_price'] ?? $entry['archive_price'] ?? null;
        $kind = $direct ? 'Проверка магазинов' : 'Архив';
        $label = !$entry ? 'нет наблюдения' : $kind . ', ' . ($price !== null ? money((int) $price) : 'нет в наличии');
        ?>
        <td><a href="<?= $dateLink($date) ?>" aria-label="<?= h($date . ', ' . $label) ?>"
               <?= $day === $date ? 'aria-current="date"' : '' ?>
               class="<?= $direct ? 'direct-day' : ($entry ? 'archive-day' : 'empty-day') ?>">
          <span><?= (int) substr($date, 8) ?></span>
          <strong><?= $price !== null ? money((int) $price) : '—' ?></strong>
        </a></td>
      <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="calendar-key"><span><i></i> Архив модели</span><span><i class="direct-key"></i> Проверка магазинов</span><span>— Нет записи о цене</span></p>
  <p class="calendar-source">В архиве указана цена нового микрофона без уценки. Магазин и наличие для каждой даты источник не указывает.
    <a href="<?= h($calendar['source']['url']) ?>" target="_blank" rel="noopener noreferrer">График «<?= h($calendar['source']['publisher']) ?>» ↗</a></p>
</section>
