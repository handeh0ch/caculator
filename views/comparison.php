<?php
$rows = [
    'price' => ['Средний чек', 'money'],
    'cost' => ['Себестоимость заказа', 'money'],
    'cac' => ['CAC', 'money'],
    'fixed' => ['Постоянные расходы', 'money'],
    'sales' => ['Продажи, шт.', 'number'],
    'revenue' => ['Выручка', 'money'],
    'expenses' => ['Общие расходы', 'money'],
    'profit' => ['Операционная прибыль до налогов', 'money'],
    'gross' => ['Валовая прибыль', 'money'],
    'contribution' => ['Маржинальный доход с заказа', 'money'],
    'ros' => ['Рентабельность продаж', 'percent'],
    'gross_margin' => ['Валовая маржа', 'percent'],
    'margin' => ['Маржинальность заказа после CAC', 'percent'],
    'break_even' => ['Минимальный объём продаж, шт.', 'number'],
];
?>
<div class="scroll" tabindex="0" role="region" aria-label="Таблица сравнения сценариев">
    <table>
        <thead>
            <tr><th scope="col">Показатель</th><th scope="col">A</th><th scope="col">B</th><th scope="col">Δ B−A</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $metric => [$label, $format]): ?>
                <?php
                $valueA = $a[$metric];
                $valueB = $b[$metric];
                $delta = $valueA === null || $valueB === null ? null : $valueB - $valueA;
                $displayDelta = match (true) {
                    $delta === null => '—',
                    $format === 'percent' => percent($delta, ' п. п.'),
                    default => $format($delta),
                };
                ?>
                <tr>
                    <th scope="row"><?= $label ?></th>
                    <td><?= $valueA === null ? '—' : $format($valueA) ?></td>
                    <td><?= $valueB === null ? '—' : $format($valueB) ?></td>
                    <td><?= $delta > 0 && ($format !== 'percent' || round($delta, 1) > 0) ? '+' : '' ?><?= $displayDelta ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="comparison-bars">
    <?php foreach (['revenue' => 'Выручка', 'expenses' => 'Расходы', 'profit' => 'Прибыль до налогов'] as $metric => $label): ?>
        <?php
        $min = min(0, $a[$metric], $b[$metric]);
        $span = max(1, max(0, $a[$metric], $b[$metric]) - $min);
        $zero = -$min / $span * 100;
        ?>
        <div class="bar-pair">
            <h3><?= $label ?></h3>
            <?php foreach (['A' => $a[$metric], 'B' => $b[$metric]] as $series => $value): ?>
                <div class="bar-row">
                    <span><?= $series ?></span>
                    <span class="track" aria-hidden="true">
                        <i class="bar series-<?= strtolower($series) ?>" style="left:<?= (min(0, $value) - $min) / $span * 100 ?>%;width:<?= abs($value) / $span * 100 ?>%"></i>
                        <?php if ($min < 0): ?>
                            <i class="bar-zero" style="left:<?= min(99.5, $zero) ?>%"></i>
                        <?php endif; ?>
                    </span>
                    <span><?= money($value) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
