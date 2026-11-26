<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?> · Срез цен</title><link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header><div class="shell topbar">
  <a class="brand" href="<?= linkTo(['date' => $day]) ?>"><span class="mark" aria-hidden="true"><i></i><i></i><i></i></span>Срез цен</a>
  <nav aria-label="Основное меню"><a <?= in_array($page, ['catalog','product'], true) ? 'aria-current="true"' : '' ?> href="<?= linkTo(['date' => $day]) ?>">Каталог</a><a <?= $page === 'about' ? 'aria-current="page"' : '' ?> href="<?= linkTo(['page' => 'about', 'date' => $day]) ?>">О данных</a></nav>
</div></header>
<main class="shell"><?php require __DIR__ . '/' . $page . '.php'; ?></main>
<footer><div class="shell">Срез цен <span>Цены за единицу товара в рублях, без доставки</span></div></footer>
</body></html>
