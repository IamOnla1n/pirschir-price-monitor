<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Database.php';
require_once dirname(__DIR__) . '/src/ImportPrices.php';
require_once dirname(__DIR__) . '/src/PriceCatalog.php';
require_once dirname(__DIR__) . '/src/PriceCalendar.php';
require_once dirname(__DIR__) . '/views/helpers.php';

function parameter(string $name): string
{
    $value = $_GET[$name] ?? '';
    if (!is_string($value) || strlen($value) > 512 || !preg_match('//u', $value)) {
        throw new InvalidArgumentException('Проверьте значения в адресной строке.');
    }
    return trim($value);
}

$page = 'catalog';
$day = '';
try {
    $page = parameter('page') ?: 'catalog';
    $db = Database::open();
    $db->beginTransaction();
    $catalog = new PriceCatalog($db);
    $day = parameter('date') ?: $catalog->lastDay();
    if (!ImportPrices::validDay($day)) {
        throw new InvalidArgumentException('Укажите существующую дату в формате ГГГГ-ММ-ДД.');
    }
    switch ($page) {
        case 'catalog':
            $search = parameter('q');
            $products = $catalog->products($day, $search);
            $title = 'Каталог товаров';
            break;
        case 'product':
            $product = $catalog->product(parameter('code'));
            if ($product === null) {
                throw new OutOfBoundsException('Товар с таким кодом отсутствует в каталоге.');
            }
            $offers = $catalog->offers($product['code'], $day);
            $stats = PriceCatalog::statistics($offers);
            $history = $catalog->history($product['code'], $day);
            $calendar = (new PriceCalendar($db))->forProduct($product['code'], $day);
            $title = $product['name'];
            break;
        case 'api':
            $product = $catalog->product(parameter('code'));
            if ($product === null) {
                throw new OutOfBoundsException('Товар с таким кодом отсутствует в каталоге.');
            }
            $payload = $catalog->snapshot($product, $day);
            break;
        case 'about':
            $title = 'О данных';
            break;
        default:
            throw new OutOfBoundsException('Страница не найдена.');
    }
    $db->commit();
} catch (Throwable $error) {
    $requestedApi = $page === 'api';
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    $status = match (true) {
        $error instanceof InvalidArgumentException => 400,
        $error instanceof OutOfBoundsException => 404,
        default => 500,
    };
    http_response_code($status);
    $page = 'error';
    $title = $status === 404 ? 'Не найдено' : 'Ошибка запроса';
    $message = $status === 500 ? 'Не удалось прочитать базу. Проверьте инициализацию по README.' : $error->getMessage();
    if ($status === 500) {
        error_log($error->getMessage());
    }
    if ($requestedApi) {
        $page = 'api';
        $payload = ['error' => $message, 'status' => $status];
    }
}
if ($page === 'api') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    return;
}
require dirname(__DIR__) . '/views/layout.php';
