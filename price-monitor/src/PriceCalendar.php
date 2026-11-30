<?php
declare(strict_types=1);

final class PriceCalendar
{
    public function __construct(private readonly PDO $db) {}

    public function forProduct(string $code, string $day): ?array
    {
        $sourceQuery = $this->db->prepare('SELECT publisher, url, mpn, collected_on FROM archive_sources WHERE product_code = ?');
        $sourceQuery->execute([$code]);
        $source = $sourceQuery->fetch();
        if (!$source) {
            return null;
        }

        // В календарь попадают только опубликованные или проверенные в этот день цены.
        // У архива нет сведений о продавце и наличии.
        $query = $this->db->prepare(<<<'SQL'
            WITH by_source AS (
                SELECT day, price_kop AS archive_price, NULL AS store_price, 0 AS store_count
                  FROM archive_prices WHERE product_code = :code
                UNION ALL
                SELECT h.day, NULL, MIN(CASE WHEN h.in_stock = 1 THEN h.price_kop END), COUNT(*)
                  FROM observations h JOIN offers o ON o.id = h.offer_id
                 WHERE o.product_code = :code GROUP BY h.day
            )
            SELECT day, MAX(archive_price) AS archive_price, MAX(store_price) AS store_price,
                   SUM(store_count) AS store_count
              FROM by_source GROUP BY day ORDER BY day
            SQL);
        $query->execute(['code' => $code]);
        $rows = $query->fetchAll();
        if (!$rows) {
            return null;
        }

        $month = substr($day, 0, 7);
        $entries = [];
        $previousMonth = $nextMonth = $lastObservation = $firstStoreDay = null;
        foreach ($rows as $row) {
            $date = $row['day'];
            $rowMonth = substr($date, 0, 7);
            if ($date <= $day) {
                $lastObservation = $row;
            }
            if ($row['store_count'] > 0) {
                $firstStoreDay ??= $date;
            }
            if ($rowMonth === $month) {
                $entries[$date] = $row;
            } elseif ($rowMonth < $month) {
                $previousMonth = $rowMonth;
            } else {
                $nextMonth ??= $rowMonth;
            }
        }

        $start = new DateTimeImmutable($month . '-01');
        $slots = array_fill(0, (int) $start->format('N') - 1, null);
        for ($d = 1; $d <= (int) $start->format('t'); $d++) {
            $slots[] = sprintf('%s-%02d', $month, $d);
        }
        $slots = array_pad($slots, intdiv(count($slots) + 6, 7) * 7, null);
        $first = $rows[0]['day'];
        $last = $rows[array_key_last($rows)]['day'];
        $dayNumber = (int) substr($day, 8);
        return [
            'source' => $source, 'entries' => $entries, 'weeks' => array_chunk($slots, 7),
            'first' => $first, 'last' => $last, 'first_store' => $firstStoreDay,
            'observation' => $lastObservation, 'count' => count($rows),
            'previous' => $month > substr($last, 0, 7) ? $last : self::nearbyDate($previousMonth, $dayNumber, $first, $last),
            'next' => $month < substr($first, 0, 7) ? $first : self::nearbyDate($nextMonth, $dayNumber, $first, $last),
        ];
    }

    private static function nearbyDate(?string $month, int $day, string $first, string $last): ?string
    {
        if ($month === null) {
            return null;
        }
        $length = (int) (new DateTimeImmutable($month . '-01'))->format('t');
        $date = sprintf('%s-%02d', $month, min($day, $length));
        return max($first, min($date, $last));
    }
}
