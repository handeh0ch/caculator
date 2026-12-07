<?php
$breakEven = $result['break_even'];
$breakEvenNote = match (true) {
    $breakEven === null => 'Маржинального дохода недостаточно для покрытия постоянных расходов.',
    $breakEven > MAX_SALES => 'Выше допустимого объёма ввода (100 000 заказов).',
    $breakEven === 0 && $result['contribution'] < 0 => 'Только при нулевом объёме.',
    $breakEven === 0 && $result['contribution'] === 0 => 'При любом объёме.',
    default => '',
};
$profit = $result['profit'];
?>
<section class="panel" aria-label="Результаты расчёта">
    <p class="small">Операционная прибыль до налогов</p>
    <div class="hero <?= signClass($profit) ?>" id="profit"><?= money($profit) ?></div>
    <div class="kpis">
        <?php foreach ([
            ['Выручка', money($result['revenue']), ''],
            ['Общие расходы', money($result['expenses']), ''],
            ['Маржинальный доход с заказа', money($result['contribution']), signClass($result['contribution'])],
            ['Рентабельность продаж', percent($result['ros']), signClass($result['ros'])],
        ] as [$label, $formatted, $color]): ?>
            <div class="kpi">
                <span class="small"><?= $label ?></span>
                <div class="value <?= $color ?>"><?= $formatted ?></div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="rule"></div>
    <h2>Точка безубыточности</h2>
    <?php require __DIR__ . '/chart.php'; ?>
    <div class="legend">
        <span><i class="dot revenue" aria-hidden="true"></i>Выручка</span>
        <span><i class="dot expenses" aria-hidden="true"></i>Расходы</span>
        <span><i class="dot intersection" aria-hidden="true"></i>Безубыточность</span>
    </div>
    <div class="rule"></div>
    <div class="bottom-kpis">
        <div>
            <p class="small">Минимальный объём продаж</p>
            <div class="value"><?= $breakEven === null ? 'Недостижимо' : number($breakEven) . ' шт.' ?></div>
            <?php if ($breakEvenNote !== ''): ?>
                <p class="note"><?= $breakEvenNote ?></p>
            <?php endif; ?>
        </div>
        <div>
            <p class="small">Маржинальность заказа после CAC</p>
            <div class="value"><?= percent($result['margin']) ?></div>
        </div>
        <div>
            <p class="small">Валовая прибыль</p>
            <div class="value <?= signClass($result['gross']) ?>"><?= money($result['gross']) ?></div>
        </div>
        <div>
            <p class="small">Валовая маржа</p>
            <div class="value"><?= percent($result['gross_margin']) ?></div>
        </div>
    </div>
</section>
