<?php
$sales = $values['sales'];
$cross = $result['intersection'];
$limit = max(100, $sales * 1.25, ($cross ?? 0) * 1.25);
$step = max(1, 10 ** floor(log10($limit / 4)));
$maxSales = (int) (ceil($limit / (4 * $step)) * 4 * $step);
$endRevenue = $values['price'] * $maxSales;
$endExpenses = ($values['cost'] + $values['cac']) * $maxSales + $values['fixed'];
$maxMoney = max(100, $endRevenue, $endExpenses) * 1.12;
$crossMoney = $cross === null ? null : $values['price'] * $cross;

$x = static fn (int|float $value): float => 58 + $value / $maxSales * 326;
$y = static fn (int|float $value): float => 200 - $value / $maxMoney * 178;
$axisLabel = static function (float $value): string {
    foreach ([[1e15, '×10¹⁵'], [1e12, 'трлн'], [1e9, 'млрд'], [1e6, 'млн'], [1e3, 'тыс.']] as [$scale, $suffix]) {
        if ($value >= $scale) {
            return rtrim(rtrim(number_format($value / $scale, 1, ',', ''), '0'), ',') . ' ' . $suffix;
        }
    }
    return rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',');
};

$chartData = [
    'sales' => $sales,
    'maxSales' => $maxSales,
    'maxMoney' => $maxMoney / 100,
    'revenue' => [$result['revenue'] / 100, $endRevenue / 100],
    'expenses' => [$values['fixed'] / 100, $result['expenses'] / 100, $endExpenses / 100],
    'cross' => $cross === null ? null : [$cross, $crossMoney / 100],
    'profitable' => $result['contribution'] > 0,
];
$description = 'При объёме ' . number($sales) . ' шт. выручка составляет ' . money($result['revenue'])
    . ', расходы ' . money($result['expenses']) . '. '
    . ($breakEven === null ? 'Безубыточность недостижима.'
        : 'Минимальный объём продаж ' . number($breakEven) . ' шт.');
?>
<div class="chart-frame">
    <svg id="chart-fallback" class="chart" viewBox="0 0 400 240" role="img"
        aria-label="<?= e($description) ?>">
        <?php for ($index = 0; $index <= 4; $index++): ?>
            <?php $tickX = intdiv($maxSales, 4) * $index; $tickY = $maxMoney * $index / 4; ?>
            <line class="gridline" x1="58" x2="384" y1="<?= $y($tickY) ?>" y2="<?= $y($tickY) ?>"/>
            <text x="51" y="<?= $y($tickY) + 3 ?>" text-anchor="end"><?= e($axisLabel($tickY / 100)) ?></text>
            <text x="<?= $x($tickX) ?>" y="216" text-anchor="<?= $index === 4 ? 'end' : 'middle' ?>"><?= e($axisLabel($tickX)) ?></text>
        <?php endfor; ?>
        <?php if ($chartData['profitable']): ?>
            <path d="M<?= $x($cross) ?> <?= $y($crossMoney) ?> L384 <?= $y($endRevenue) ?> L384 <?= $y($endExpenses) ?> Z"
                fill="var(--green-fill)" opacity=".12"/>
        <?php endif; ?>
        <line x1="<?= $x($sales) ?>" x2="<?= $x($sales) ?>" y1="22" y2="200" stroke="var(--muted)"
            stroke-dasharray="2 5" opacity=".55"/>
        <path d="M58 200 L384 <?= $y($endRevenue) ?>" stroke="var(--green-fill)" stroke-width="2.5" fill="none"/>
        <path d="M58 <?= $y($values['fixed']) ?> L384 <?= $y($endExpenses) ?>"
            stroke="var(--red-fill)" stroke-width="2.5" fill="none"/>
        <circle cx="<?= $x($sales) ?>" cy="<?= $y($result['revenue']) ?>" r="3" fill="var(--green-fill)"/>
        <circle cx="<?= $x($sales) ?>" cy="<?= $y($result['expenses']) ?>" r="3" fill="var(--red-fill)"/>
        <?php if ($cross !== null): ?>
            <line x1="<?= $x($cross) ?>" x2="<?= $x($cross) ?>" y1="<?= $y($crossMoney) ?>" y2="200"
                stroke="var(--amber)" stroke-dasharray="4 4"/>
            <circle cx="<?= $x($cross) ?>" cy="<?= $y($crossMoney) ?>" r="5"
                fill="var(--amber)" stroke="white" stroke-width="1.5"/>
        <?php endif; ?>
        <text x="221" y="234" text-anchor="middle">Количество продаж, шт.</text>
        <text x="58" y="12">₽</text>
    </svg>
    <div id="chart-interactive" class="chart-interactive" hidden>
        <canvas role="img" aria-label="<?= e($description) ?>"
            data-chart="<?= e(json_encode($chartData, JSON_THROW_ON_ERROR)) ?>"></canvas>
    </div>
</div>
