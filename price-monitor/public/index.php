<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Database.php';
require_once dirname(__DIR__) . '/src/ImportPrices.php';
require_once dirname(__DIR__) . '/src/PriceCatalog.php';
require_once dirname(__DIR__) . '/src/PriceCalendar.php';
require_once dirname(__DIR__) . '/src/RetailSources.php';
require_once dirname(__DIR__) . '/src/Access.php';
require_once dirname(__DIR__) . '/views/helpers.php';

/** Действие недоступно роли текущего пользователя. */
final class AccessDenied extends RuntimeException {}

function parameter(string $name, ?array $source = null): string
{
    $value = ($source ?? $_GET)[$name] ?? '';
    if (!is_string($value) || strlen($value) > 512 || !preg_match('//u', $value)) {
        throw new InvalidArgumentException('Проверьте значения в адресной строке.');
    }
    return trim($value);
}

function redirect(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function currentRole(): string
{
    return currentUser()['role'] ?? 'guest';
}

/** Каждая форма, меняющая данные, несёт одноразовый для сессии токен. */
function checkCsrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        throw new InvalidArgumentException('Форма устарела. Обновите страницу и повторите действие.');
    }
}

function requireRight(string $right): void
{
    if (currentUser() === null) {
        redirect('./?page=login');
    }
    if (!Access::can(currentRole(), $right)) {
        throw new AccessDenied('Для этого действия у роли «' . Access::ROLES[currentRole()] . '» нет прав.');
    }
}

/** Файл из формы загрузки. */
function uploadedFile(string $field): string
{
    $file = $_FILES[$field] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new InvalidArgumentException('Выберите файл для загрузки.');
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new InvalidArgumentException('Файл больше 2 МБ.');
    }
    return $file['tmp_name'];
}

/** Изменения, доступные после входа. Возвращает сообщение для пользователя. */
function runAction(PDO $db, string $action): string
{
    $login = currentUser()['login'];
    switch ($action) {
        case 'import':
            requireRight('import');
            $name = basename((string) ($_FILES['csv']['name'] ?? 'файл.csv'));
            [$added, $repeated] = Database::write($db, function () use ($db, $login, $name): array {
                $result = ImportPrices::read($db, uploadedFile('csv'));
                Access::log($db, $login, 'Загрузка прайс-листа', "$name: добавлено {$result[0]}, повторов {$result[1]}");
                return $result;
            });
            return "Файл принят. Добавлено наблюдений: $added, совпавших повторов: $repeated.";
        case 'refresh':
            requireRight('refresh');
            ob_start();
            try {
                [$added, $repeated] = RetailSources::refresh($db);
            } finally {
                ob_end_clean();
            }
            Database::write($db, fn() => Access::log($db, $login, 'Сбор цен с сайтов', "добавлено $added, повторов $repeated"));
            return "Цены с сайтов магазинов получены. Добавлено: $added, совпавших повторов: $repeated.";
        case 'register':
            requireRight('register');
            $count = Database::write($db, function () use ($db, $login): int {
                $count = RetailSources::register($db, uploadedFile('json'));
                Access::log($db, $login, 'Регистрация карточек магазинов', "карточек в файле: $count");
                return $count;
            });
            return "Список карточек принят: $count.";
        case 'user':
            requireRight('users');
            $newLogin = parameter('login', $_POST);
            Database::write($db, function () use ($db, $login, $newLogin): void {
                Access::createUser($db, $newLogin, parameter('name', $_POST), parameter('role', $_POST), (string) ($_POST['password'] ?? ''));
                Access::log($db, $login, 'Новая учётная запись', $newLogin . ', роль ' . parameter('role', $_POST));
            });
            return "Учётная запись $newLogin создана.";
        default:
            throw new OutOfBoundsException('Неизвестное действие.');
    }
}

$page = 'catalog';
$day = '';
try {
    $page = parameter('page') ?: 'catalog';
    if ($page !== 'api') {
        session_name('pricemon');
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
        session_start();
        $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    }
    $db = Database::open();

    // Запросы POST меняют данные или сессию и после выполнения перенаправляют на GET-страницу.
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        checkCsrf();
        if ($page === 'login') {
            $user = Access::authenticate($db, parameter('login', $_POST), (string) ($_POST['password'] ?? ''));
            if ($user === null) {
                $_SESSION['flash'] = ['error', 'Неверный логин или пароль.'];
                redirect('./?page=login');
            }
            session_regenerate_id(true);
            $_SESSION['user'] = $user;
            Database::write($db, fn() => Access::log($db, $user['login'], 'Вход', Access::ROLES[$user['role']]));
            redirect('./?page=admin');
        }
        if ($page === 'logout') {
            if (currentUser()) {
                Database::write($db, fn() => Access::log($db, currentUser()['login'], 'Выход', ''));
            }
            $_SESSION = [];
            session_regenerate_id(true);
            redirect('./');
        }
        if ($page === 'admin') {
            try {
                $_SESSION['flash'] = ['ok', runAction($db, parameter('action', $_POST))];
            } catch (InvalidArgumentException | UnexpectedValueException $error) {
                $_SESSION['flash'] = ['error', $error->getMessage()];
            } catch (RuntimeException $error) {
                if ($error instanceof AccessDenied) {
                    throw $error;
                }
                $_SESSION['flash'] = ['error', 'Действие не выполнено: ' . $error->getMessage()];
            }
            redirect('./?page=admin');
        }
        throw new OutOfBoundsException('Страница не найдена.');
    }

    $db->beginTransaction();
    $catalog = new PriceCatalog($db);
    $day = parameter('date') ?: $catalog->lastDay();
    if (!ImportPrices::validDay($day)) {
        throw new InvalidArgumentException('Укажите существующую дату в формате ГГГГ-ММ-ДД.');
    }
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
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
        case 'login':
            if (currentUser()) {
                redirect('./?page=admin');
            }
            $title = 'Вход';
            break;
        case 'admin':
            requireRight('import');
            $role = currentRole();
            $summary = $db->query('SELECT (SELECT COUNT(*) FROM observations) AS observations,
                                          (SELECT MAX(day) FROM observations) AS last_day,
                                          (SELECT COUNT(*) FROM offer_sources) AS sources,
                                          (SELECT COUNT(*) FROM shops) AS shops')->fetch();
            $journal = Access::can($role, 'audit') ? Access::journal($db) : [];
            $accounts = Access::can($role, 'users') ? Access::users($db) : [];
            $title = 'Управление данными';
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
        $error instanceof AccessDenied => 403,
        $error instanceof InvalidArgumentException => 400,
        $error instanceof OutOfBoundsException => 404,
        default => 500,
    };
    http_response_code($status);
    $page = 'error';
    $title = match ($status) { 403 => 'Нет доступа', 404 => 'Не найдено', default => 'Ошибка запроса' };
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
