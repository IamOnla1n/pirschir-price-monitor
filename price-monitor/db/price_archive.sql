-- Цены из графика модели не содержат продавца и сведений о наличии.
CREATE TABLE archive_sources (
    product_code TEXT PRIMARY KEY NOT NULL REFERENCES products(code),
    publisher TEXT NOT NULL,
    url TEXT NOT NULL,
    mpn TEXT NOT NULL,
    collected_on TEXT NOT NULL
);

CREATE TABLE archive_prices (
    product_code TEXT NOT NULL REFERENCES archive_sources(product_code),
    day TEXT NOT NULL CHECK (day GLOB '[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]'),
    price_kop INTEGER NOT NULL CHECK (typeof(price_kop) = 'integer' AND price_kop > 0),
    PRIMARY KEY (product_code, day)
) WITHOUT ROWID;
