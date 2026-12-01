<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Database.php';
require_once dirname(__DIR__) . '/src/ImportPrices.php';
require_once dirname(__DIR__) . '/src/RetailSources.php';
require_once dirname(__DIR__) . '/src/Access.php';

try {
    $root = dirname(__DIR__);
    $db = Database::open();
    switch ($argv[1] ?? '') {
        case 'init':
            $message = Database::write($db, function () use ($root, $db): string {
                $version = (int) $db->query('PRAGMA user_version')->fetchColumn();
                if ($version === 6) {
                    return 'База уже готова.';
                }
                if (!in_array($version, [0, 1, 2, 3, 4, 5], true)) {
                    throw new RuntimeException('Неизвестная версия базы данных.');
                }
                if ($version === 0) {
                    $db->exec(file_get_contents($root . '/db/schema.sql'));
                    $db->exec(file_get_contents($root . '/db/catalog.sql'));
                }
                $demo = 0;
                if ($version < 2) {
                    $db->exec(file_get_contents($root . '/db/capture.sql'));
                    [$demo] = ImportPrices::read($db, $root . '/data/demo.csv');
                }
                $retail = 0;
                if ($version < 3) {
                    $db->exec(file_get_contents($root . '/db/sources.sql'));
                    RetailSources::register($db, $root . '/data/retail-sources.json');
                    [$retail] = ImportPrices::read($db, $root . '/data/retail-2026-11-26.csv');
                }
                if ($version < 4) {
                    $db->exec(file_get_contents($root . '/db/price_archive.sql'));
                    $db->exec(file_get_contents($root . '/data/razer-history-2026-11-30.sql'));
                    $retail += (int) $db->query('SELECT changes()')->fetchColumn();
                }
                if ($version < 5) {
                    // Версия 5: магазин KNS и ещё четыре модели Razer для студии.
                    RetailSources::register($db, $root . '/data/retail-sources.json');
                    [$december] = ImportPrices::read($db, $root . '/data/retail-2026-12-01.csv');
                    $retail += $december;
                }
                // Версия 6: учётные записи с ролями и журнал действий.
                $db->exec(file_get_contents($root . '/db/users.sql'));
                Access::createUser($db, 'operator', 'Оператор данных', 'operator', 'operator2026');
                Access::createUser($db, 'admin', 'Администратор', 'admin', 'admin2026');
                $archived = (int) $db->query('SELECT COUNT(*) FROM archive_prices')->fetchColumn();
                $db->exec('PRAGMA user_version = 6');
                return "База готова. Добавлено учебных наблюдений: $demo, наблюдений магазинов: $retail. Дат в архиве: $archived.";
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
        case 'refresh':
            [$added, $repeated] = RetailSources::refresh($db);
            echo "Добавлено: $added. Совпавших повторов: $repeated.", PHP_EOL;
            break;
        case 'register':
            $count = Database::write($db, fn() => RetailSources::register($db, $argv[2] ?? ''));
            echo "Зарегистрировано карточек: $count.", PHP_EOL;
            break;
        case 'user':
            // Создание учётной записи с сервера: user логин роль пароль [имя]
            [, , $login, $role, $password] = array_pad($argv, 5, '');
            Database::write($db, fn() => Access::createUser($db, $login, $argv[5] ?? $login, $role, $password));
            echo "Учётная запись $login создана.", PHP_EOL;
            break;
        default:
            throw new InvalidArgumentException('Команды: init, import файл.csv, register соответствия.json, refresh или user логин роль пароль');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
