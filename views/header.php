<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · Unit</title>
    <link rel="stylesheet" href="assets/styles.css">
    <?php if (!empty($withChart)): ?>
        <script defer src="assets/vendor/chart.umd.js"></script>
        <script defer src="assets/app.js"></script>
    <?php endif; ?>
</head>
<body>
<header>
    <div class="top">
        <a class="brand" href="index.php" aria-label="Unit, калькулятор">
            <span class="logo">
                <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 19V5M4 19h16M8 14l4-4 3 3 5-7"/>
                    <path d="M16 6h4v4"/>
                </svg>
            </span>
            Unit
        </a>
        <?php if (($page ?? null) !== 'login.php'): ?>
        <nav class="nav" aria-label="Разделы">
            <?php foreach (['index.php' => 'Калькулятор', 'scenarios.php' => 'Сценарии', 'compare.php' => 'Сравнение'] as $url => $label): ?>
                <a href="<?= $url ?>"<?= ($page ?? null) === $url ? ' aria-current="page"' : '' ?>><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>
        <span class="period">Модель на месяц</span>
    </div>
</header>
<main>
