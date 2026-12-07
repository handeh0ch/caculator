<?php

declare(strict_types=1);

function number(int $value): string
{
    return str_replace('-', '−', number_format($value, 0, ',', "\u{202F}"));
}

function money(int $value): string
{
    $absolute = abs($value);
    $kopecks = $absolute % 100;
    $decimal = $kopecks === 0 ? '' : ',' . rtrim(sprintf('%02d', $kopecks), '0');
    return ($value < 0 ? '−' : '') . number(intdiv($absolute, 100)) . $decimal . "\u{00a0}₽";
}

function percent(?float $value, string $suffix = '%'): string
{
    if ($value === null) {
        return '—';
    }

    return ($value < 0 ? '−' : '') . number_format(abs($value), 1, ',', "\u{202F}") . $suffix;
}

function signClass(int|float|null $value): string
{
    return match ($value <=> 0) {
        -1 => 'negative',
        1 => 'positive',
        default => '',
    };
}
