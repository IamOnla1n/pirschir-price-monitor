<?php
declare(strict_types=1);

/**
 * Роли и права. Гость смотрит цены, оператор пополняет историю наблюдений,
 * администратор дополнительно ведёт справочник карточек магазинов и учётные записи.
 */
final class Access
{
    public const ROLES = ['guest' => 'Гость', 'operator' => 'Оператор данных', 'admin' => 'Администратор'];

    /** Право => роли, которым оно выдано. */
    private const RIGHTS = [
        'view'     => ['guest', 'operator', 'admin'],
        'import'   => ['operator', 'admin'],
        'refresh'  => ['operator', 'admin'],
        'register' => ['admin'],
        'audit'    => ['admin'],
        'users'    => ['admin'],
    ];

    public static function can(string $role, string $right): bool
    {
        return in_array($role, self::RIGHTS[$right] ?? [], true);
    }

    /** Таблица прав для страницы «Управление» и для записки: право => [роль => да/нет]. */
    public static function matrix(): array
    {
        $result = [];
        foreach (self::RIGHTS as $right => $roles) {
            foreach (array_keys(self::ROLES) as $role) {
                $result[$right][$role] = in_array($role, $roles, true);
            }
        }
        return $result;
    }

    /** Возвращает учётную запись при верном пароле, иначе null. Время ответа не зависит от наличия логина. */
    public static function authenticate(PDO $db, string $login, string $password): ?array
    {
        $query = $db->prepare('SELECT login, name, role, password_hash FROM users WHERE login = ?');
        $query->execute([$login]);
        $user = $query->fetch();
        // Хэш случайной строки: неизвестный логин проверяется так же долго, как известный.
        $hash = $user['password_hash'] ?? '$2y$12$zf63h3VrOBqqPfNzw11xeuvFKX7U3l8SXgbHKMoF6qpnfpvOiTKZ.';
        if (!password_verify($password, $hash) || $user === false) {
            return null;
        }
        unset($user['password_hash']);
        return $user;
    }

    public static function createUser(PDO $db, string $login, string $name, string $role, string $password): void
    {
        if (!preg_match('/^[a-z0-9_.-]{3,32}$/D', $login)) {
            throw new InvalidArgumentException('Логин: 3–32 символа, латинские буквы, цифры, точка, дефис или подчёркивание.');
        }
        if (!in_array($role, ['operator', 'admin'], true)) {
            throw new InvalidArgumentException('Роль должна быть operator или admin.');
        }
        if (strlen($password) < 8) {
            throw new InvalidArgumentException('Пароль должен содержать не менее 8 символов.');
        }
        $insert = $db->prepare('INSERT INTO users (login, name, role, password_hash) VALUES (?, ?, ?, ?)');
        $insert->execute([$login, trim($name) ?: $login, $role, password_hash($password, PASSWORD_DEFAULT)]);
    }

    public static function log(PDO $db, string $login, string $action, string $details): void
    {
        $at = (new DateTimeImmutable('now', new DateTimeZone('Europe/Moscow')))->format('Y-m-d H:i:s');
        $db->prepare('INSERT INTO audit_log (at, login, action, details) VALUES (?, ?, ?, ?)')
           ->execute([$at, $login, $action, $details]);
    }

    public static function journal(PDO $db, int $limit = 50): array
    {
        $query = $db->prepare('SELECT a.at, a.login, u.name, u.role, a.action, a.details
                                 FROM audit_log a JOIN users u ON u.login = a.login
                                ORDER BY a.id DESC LIMIT ?');
        $query->execute([$limit]);
        return $query->fetchAll();
    }

    public static function users(PDO $db): array
    {
        return $db->query('SELECT login, name, role FROM users ORDER BY role, login')->fetchAll();
    }
}
