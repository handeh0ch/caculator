<?php

declare(strict_types=1);

const MODEL_DEFAULTS = ['price' => '2500', 'cost' => '1000', 'cac' => '300', 'fixed' => '50000', 'sales' => '100'];
const MAX_SALES = 100000;

function parseUnsigned(mixed $raw, int $max): ?int
{
    if (!is_string($raw) || !preg_match('/\A[0-9]+\z/', trim($raw))) {
        return null;
    }

    $digits = ltrim(trim($raw), '0');
    if (strlen($digits) > strlen((string) $max)) {
        return null;
    }

    $value = (int) $digits;
    return $value <= $max ? $value : null;
}

function parseMoney(mixed $raw, int $maxRubles): ?int
{
    if (!is_string($raw) || !preg_match('/\A([0-9]+)(?:[.,]([0-9]{1,2}))?\z/', trim($raw), $parts)) {
        return null;
    }

    $rubles = parseUnsigned($parts[1], $maxRubles);
    if ($rubles === null) {
        return null;
    }

    $kopecks = $rubles * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    return $kopecks <= $maxRubles * 100 ? $kopecks : null;
}

function moneyDecimal(int $kopecks): string
{
    return sprintf('%d.%02d', intdiv($kopecks, 100), $kopecks % 100);
}

function parseScenarioName(mixed $raw): ?string
{
    $name = is_string($raw) ? preg_replace('/\A\s+|\s+\z/u', '', $raw) : null;
    return $name !== null && preg_match('/\A[^\x00]{1,100}\z/u', $name) ? $name : null;
}

/** @return array{array<string, int>, array<string, string>} */
function validateInputs(array $input): array
{
    $values = [];
    $errors = [];

    foreach (MODEL_DEFAULTS as $field => $default) {
        $raw = $input[$field] ?? null;
        $maxRubles = $field === 'fixed' ? 100000000 : 10000000;
        $value = $field === 'sales' ? parseUnsigned($raw, MAX_SALES) : parseMoney($raw, $maxRubles);
        if ($value !== null) {
            $values[$field] = $value;
            continue;
        }

        $limit = $field === 'fixed' ? '100 000 000' : '10 000 000';
        $errors[$field] = $field === 'sales'
            ? 'Введите целое число от 0 до 100 000.'
            : "Введите сумму от 0 до $limit ₽, до двух знаков после запятой.";
    }

    return [$values, $errors];
}

/** Input amounts and monetary results are in kopecks. */
function calculate(array $values): array
{
    ['price' => $price, 'cost' => $cost, 'cac' => $cac, 'fixed' => $fixed, 'sales' => $sales] = $values;
    $revenue = $price * $sales;
    $gross = ($price - $cost) * $sales;
    $contribution = $price - $cost - $cac;
    $expenses = ($cost + $cac) * $sales + $fixed;
    $profit = $revenue - $expenses;

    $breakEven = null;
    $intersection = null;
    if ($contribution > 0) {
        $breakEven = intdiv($fixed, $contribution) + (int) ($fixed % $contribution !== 0);
        $intersection = (float) ($fixed / $contribution);
    } elseif ($fixed === 0) {
        $breakEven = 0;
        $intersection = $contribution < 0 ? 0.0 : null;
    }

    return [
        'revenue' => $revenue,
        'gross' => $gross,
        'expenses' => $expenses,
        'profit' => $profit,
        'contribution' => $contribution,
        'gross_margin' => $revenue === 0 ? null : $gross / $revenue * 100.0,
        'ros' => $revenue === 0 ? null : $profit / $revenue * 100.0,
        'margin' => $price === 0 ? null : $contribution / $price * 100.0,
        'break_even' => $breakEven,
        'intersection' => $intersection,
    ];
}
