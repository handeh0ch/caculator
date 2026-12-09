<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../views/format.php';

$page = 'scenarios.php';
$title = 'Сценарии';
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    header('Allow: GET, HEAD, POST');
    pageError('Метод недоступен', 'Откройте список сценариев по ссылке.', 405);
}
requireAccess();

startSession();
if ($method === 'POST') {
    verifyCsrf($_POST['csrf'] ?? null);
    $action = $_GET['action'] ?? 'save';
    if (!in_array($action, ['save', 'copy', 'delete'], true)) {
        pageError('Действие недоступно', 'Повторите действие из списка сценариев.', 400);
    }

    $id = scenarioId($_POST['id'] ?? null);
    if ($id === null && ($action === 'delete' || array_key_exists('id', $_POST))) {
        scenarioNotFound();
    }

    if ($action === 'delete') {
        try {
            $deleted = (new ScenarioRepository(database()))->delete($id);
        } catch (RuntimeException $exception) {
            databaseUnavailable();
        }
        if (!$deleted) {
            scenarioNotFound();
        }
        $_SESSION['scenario_status'] = 'Сценарий удалён.';
        redirect('scenarios.php');
    }

    $form = rawFields($_POST);
    [$values, $errors] = validateInputs($form);
    $name = parseScenarioName($form['name']);
    $nameError = $name === null ? 'Введите название от 1 до 100 символов.' : null;
    $saveError = null;
    if ($errors === [] && $name !== null) {
        $targetId = $action === 'copy' ? null : $id;
        try {
            $saved = (new ScenarioRepository(database()))->save($targetId, $name, $values);
            if (!$saved) {
                scenarioNotFound();
            }
            $_SESSION['scenario_status'] = $targetId === null ? 'Сценарий сохранён.' : 'Изменения сохранены.';
            redirect('scenarios.php');
        } catch (RuntimeException $exception) {
            $saveError = 'Не удалось сохранить сценарий. Проверьте подключение к PostgreSQL и повторите попытку.';
        }
    }

    $retryKey = bin2hex(random_bytes(12));
    $_SESSION['save_retry'][$retryKey] = [
        'id' => $id, 'form' => $form, 'name_error' => $nameError, 'save_error' => $saveError,
    ];
    redirect('index.php?retry=' . $retryKey . ($id === null ? '' : '&id=' . $id));
}

$status = $_SESSION['scenario_status'] ?? null;
unset($_SESSION['scenario_status']);
$confirm = array_key_exists('confirm_delete', $_GET);
$id = $confirm ? scenarioId($_GET['confirm_delete']) : null;
if ($confirm && $id === null) {
    scenarioNotFound();
}
$token = $confirm ? csrfToken() : null;
closeSession();

try {
    $repository = new ScenarioRepository(database());
    if ($confirm) {
        $scenario = $repository->find($id);
        if ($scenario === null) {
            scenarioNotFound();
        }
    } else {
        $scenarios = $repository->all();
    }
} catch (RuntimeException $exception) {
    databaseUnavailable();
}

require __DIR__ . '/../views/header.php';
?>
<?php if ($confirm): ?>
    <h1>Удалить сценарий?</h1>
    <p class="intro"><?= e($scenario['name']) ?></p>
    <form class="actions" method="post" action="scenarios.php?action=delete">
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="csrf" value="<?= e($token) ?>">
        <button class="btn danger" type="submit">Удалить сценарий</button>
        <a class="btn" href="scenarios.php">Отмена</a>
    </form>
<?php else: ?>
    <h1>Сценарии</h1>
    <p class="intro">Сохранённые модели бизнеса.</p>
    <?php if ($status !== null): ?>
        <p class="msg" role="status"><?= e($status) ?></p>
    <?php endif; ?>
    <?php if ($scenarios === []): ?>
        <div class="panel empty">
            <h2>Пока нет сценариев</h2>
            <p>Сохраните первый расчёт в калькуляторе.</p>
            <a class="btn primary" href="index.php">К калькулятору</a>
        </div>
    <?php else: ?>
        <div class="scenario-grid">
            <?php foreach ($scenarios as $scenario): ?>
                <?php
                $scenarioId = (int) $scenario['id'];
                [$values] = validateInputs(scenarioInputs($scenario));
                $result = calculate($values);
                $date = new DateTimeImmutable($scenario['updated_at']);
                ?>
                <article class="panel scenario-card">
                    <div class="scenario-head">
                        <h2><?= e($scenario['name']) ?></h2>
                        <time class="subtle" datetime="<?= $date->format('Y-m-d') ?>"><?= $date->format('d.m.Y') ?></time>
                    </div>
                    <div>
                        <span class="small">Операционная прибыль до налогов</span>
                        <div class="value <?= signClass($result['profit']) ?>"><?= money($result['profit']) ?></div>
                    </div>
                    <p class="subtle">Выручка <?= money($result['revenue']) ?> · <?= number($values['sales']) ?> шт.</p>
                    <div class="actions">
                        <a class="btn" href="index.php?id=<?= $scenarioId ?>">Открыть / изменить</a>
                        <a class="btn danger" href="scenarios.php?confirm_delete=<?= $scenarioId ?>"
                            aria-label="<?= e('Удалить сценарий «' . $scenario['name'] . '»') ?>">Удалить</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../views/footer.php'; ?>
