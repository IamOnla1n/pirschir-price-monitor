CREATE TABLE offer_sources (
    offer_id INTEGER PRIMARY KEY REFERENCES offers(id),
    url TEXT NOT NULL,
    mpn TEXT NOT NULL
);
