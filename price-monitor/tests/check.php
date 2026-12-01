<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/src/Database.php';
require_once $root . '/src/PriceCatalog.php';
require_once $root . '/src/ImportPrices.php';
require_once $root . '/src/RetailSources.php';

function emptyCatalog(string $root): PDO
{
    // Каждое соединение получает отдельную временную базу в памяти процесса.
    putenv('PRICE_DB=:memory:');
    $db = Database::open();
    foreach (['schema', 'catalog', 'capture', 'sources', 'price_archive'] as $file) {
        $db->exec(file_get_contents($root . '/db/' . $file . '.sql'));
    }
    return $db;
}

function expectSame(mixed $actual, mixed $expected, string $scenario): void
{
    if ($actual !== $expected) {
        throw new RuntimeException('Не пройдена проверка: ' . $scenario);
    }
    echo 'OK — ', $scenario, PHP_EOL;
}

$demo = $root . '/data/demo.csv';
$db = emptyCatalog($root);
expectSame(Database::write($db, fn() => ImportPrices::read($db, $demo)), [20, 0], 'первичная загрузка');
expectSame(Database::write($db, fn() => ImportPrices::read($db, $demo)), [0, 20], 'повторная загрузка');
$catalog = new PriceCatalog($db);
$mapping = $root . '/data/retail-sources.json';
expectSame(Database::write($db, fn() => RetailSources::register($db, $mapping)), 15, 'регистрация 15 карточек трёх магазинов');
expectSame(Database::write($db, fn() => ImportPrices::read($db, $root . '/data/retail-2026-11-26.csv')), [2, 0], 'сохранённый срез магазинов');
expectSame(Database::write($db, fn() => ImportPrices::read($db, $root . '/data/retail-2026-12-01.csv')), [15, 0], 'срез пяти моделей в трёх магазинах за 2026-12-01');
foreach ([
    ['ATLAS-1T', '2026-11-20', [3, 749000, 780000, 31000]],
    ['ATLAS-1T', '2026-11-24', [2, 710000, 730000, 20000]],
    ['ATLAS-1T', '2026-11-25', [2, 699000, 719000, 20000]],
    ['ATLAS-2T', '2026-11-25', [2, 1159050, 1159050, 0]],
    ['LINE-K68', '2026-11-25', [0, null, null, null]],
    ['ATLAS-1T', '2026-11-19', [0, null, null, null]],
    ['CAP-C60', '2026-11-20', [1, 895000, 895000, 0]],
    ['CAP-C60', '2026-11-25', [2, 869000, 879000, 10000]],
    ['RAZER-SEIREN-V3-MINI-BK', '2026-11-26', [2, 567600, 599000, 31400]],
    ['RAZER-SEIREN-V3-MINI-BK', '2026-12-01', [3, 520000, 599000, 79000]],
    ['RAZER-SEIREN-V2-X', '2026-12-01', [2, 499000, 866700, 367700]],
    ['RAZER-KIYO-PRO', '2026-12-01', [1, 1681900, 1681900, 0]],
] as [$code, $day, $expected]) {
    $offers = $catalog->offers($code, $day);
    $stats = PriceCatalog::statistics($offers);
    expectSame([$stats['count'], $stats['min'], $stats['max'], $stats['spread']], $expected, "$code на $day");
}

$snapshot = $catalog->snapshot($catalog->product('ATLAS-1T'), '2026-11-25');
expectSame(
    [$snapshot['available_offers'], $snapshot['min_kop'], $snapshot['spread_kop'], count($snapshot['offers']), $snapshot['offers'][2]['in_stock']],
    [2, 699000, 20000, 3, false],
    'ответ API совпадает с карточкой'
);

$conflictDb = emptyCatalog($root);
$conflictDb->exec("INSERT INTO observations (offer_id, day, price_kop, in_stock)
                    SELECT id, '2026-11-20', 900000, 1 FROM offers WHERE shop_code = 'MAYAK' AND sku = 'SSD-11'");
try {
    Database::write($conflictDb, fn() => ImportPrices::read($conflictDb, $demo));
    throw new RuntimeException('Ожидался конфликт со второй строкой данных.');
} catch (InvalidArgumentException $error) {
    expectSame(str_starts_with($error->getMessage(), 'Запись 3.'), true, 'конфликт в указанной записи');
}
expectSame((int) $conflictDb->query('SELECT count(*) FROM observations')->fetchColumn(), 1, 'откат новых записей при конфликте');

require __DIR__ . '/sources.php';
require __DIR__ . '/history.php';
require __DIR__ . '/calendar.php';
require __DIR__ . '/access.php';
