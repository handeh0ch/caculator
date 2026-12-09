<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../views/format.php';

$page = 'index.php';
$title = 'Экономика бизнеса';
$withChart = true;
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    pageError('Метод недоступен', 'Откройте калькулятор по ссылке.', 405);
}
requireAccess();

$id = null;
if (array_key_exists('id', $_GET)) {
    $id = scenarioId($_GET['id']);
    if ($id === null) {
        scenarioNotFound();
    }
}

startSession();
$token = csrfToken();
$retryKey = $_GET['retry'] ?? null;
$retry = is_string($retryKey) ? ($_SESSION['save_retry'][$retryKey] ?? null) : null;
if ($retry !== null && $retry['id'] === $id) {
    unset($_SESSION['save_retry'][$retryKey]);
} else {
    $retry = null;
}
closeSession();

$scenario = null;
if ($id !== null && $retry === null) {
    try {
        $scenario = (new ScenarioRepository(database()))->find($id);
    } catch (RuntimeException $exception) {
        databaseUnavailable();
    }

    if ($scenario === null) {
        scenarioNotFound();
    }
}

$hasInputs = array_intersect_key($_GET, MODEL_DEFAULTS + ['name' => '']) !== [];
$form = $hasInputs ? rawFields($_GET) : ($scenario === null
    ? MODEL_DEFAULTS + ['name' => '']
    : scenarioInputs($scenario) + ['name' => $scenario['name']]);
if ($retry !== null) {
    $form = $retry['form'];
    $nameError = $retry['name_error'];
    $saveError = $retry['save_error'];
}

[$values, $errors] = validateInputs($form);
if (isset($saveError)) {
    http_response_code(503);
} elseif ($errors !== [] || isset($nameError)) {
    http_response_code(422);
}
$result = $errors === [] ? calculate($values) : null;

require __DIR__ . '/../views/header.php';
require __DIR__ . '/../views/calculator.php';
require __DIR__ . '/../views/footer.php';
