<?php

declare(strict_types=1);

require __DIR__ . '/../services/Calculator.php';

function expect(mixed $actual, mixed $expected, string $test): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($test . ': expected ' . var_export($expected, true)
            . ', got ' . var_export($actual, true));
    }
}

$examples = [
    // P, C, A, F, Q in kopecks/orders; R, E, O, M, BE, ROS rounded for display.
    ['base', [250000, 100000, 30000, 5000000, 100], [25000000, 18000000, 7000000, 120000, 42, 28.0]],
    ['zero orders', [250000, 100000, 30000, 5000000, 0], [0, 5000000, -5000000, 120000, 42, null]],
    ['zero contribution', [10000, 8000, 2000, 50000, 10], [100000, 150000, -50000, 0, null, -50.0]],
    ['negative contribution, zero fixed', [10000, 9000, 2000, 0, 10], [100000, 110000, -10000, -1000, 0, -10.0]],
    ['all zero', [0, 0, 0, 0, 0], [0, 0, 0, 0, 0, null]],
    ['kopecks', [1001, 333, 111, 1000, 2], [2002, 1888, 114, 557, 2, 5.7]],
    ['positive contribution, zero fixed', [10000, 4500, 500, 0, 5], [50000, 25000, 25000, 5000, 0, 50.0]],
    ['negative gross margin', [10000, 15000, 1000, 5000, 2], [20000, 37000, -17000, -6000, null, -85.0]],
    ['free orders', [0, 100, 100, 100, 2], [0, 500, -500, -200, null, null]],
    ['maximum inputs', [1000000000, 1000000000, 1000000000, 10000000000, 100000],
        [100000000000000, 200010000000000, -100010000000000, -1000000000, null, -100.0]],
    ['break-even beyond input maximum', [1000000000, 999999999, 0, 10000000000, 100000],
        [100000000000000, 100009999900000, -9999900000, 1, 10000000000, -0.0]],
];

foreach ($examples as [$name, $input, $expected]) {
    $result = calculate(array_combine(['price', 'cost', 'cac', 'fixed', 'sales'], $input));
    $actual = [$result['revenue'], $result['expenses'], $result['profit'], $result['contribution'],
        $result['break_even'], $result['ros'] === null ? null : round($result['ros'], 1)];
    expect($actual, $expected, $name);
}

$base = calculate(array_combine(['price', 'cost', 'cac', 'fixed', 'sales'], $examples[0][1]));
expect($base['gross'], 15000000, 'gross profit');
expect($base['gross_margin'], 60.0, 'gross margin');
expect($base['margin'], 48.0, 'order margin after CAC');
expect($base['intersection'], 5000000 / 120000, 'fractional intersection');
$zero = calculate(['price' => 0, 'cost' => 0, 'cac' => 0, 'fixed' => 0, 'sales' => 10]);
expect($zero['intersection'], null, 'coincident lines');
expect($zero['gross_margin'], null, 'zero revenue makes gross margin undefined');
expect($zero['margin'], null, 'zero price makes order margin undefined');
expect(calculate(['price' => 0, 'cost' => 100, 'cac' => 0, 'fixed' => 0, 'sales' => 10])['intersection'],
    0.0, 'negative contribution intersects at the origin');
expect(calculate(['price' => 200, 'cost' => 100, 'cac' => 0, 'fixed' => 0, 'sales' => 10])['intersection'],
    0.0, 'positive contribution intersects at the origin');

foreach (['', '-1', '+1', '1,001', '1.001', '1,2.3', '1e3', '1 000', '10000000.01', ['1'],
    str_repeat('9', 90)] as $invalid) {
    expect(parseMoney($invalid, 10000000), null, 'reject invalid money');
}
expect(parseMoney(' 00010,01 ', 10000000), 1001, 'decimal comma and leading zeroes');
expect(parseMoney('3.3', 10000000), 330, 'decimal point');
expect(parseMoney('10000000.00', 10000000), 1000000000, 'maximum price');
expect(parseMoney('100000000', 100000000), 10000000000, 'maximum fixed costs');
expect(parseMoney('100000000.01', 100000000), null, 'above maximum fixed costs');
expect(moneyDecimal(10000000000), '100000000.00', 'exact DECIMAL representation');
foreach (['', '-1', '1.0', '1,0', '1e2', '1 000', '100001', ['1']] as $invalid) {
    expect(parseUnsigned($invalid, 100000), null, 'reject invalid order count');
}
expect(parseUnsigned(' 100000 ', 100000), 100000, 'maximum order count');
expect(parseUnsigned('000', 100000), 0, 'zero orders');
expect(parseScenarioName('  Базовый сценарий  '), 'Базовый сценарий', 'trim scenario name');
expect(parseScenarioName(str_repeat('я', 100)), str_repeat('я', 100), '100 Unicode characters');
expect(parseScenarioName(str_repeat('я', 101)), null, '101 Unicode characters rejected');
expect(parseScenarioName(" \u{00a0} "), null, 'blank scenario name');
expect(parseScenarioName("\xff"), null, 'invalid UTF-8 rejected');
expect(parseScenarioName("Name\0suffix"), null, 'NUL in a PostgreSQL text value is rejected');
[$values, $errors] = validateInputs(['price' => '0', 'cost' => '100,05', 'cac' => '0', 'fixed' => '0', 'sales' => '503']);
expect($errors, [], 'valid form');
expect($values, ['price' => 0, 'cost' => 10005, 'cac' => 0, 'fixed' => 0, 'sales' => 503], 'validated fields');
[, $errors] = validateInputs(['price' => '0', 'cost' => [], 'cac' => '-1', 'sales' => '1.2']);
expect(array_keys($errors), ['cost', 'cac', 'fixed', 'sales'], 'errors for every invalid field');

echo "Calculator and input validation tests passed.\n";
