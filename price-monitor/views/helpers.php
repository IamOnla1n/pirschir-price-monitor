<?php
declare(strict_types=1);

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function linkTo(array $parameters = []): string
{
    return $parameters ? './?' . h(http_build_query($parameters)) : './';
}

function monthTitle(string $day): string
{
    $months = [1 => 'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь',
        'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'];
    return $months[(int) substr($day, 5, 2)] . ' ' . substr($day, 0, 4);
}

/**
 * Ценовая линейка: каждое предложение — отметка на шкале между крайними ценами.
 * Предложения без наличия показаны пустой отметкой и не входят в минимум.
 */
function priceScale(array $offers): string
{
    if (!$offers) {
        return '';
    }
    $groups = [];
    foreach ($offers as $offer) {
        $key = (int) $offer['price_kop'] . ':' . (int) $offer['in_stock'];
        $groups[$key]['price'] = (int) $offer['price_kop'];
        $groups[$key]['stock'] = (int) $offer['in_stock'];
        $groups[$key]['shops'][] = $offer['shop'];
    }
    usort($groups, static fn(array $a, array $b): int => $a['price'] <=> $b['price']);
    $low = $groups[0]['price'];
    $high = $groups[array_key_last($groups)]['price'];
    $html = '<div class="scale" role="img" aria-label="' . h(implode('; ', array_map(
        static fn(array $g): string => implode(', ', $g['shops']) . ' — ' . money($g['price']) . ($g['stock'] ? '' : ', нет в наличии'),
        $groups
    ))) . '"><div class="scale-track">';
    // Подпись «магазин и цена» ставится то над шкалой, то под ней. Если отметка той же
    // стороны стоит слишком близко, подпись уходит на второй ярус и не накрывает соседнюю.
    $lastOnSide = [];
    foreach ($groups as $i => $group) {
        $position = $high === $low ? 50 : 4 + 92 * ($group['price'] - $low) / ($high - $low);
        $side = $i % 2 ? 'below' : 'above';
        $tier = isset($lastOnSide[$side]) && $position - $lastOnSide[$side] < 16 ? ' tier2' : '';
        $lastOnSide[$side] = $tier ? -100 : $position;
        $html .= sprintf(
            '<div class="scale-mark %s %s%s" style="--x:%.2f%%"><i></i><span class="scale-label"><b>%s</b>%s</span></div>',
            $group['stock'] ? 'in-stock' : 'sold-out',
            $side,
            $tier,
            $position,
            h(money($group['price'])),
            h(implode(', ', $group['shops']))
        );
    }
    return $html . '</div></div>';
}

/** Короткая шкала для карточки каталога: только доступные цены. */
function miniScale(?string $prices): string
{
    $values = array_map('intval', array_filter(explode(',', (string) $prices), 'strlen'));
    if (!$values) {
        return '<div class="mini-scale empty" aria-hidden="true"></div>';
    }
    $low = min($values);
    $high = max($values);
    $dots = '';
    foreach ($values as $value) {
        $x = $high === $low ? 50 : 100 * ($value - $low) / ($high - $low);
        $dots .= sprintf('<i class="%s" style="--x:%.2f%%"></i>', $value === $low ? 'low' : '', $x);
    }
    return '<div class="mini-scale" aria-hidden="true">' . $dots . '</div>';
}

function money(?int $kopecks): string
{
    if ($kopecks === null) {
        return '—';
    }
    $rubles = number_format(intdiv($kopecks, 100), 0, ',', ' ');
    $fraction = $kopecks % 100;
    return $rubles . ($fraction ? ',' . str_pad((string) $fraction, 2, '0', STR_PAD_LEFT) : '') . ' ₽';
}
