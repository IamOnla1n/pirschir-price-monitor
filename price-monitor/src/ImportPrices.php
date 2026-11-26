<?php
declare(strict_types=1);

final class ImportPrices
{
    public static function validDay(string $day): bool
    {
        if (!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $day, $parts)) {
            return false;
        }
        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    /** Вызывается внутри общей транзакции файла или первичной инициализации базы. */
    public static function read(PDO $db, string $file): array
    {
        if (!is_file($file) || !is_readable($file)) {
            throw new InvalidArgumentException('Не удалось прочитать файл ' . $file);
        }
        $stream = fopen($file, 'rb');
        if ($stream === false) {
            throw new RuntimeException('Не удалось открыть файл.');
        }
        $findOffer = $db->prepare('SELECT id FROM offers WHERE shop_code = ? AND sku = ?');
        $findDay = $db->prepare('SELECT price_kop, in_stock FROM observations WHERE offer_id = ? AND day = ?');
        $insert = $db->prepare('INSERT INTO observations (offer_id, day, price_kop, in_stock) VALUES (?, ?, ?, ?)');
        $added = 0;
        $repeated = 0;
        $record = 1;
        try {
            $header = fgetcsv($stream, escape: '');
            if (is_array($header)) {
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
            }
            if ($header !== ['shop', 'sku', 'day', 'price_rub', 'in_stock']) {
                throw new InvalidArgumentException('Ожидаются столбцы shop,sku,day,price_rub,in_stock.');
            }
            while (($row = fgetcsv($stream, escape: '')) !== false) {
                ++$record;
                if ($row === [null]) {
                    continue;
                }
                if (count($row) !== 5) {
                    throw new InvalidArgumentException("Запись $record. Требуется пять значений.");
                }
                [$shop, $sku, $day, $price, $stock] = array_map('trim', $row);
                if (!self::validDay($day) || !in_array($stock, ['0', '1'], true)) {
                    throw new InvalidArgumentException("Запись $record. Проверьте дату и признак наличия.");
                }
                if (!preg_match('/^([0-9]{1,7})(?:\.([0-9]{1,2}))?$/D', $price, $parts)) {
                    throw new InvalidArgumentException("Запись $record. Цена должна быть в рублях, с точностью до копейки.");
                }
                $kopecks = (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
                if ($kopecks < 1) {
                    throw new InvalidArgumentException("Запись $record. Цена должна быть положительной.");
                }
                $findOffer->execute([$shop, $sku]);
                $offerId = $findOffer->fetchColumn();
                if ($offerId === false) {
                    throw new InvalidArgumentException("Запись $record. Магазин и артикул отсутствуют в справочнике.");
                }
                $findDay->execute([$offerId, $day]);
                $previous = $findDay->fetch();
                if ($previous !== false) {
                    if ((int) $previous['price_kop'] !== $kopecks || (int) $previous['in_stock'] !== (int) $stock) {
                        throw new InvalidArgumentException("Запись $record. Для этого предложения на $day уже переданы другие данные.");
                    }
                    ++$repeated;
                    continue;
                }
                $insert->execute([$offerId, $day, $kopecks, (int) $stock]);
                ++$added;
            }
            if (!feof($stream)) {
                throw new RuntimeException('Чтение файла прервано.');
            }
        } finally {
            fclose($stream);
        }
        return [$added, $repeated];
    }
}
