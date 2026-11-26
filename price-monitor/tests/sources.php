<?php
declare(strict_types=1);

// Небольшая карточка с теми же полями микроразметки, что и у источников.
$html = '<article itemscope itemtype="https://schema.org/Product">
  <meta itemprop="sku" content="22196"><span itemprop="mpn">RZ19-05050100-R3M1</span>
  <div itemscope itemtype="https://schema.org/Offer">
  <meta itemprop="price" content="5990"><meta itemprop="priceCurrency" content="RUB">
  <link itemprop="availability" href="https://schema.org/InStock"></div></article>';
$mpn = 'RZ19-05050100-R3M1';
expectSame(RetailSources::observation($html, '22196', $mpn), ['5990', 1], 'разбор цены и наличия');
expectSame(RetailSources::observation(str_replace('InStock', 'OutOfStock', $html), '22196', $mpn), ['5990', 0], 'явное отсутствие на сайте');
foreach (['22196' => '777', $mpn => 'другая модель', 'RUB' => 'USD', 'InStock' => 'Unknown'] as $from => $to) {
    $changed = str_replace((string) $from, $to, $html);
    try {
        RetailSources::observation($changed, '22196', $mpn);
        throw new RuntimeException('Ожидался отказ при подмене ' . $from);
    } catch (UnexpectedValueException) {
        expectSame(true, true, 'отклонение неподходящего значения ' . $from);
    }
}
$rejected = tmpfile();
if ($rejected === false) {
    throw new RuntimeException('Не удалось создать временный файл соответствий.');
}
try {
    $items = json_decode(file_get_contents($mapping), true, flags: JSON_THROW_ON_ERROR);
    $items[0]['url'] = 'https://example.org/changed';
    $items[1]['mpn'] = 'WRONG-MODEL';
    fwrite($rejected, json_encode($items, JSON_THROW_ON_ERROR));
    fflush($rejected);
    $priorUrls = $db->query('SELECT url FROM offer_sources ORDER BY offer_id')->fetchAll(PDO::FETCH_COLUMN);
    try {
        Database::write($db, fn() => RetailSources::register($db, stream_get_meta_data($rejected)['uri']));
        throw new RuntimeException('Ожидался отказ при конфликте артикулов производителя.');
    } catch (InvalidArgumentException) {
        expectSame($db->query('SELECT url FROM offer_sources ORDER BY offer_id')->fetchAll(PDO::FETCH_COLUMN),
            $priorUrls, 'откат исправления первого адреса при конфликте во второй строке');
    }
} finally {
    fclose($rejected);
}
