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

function money(?int $kopecks): string
{
    if ($kopecks === null) {
        return '—';
    }
    $rubles = number_format(intdiv($kopecks, 100), 0, ',', ' ');
    $fraction = $kopecks % 100;
    return $rubles . ($fraction ? ',' . str_pad((string) $fraction, 2, '0', STR_PAD_LEFT) : '') . ' ₽';
}
