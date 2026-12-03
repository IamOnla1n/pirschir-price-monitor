<?php
declare(strict_types=1);

require_once $root . '/src/PriceCalendar.php';
$calendarDb = emptyCatalog($root);
RetailSources::register($calendarDb, $root . '/data/retail-sources.json');
ImportPrices::read($calendarDb, $root . '/data/retail-2026-11-26.csv');
$calendarDb->exec(file_get_contents($root . '/data/razer-history-2026-11-30.sql'));
$calendarModel = new PriceCalendar($calendarDb);
$calendarCatalog = new PriceCatalog($calendarDb);
$mic = 'RAZER-SEIREN-V3-MINI-BK';
$october = $calendarModel->forProduct($mic, '2026-10-25');
expectSame([$october['first'], $october['last'], $october['count'], count($october['entries'])],
    ['2026-08-27', '2026-11-30', 66, 31], '66 дат календаря, зафиксированы все дни октября');
expectSame([$october['previous'], $october['next'], $october['observation']['archive_price']],
    ['2026-09-25', '2026-11-25', 449900], 'переход на тот же день соседнего месяца');
$gap = $calendarModel->forProduct($mic, '2026-11-25');
expectSame([isset($gap['entries']['2026-11-25']), $gap['observation']['day'], $gap['observation']['archive_price']],
    [false, '2026-11-24', 469900], 'день без записи сохраняет дату последнего наблюдения');
expectSame($calendarCatalog->offers($mic, '2026-11-25'), [], 'архив не приписывает цену или наличие магазину');
expectSame($calendarModel->forProduct($mic, '2026-10-31')['next'], '2026-11-30', 'переход между месяцами разной длины');
$november = $calendarModel->forProduct($mic, '2026-11-30');
expectSame([$november['observation']['store_count'], $november['observation']['store_price'], $november['next']],
    [2, 520000, null], 'последняя дата показывает две прямые проверки');
expectSame(PriceCatalog::statistics($calendarCatalog->offers($mic, '2026-11-30')),
    ['count'=>2, 'min'=>520000, 'max'=>599000, 'spread'=>79000], 'разброс прямых цен за 30 ноября');
require_once $root . '/views/helpers.php';
$day = '2026-07-01';
$search = $mic;
$before = $calendarModel->forProduct($mic, $day);
$products = $calendarCatalog->products($day, $search);
ob_start();
require $root . '/views/catalog.php';
$catalogHtml = ob_get_clean();
expectSame([
    $before['observation'], $before['previous'], $before['next'],
    str_contains($catalogHtml, 'Наблюдений ещё нет'), str_contains($catalogHtml, 'нет в наличии'),
], [null, null, '2026-08-27', true, false], 'до первого наблюдения каталог и календарь показывают отсутствие данных');
expectSame($calendarModel->forProduct($mic, '2027-01-03')['previous'], '2026-11-30', 'возврат к концу истории');
expectSame($calendarModel->forProduct('ATLAS-1T', '2026-10-01'), null, 'учебные карточки без внешнего архива');
$item = $calendarCatalog->products('2026-09-25', $mic)[0];
expectSame([$item['archive_day'], $item['archive_price'], $item['known_count']],
    ['2026-09-25', 539900, 0], 'каталог показывает архивную цену с датой');
