<?php
declare(strict_types=1);

final class PriceCatalog
{
    public function __construct(private readonly PDO $db) {}

    // Отбираем последнее наблюдение каждого предложения. Наличие проверяется позже.
    private const SNAPSHOT = <<<'SQL'
        WITH ranked AS (
            SELECT offer_id, day, price_kop, in_stock,
                   ROW_NUMBER() OVER (PARTITION BY offer_id ORDER BY day DESC) AS position
              FROM observations WHERE day <= :day
        ), latest AS (SELECT * FROM ranked WHERE position = 1)
        SQL;

    public function lastDay(): string
    {
        return $this->db->query('SELECT MAX(day) FROM observations')->fetchColumn()
            ?: (new DateTimeImmutable('now', new DateTimeZone('Europe/Moscow')))->format('Y-m-d');
    }

    public function products(string $day, string $search): array
    {
        $query = $this->db->prepare(self::SNAPSHOT . <<<'SQL'

            SELECT p.*, a.day AS archive_day, a.price_kop AS archive_price,
                   COUNT(s.offer_id) AS source_count, COUNT(l.offer_id) AS known_count,
                   SUM(CASE WHEN l.in_stock = 1 THEN 1 ELSE 0 END) AS available_count,
                   MIN(CASE WHEN l.in_stock = 1 THEN l.price_kop END) AS minimum,
                   MAX(CASE WHEN l.in_stock = 1 THEN l.price_kop END) AS maximum,
                   GROUP_CONCAT(CASE WHEN l.in_stock = 1 THEN l.price_kop END) AS available_prices
              FROM products p LEFT JOIN offers o ON o.product_code = p.code
              LEFT JOIN offer_sources s ON s.offer_id = o.id
              LEFT JOIN latest l ON l.offer_id = o.id
              LEFT JOIN archive_prices a ON a.product_code = p.code AND a.day = (
                  SELECT MAX(day) FROM archive_prices WHERE product_code = p.code AND day <= :day
              )
             GROUP BY p.code, p.name, p.category ORDER BY p.code
            SQL);
        $query->execute(['day' => $day]);
        $rows = $query->fetchAll();
        if ($search === '') {
            return $rows;
        }
        $pattern = '/' . preg_quote($search, '/') . '/iu';
        return array_values(array_filter($rows, static fn(array $row): bool =>
            preg_match($pattern, $row['name'] . ' ' . $row['category'] . ' ' . $row['code']) === 1
        ));
    }

    public function product(string $code): ?array
    {
        $query = $this->db->prepare('SELECT * FROM products WHERE code = ?');
        $query->execute([$code]);
        return $query->fetch() ?: null;
    }

    public function offers(string $code, string $day): array
    {
        $query = $this->db->prepare(self::SNAPSHOT . <<<'SQL'

            SELECT s.name AS shop, o.sku, l.day, l.price_kop, l.in_stock, source.url AS source_url
              FROM latest l JOIN offers o ON o.id = l.offer_id JOIN shops s ON s.code = o.shop_code
              LEFT JOIN offer_sources source ON source.offer_id = o.id
             WHERE o.product_code = :code ORDER BY l.in_stock DESC, l.price_kop, s.name
            SQL);
        $query->execute(['code' => $code, 'day' => $day]);
        return $query->fetchAll();
    }

    public function history(string $code, string $day): array
    {
        $query = $this->db->prepare(<<<'SQL'
            SELECT h.day, s.name AS shop, h.price_kop, h.in_stock
              FROM observations h JOIN offers o ON h.offer_id = o.id JOIN shops s ON s.code = o.shop_code
             WHERE o.product_code = ? AND h.day <= ? ORDER BY h.day DESC, s.name
            SQL);
        $query->execute([$code, $day]);
        return $query->fetchAll();
    }

    /** Ответ программного интерфейса: тот же срез, что и в карточке, без HTML. */
    public function snapshot(array $product, string $day): array
    {
        $offers = $this->offers($product['code'], $day);
        $stats = self::statistics($offers);
        return [
            'product' => ['code' => $product['code'], 'name' => $product['name'], 'category' => $product['category']],
            'date' => $day,
            'currency' => 'RUB',
            'available_offers' => $stats['count'],
            'min_kop' => $stats['min'],
            'max_kop' => $stats['max'],
            'spread_kop' => $stats['spread'],
            'offers' => array_map(static fn(array $offer): array => [
                'shop' => $offer['shop'],
                'sku' => $offer['sku'],
                'observed_on' => $offer['day'],
                'price_kop' => (int) $offer['price_kop'],
                'in_stock' => (int) $offer['in_stock'] === 1,
                'source_url' => $offer['source_url'],
            ], $offers),
        ];
    }

    public static function statistics(array $offers): array
    {
        $prices = [];
        foreach ($offers as $offer) {
            if ((int) $offer['in_stock'] === 1) {
                $prices[] = (int) $offer['price_kop'];
            }
        }
        if (!$prices) {
            return ['count' => 0, 'min' => null, 'max' => null, 'spread' => null];
        }
        $min = min($prices);
        $max = max($prices);
        return ['count' => count($prices), 'min' => $min, 'max' => $max, 'spread' => $max - $min];
    }
}
