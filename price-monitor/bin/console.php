<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Database.php';
require_once dirname(__DIR__) . '/src/ImportPrices.php';

try {
    $root = dirname(__DIR__);
    $db = Database::open();
    switch ($argv[1] ?? '') {
        case 'init':
            $message = Database::write($db, function () use ($root, $db): string {
                $version = (int) $db->query('PRAGMA user_version')->fetchColumn();
                if ($version === 2) {
                    return 'База уже готова.';
                }
                if (!in_array($version, [0, 1], true)) {
                    throw new RuntimeException('Неизвестная версия базы данных.');
                }
                if ($version === 0) {
                    $db->exec(file_get_contents($root . '/db/schema.sql'));
                    $db->exec(file_get_contents($root . '/db/catalog.sql'));
                }
                $db->exec(file_get_contents($root . '/db/capture.sql'));
                [$count] = ImportPrices::read($db, $root . '/data/demo.csv');
                $db->exec('PRAGMA user_version = 2');
                return "База готова. Загружено наблюдений: $count.";
            });
            echo $message, PHP_EOL;
            break;
        case 'import':
            if (empty($argv[2])) {
                throw new InvalidArgumentException('Укажите путь к CSV-файлу.');
            }
            [$added, $repeated] = Database::write($db, fn() => ImportPrices::read($db, $argv[2]));
            echo "Добавлено: $added. Совпавших повторов: $repeated.", PHP_EOL;
            break;
        default:
            throw new InvalidArgumentException('Команды: init или import путь_к_файлу.csv');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
