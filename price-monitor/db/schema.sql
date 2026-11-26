CREATE TABLE products (
    code TEXT PRIMARY KEY NOT NULL,
    name TEXT NOT NULL,
    category TEXT NOT NULL
);

CREATE TABLE shops (
    code TEXT PRIMARY KEY NOT NULL,
    name TEXT NOT NULL
);

CREATE TABLE offers (
    id INTEGER PRIMARY KEY,
    product_code TEXT NOT NULL REFERENCES products(code),
    shop_code TEXT NOT NULL REFERENCES shops(code),
    sku TEXT NOT NULL,
    UNIQUE (shop_code, sku),
    UNIQUE (product_code, shop_code)
);

CREATE TABLE observations (
    offer_id INTEGER NOT NULL REFERENCES offers(id),
    day TEXT NOT NULL CHECK (length(day) = 10 AND day GLOB '[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]'),
    price_kop INTEGER NOT NULL CHECK (typeof(price_kop) = 'integer' AND price_kop BETWEEN 1 AND 999999999),
    in_stock INTEGER NOT NULL CHECK (in_stock IN (0, 1)),
    PRIMARY KEY (offer_id, day)
) WITHOUT ROWID;
