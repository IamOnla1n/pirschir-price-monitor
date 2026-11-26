<?php
declare(strict_types=1);

// Эталон строится последовательным просмотром дней без SQL и без вычислений модели.
$historyDb = emptyCatalog($root);
$offerIds = $historyDb->query("SELECT id FROM offers WHERE product_code='ATLAS-1T' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
$model = new PriceCatalog($historyDb);
$initial = new DateTimeImmutable('2026-01-01');
$insert = $historyDb->prepare('INSERT INTO observations (offer_id, day, price_kop, in_stock) VALUES (?,?,?,?)');
$last = [];
$written = 0;
$snapshots = [];
for ($offset = 0; $offset < 180; $offset++) {
    $day = $initial->modify("+$offset days")->format('Y-m-d');
    foreach ($offerIds as $position => $id) {
        if (($offset + $position) % 5 === 0) {
            continue;
        }
        $price = 500000 + ($offset * 137 + $position * 1103) % 100000;
        $stock = (int) (($offset + 2 * $position) % 7 > 1);
        $insert->execute([$id, $day, $price, $stock]);
        $last[$id] = $stock ? $price : null;
        $written++;
    }
    $available = array_filter($last, fn($value) => $value !== null);
    $low = $available ? min($available) : null;
    $high = $available ? max($available) : null;
    $snapshots[$day] = ['count' => count($available), 'min' => $low, 'max' => $high,
        'spread' => $available ? $high - $low : null];
}
foreach ($snapshots as $day => $expected) {
    if (PriceCatalog::statistics($model->offers('ATLAS-1T', $day)) !== $expected) {
        throw new RuntimeException('Расхождение с независимым расчётом за ' . $day);
    }
}
expectSame($written, 432, '180 дневных срезов по трём магазинам совпали с независимым расчётом, 432 наблюдения');
