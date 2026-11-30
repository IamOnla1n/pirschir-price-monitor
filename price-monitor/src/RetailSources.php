<?php
declare(strict_types=1);

final class RetailSources
{
    /** Оператор заранее проверяет модификацию товара и её артикул производителя. */
    public static function register(PDO $db, string $file): int
    {
        if (!is_file($file) || !is_readable($file)) {
            throw new InvalidArgumentException('Файл соответствий недоступен.');
        }
        $items = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($items) || !array_is_list($items) || !$items) {
            throw new InvalidArgumentException('Требуется непустой список карточек магазинов.');
        }
        $product = $db->prepare('INSERT INTO products (code,name,category) VALUES (?,?,?) ON CONFLICT(code) DO NOTHING');
        $shop = $db->prepare('INSERT INTO shops (code,name) VALUES (?,?) ON CONFLICT(code) DO NOTHING');
        $offer = $db->prepare('INSERT INTO offers (product_code,shop_code,sku) VALUES (?,?,?) ON CONFLICT(shop_code,sku) DO NOTHING');
        $lookup = $db->prepare('SELECT id FROM offers WHERE product_code=? AND shop_code=? AND sku=?');
        $previous = $db->prepare('SELECT mpn FROM offer_sources WHERE offer_id=?');
        $otherMpn = $db->prepare('SELECT 1 FROM offer_sources s JOIN offers o ON o.id=s.offer_id WHERE o.product_code=? AND s.mpn<>?');
        $source = $db->prepare('INSERT INTO offer_sources (offer_id,url,mpn) VALUES (?,?,?) ON CONFLICT(offer_id) DO UPDATE SET url=excluded.url');
        foreach ($items as $index => $item) {
            foreach (['shop','shop_name','sku','product','name','category','mpn','url'] as $key) {
                if (!is_string($item[$key] ?? null) || trim($item[$key]) === '') {
                    throw new InvalidArgumentException('Не задано поле ' . $key . ' в записи ' . ($index + 1));
                }
            }
            if (parse_url($item['url'], PHP_URL_SCHEME) !== 'https' || !filter_var($item['url'], FILTER_VALIDATE_URL)) {
                throw new InvalidArgumentException('Для карточки требуется полный адрес HTTPS.');
            }
            $product->execute([$item['product'], $item['name'], $item['category']]);
            $shop->execute([$item['shop'], $item['shop_name']]);
            $offer->execute([$item['product'], $item['shop'], $item['sku']]);
            $lookup->execute([$item['product'], $item['shop'], $item['sku']]);
            $id = $lookup->fetchColumn();
            $previous->execute([$id]);
            $oldMpn = $previous->fetchColumn();
            $otherMpn->execute([$item['product'], $item['mpn']]);
            if ($id === false || ($oldMpn !== false && $oldMpn !== $item['mpn']) || $otherMpn->fetchColumn() !== false) {
                throw new InvalidArgumentException('Несовместимое соответствие позиции ' . $item['shop'] . '/' . $item['sku']);
            }
            $source->execute([$id, $item['url'], $item['mpn']]);
        }
        return count($items);
    }

    public static function observation(string $html, string $expectedSku, string $mpn): array
    {
        $doc = new DOMDocument();
        if ($html === '' || !@$doc->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            throw new UnexpectedValueException('Пустая или нечитаемая страница товара.');
        }
        $xpath = new DOMXPath($doc);
        $products = $xpath->query('//*[@itemtype and contains(@itemtype,"schema.org/Product")]');
        foreach ($products as $product) {
            if (self::property($xpath, $product, 'sku') !== $expectedSku) {
                continue;
            }
            if (!self::matchesManufacturerCode($xpath, $product, $mpn, $products->length === 1)) {
                throw new UnexpectedValueException('Не подтверждён артикул производителя.');
            }
            // Точное совпадение типа: OfferShippingDetails и OfferItemCondition — не предложения.
            $offers = $xpath->query('.//*[substring(@itemtype, string-length(@itemtype) - 15) = "schema.org/Offer"]', $product);
            if ($offers->length !== 1) {
                throw new UnexpectedValueException('В карточке не найдено однозначное предложение.');
            }
            $node = $offers->item(0);
            if (self::property($xpath, $node, 'priceCurrency') !== 'RUB') {
                throw new UnexpectedValueException('Цена должна быть указана в рублях.');
            }
            $status = basename(rtrim(self::property($xpath, $node, 'availability'), '/'));
            $stock = match ($status) {
                'InStock' => 1,
                'OutOfStock', 'SoldOut', 'Discontinued', 'PreOrder', 'BackOrder' => 0,
                default => throw new UnexpectedValueException('Неизвестное значение наличия.'),
            };
            return [self::property($xpath, $node, 'price'), $stock];
        }
        throw new UnexpectedValueException('Не найден товар с указанным артикулом магазина.');
    }

    private static function matchesManufacturerCode(DOMXPath $xpath, DOMNode $product, string $expected, bool $singleProduct): bool
    {
        $mpnFields = $xpath->query('.//*[@itemprop="mpn"]', $product);
        if ($mpnFields->length > 0) {
            return strcasecmp(self::property($xpath, $product, 'mpn'), $expected) === 0;
        }
        foreach ($xpath->query('.//*[@itemprop="additionalProperty"]', $product) as $property) {
            $name = self::property($xpath, $property, 'name');
            if (preg_match('/^(артикул производителя|код производителя|manufacturer part number|mpn)$/iu', $name)) {
                return strcasecmp(self::property($xpath, $property, 'value'), $expected) === 0;
            }
        }
        // Некоторые магазины указывают код только в основном заголовке карточки.
        $headings = $xpath->query('//h1');
        if (!$singleProduct || $headings->length !== 1) {
            return false;
        }
        $pattern = '/(?<![a-z0-9_-])' . preg_quote($expected, '/') . '(?![a-z0-9_-])/i';
        return preg_match($pattern, $headings->item(0)->textContent) === 1;
    }

    private static function property(DOMXPath $xpath, DOMNode $scope, string $property): string
    {
        $found = $xpath->query('.//*[@itemprop="' . $property . '"]', $scope);
        if ($found->length !== 1) {
            return '';
        }
        $element = $found->item(0);
        return trim($element->getAttribute('content') ?: ($element->getAttribute('href') ?: $element->textContent));
    }

    public static function refresh(PDO $db): array
    {
        $rows = $db->query('SELECT o.shop_code,o.sku,s.url,s.mpn FROM offer_sources s JOIN offers o ON o.id=s.offer_id ORDER BY o.id')->fetchAll();
        $day = (new DateTimeImmutable('now', new DateTimeZone('Europe/Moscow')))->format('Y-m-d');
        $batch = tmpfile();
        if ($batch === false) {
            throw new RuntimeException('Невозможно подготовить временный файл.');
        }
        try {
            fputcsv($batch, ['shop','sku','day','price_rub','in_stock'], escape: '');
            foreach ($rows as $row) {
                $request = curl_init($row['url']);
                curl_setopt_array($request, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_MAXREDIRS => 3, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
                    CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => 20, CURLOPT_FAILONERROR => true,
                    CURLOPT_USERAGENT => 'PriceMonitorCourse/1.0', CURLOPT_ENCODING => '']);
                if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
                    curl_setopt($request, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
                }
                $html = curl_exec($request);
                if ($html === false) {
                    throw new RuntimeException($row['shop_code'] . ' — ' . curl_error($request));
                }
                try {
                    [$price, $stock] = self::observation($html, $row['sku'], $row['mpn']);
                } catch (UnexpectedValueException $error) {
                    throw new UnexpectedValueException($row['shop_code'] . ' — ' . $error->getMessage(), 0, $error);
                }
                fputcsv($batch, [$row['shop_code'], $row['sku'], $day, $price, $stock], escape: '');
                echo $row['shop_code'], ' ', $day, ' ', $price, ' RUB, in_stock=', $stock, PHP_EOL;
            }
            fflush($batch);
            $file = stream_get_meta_data($batch)['uri'];
            return Database::write($db, fn() => ImportPrices::read($db, $file));
        } finally {
            fclose($batch);
        }
    }
}
