-- Учётные записи для изменения данных через сайт. Просмотр цен доступен без входа.
CREATE TABLE users (
    login TEXT PRIMARY KEY NOT NULL CHECK (length(login) BETWEEN 3 AND 32),
    name TEXT NOT NULL,
    role TEXT NOT NULL CHECK (role IN ('operator', 'admin')),
    password_hash TEXT NOT NULL
);

-- Журнал действий: кто, когда и что изменил. Записи только добавляются.
CREATE TABLE audit_log (
    id INTEGER PRIMARY KEY,
    at TEXT NOT NULL,
    login TEXT NOT NULL REFERENCES users(login),
    action TEXT NOT NULL,
    details TEXT NOT NULL
);
