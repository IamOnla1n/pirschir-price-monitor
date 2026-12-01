<?php
declare(strict_types=1);

require_once $root . '/src/Access.php';

$accessDb = emptyCatalog($root);
$accessDb->exec(file_get_contents($root . '/db/users.sql'));
Access::createUser($accessDb, 'operator', 'Оператор', 'operator', 'operator2026');
Access::createUser($accessDb, 'admin', 'Администратор', 'admin', 'admin2026');

expectSame(
    [Access::can('guest', 'view'), Access::can('guest', 'import'), Access::can('operator', 'import'),
     Access::can('operator', 'refresh'), Access::can('operator', 'register'), Access::can('operator', 'users'),
     Access::can('admin', 'register'), Access::can('admin', 'audit')],
    [true, false, true, true, false, false, true, true],
    'права гостя, оператора и администратора'
);
expectSame(Access::authenticate($accessDb, 'operator', 'operator2026')['role'] ?? null, 'operator', 'вход оператора по паролю');
expectSame([Access::authenticate($accessDb, 'operator', 'wrong-pass'), Access::authenticate($accessDb, 'nobody', 'operator2026')],
    [null, null], 'отказ при неверном пароле или неизвестном логине');
$stored = $accessDb->query("SELECT password_hash FROM users WHERE login = 'admin'")->fetchColumn();
expectSame([str_contains($stored, 'admin2026'), password_verify('admin2026', $stored)], [false, true], 'пароль хранится только в виде хэша');
foreach (['ab' => 'короткий логин', 'guest1' => 'роль гостя'] as $login => $reason) {
    try {
        Access::createUser($accessDb, $login, '', $login === 'guest1' ? 'guest' : 'operator', 'longpassword');
        throw new RuntimeException('Ожидался отказ: ' . $reason);
    } catch (InvalidArgumentException) {
        expectSame(true, true, 'отказ при создании учётной записи: ' . $reason);
    }
}
Access::log($accessDb, 'operator', 'Загрузка прайс-листа', 'demo.csv');
$entry = Access::journal($accessDb)[0];
expectSame([$entry['login'], $entry['action'], $entry['role']], ['operator', 'Загрузка прайс-листа', 'operator'], 'журнал хранит автора и действие');
