<?php
declare(strict_types=1);

final class Database
{
    public static function open(): PDO
    {
        $path = getenv('PRICE_DB') ?: dirname(__DIR__) . '/var/prices.sqlite';
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Не удалось создать каталог базы данных.');
        }
        $db = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('PRAGMA busy_timeout = 5000');
        return $db;
    }

    public static function write(PDO $db, callable $operation): mixed
    {
        $db->exec('BEGIN IMMEDIATE');
        try {
            $result = $operation();
            $db->exec('COMMIT');
            return $result;
        } catch (Throwable $error) {
            $db->exec('ROLLBACK');
            throw $error;
        }
    }
}
