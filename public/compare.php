<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../views/format.php';

$page = 'compare.php';
$title = 'Сравнение сценариев';
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    pageError('Метод недоступен', 'Откройте сравнение по ссылке.', 405);
}
requireAccess();
if (session_status() === PHP_SESSION_ACTIVE) {
    closeSession();
}

try {
    $repository = new ScenarioRepository(database());
    $scenarios = array_column($repository->all(), null, 'id');
} catch (RuntimeException $exception) {
    databaseUnavailable();
}

$ids = array_keys($scenarios);
$nameCounts = array_count_values(array_column($scenarios, 'name'));
$selected = isset($_GET['a']) || isset($_GET['b'])
    ? ['a' => scenarioId($_GET['a'] ?? null), 'b' => scenarioId($_GET['b'] ?? null)]
    : ['a' => $ids[0] ?? null, 'b' => $ids[1] ?? null];
$comparisonError = null;
if (count($scenarios) >= 2) {
    if (!isset($scenarios[$selected['a']], $scenarios[$selected['b']])) {
        $comparisonError = 'Выберите два сохранённых сценария из списка.';
    } elseif ($selected['a'] === $selected['b']) {
        $comparisonError = 'Выберите два разных сценария.';
    } else {
        [$a] = validateInputs(scenarioInputs($scenarios[$selected['a']]));
        [$b] = validateInputs(scenarioInputs($scenarios[$selected['b']]));
        $a += calculate($a);
        $b += calculate($b);
    }
}
if ($comparisonError !== null) {
    http_response_code(422);
}

require __DIR__ . '/../views/header.php';
?>
<h1>Сравнение сценариев</h1>
<p class="intro">Сопоставьте параметры и финансовый результат двух моделей.</p>
<section class="panel" aria-label="Сценарии для сравнения">
    <?php if (count($scenarios) < 2): ?>
        <div class="empty">
            <h2>Нужно два сценария</h2>
            <p>Сохраните минимум две модели в калькуляторе.</p>
            <a class="btn primary" href="index.php">К калькулятору</a>
        </div>
    <?php else: ?>
        <form method="get" action="compare.php" class="compare-form">
            <div class="selectors">
                <?php foreach (['a' => 'A', 'b' => 'B'] as $name => $label): ?>
                    <div class="field">
                        <label for="compare-<?= $name ?>">Сценарий <?= $label ?></label>
                        <select id="compare-<?= $name ?>" name="<?= $name ?>" required>
                            <?php if (!isset($scenarios[$selected[$name]])): ?>
                                <option value="" selected>Выберите сценарий</option>
                            <?php endif; ?>
                            <?php foreach ($scenarios as $scenarioId => $scenario): ?>
                                <?php
                                $scenarioName = $scenario['name'];
                                if ($nameCounts[$scenarioName] > 1) {
                                    $scenarioName .= ' · №' . $scenarioId;
                                }
                                ?>
                                <option value="<?= (int) $scenarioId ?>"<?= $selected[$name] === (int) $scenarioId ? ' selected' : '' ?>>
                                    <?= e($scenarioName) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="submit" class="btn primary">Сравнить</button>
        </form>
        <?php if ($comparisonError !== null): ?>
            <p class="msg error" role="alert"><?= e($comparisonError) ?></p>
        <?php else: ?>
            <?php require __DIR__ . '/../views/comparison.php'; ?>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../views/footer.php'; ?>
