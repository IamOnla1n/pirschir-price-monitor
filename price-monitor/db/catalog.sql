INSERT INTO products (code, name, category) VALUES
    ('ATLAS-1T', 'Atlas A1, 1 ТБ', 'Накопитель'),
    ('ATLAS-2T', 'Atlas A1, 2 ТБ', 'Накопитель'),
    ('LINE-K68', 'Линия K68', 'Клавиатура');

INSERT INTO shops (code, name) VALUES
    ('KONTUR', 'Контур'), ('MAYAK', 'Маяк'), ('PIXEL', 'Пиксель');

INSERT INTO offers (product_code, shop_code, sku) VALUES
    ('ATLAS-1T', 'KONTUR', 'A1-1000'), ('ATLAS-1T', 'MAYAK', 'SSD-11'),
    ('ATLAS-1T', 'PIXEL', 'PX-A1'), ('ATLAS-2T', 'KONTUR', 'A1-2000'),
    ('ATLAS-2T', 'PIXEL', 'PX-A2'), ('LINE-K68', 'MAYAK', 'KEY-68'),
    ('LINE-K68', 'PIXEL', 'PX-K68');
