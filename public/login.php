<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

$page = 'login.php';
$title = 'Вход';
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    header('Allow: GET, HEAD, POST');
    pageError('Метод недоступен', 'Откройте страницу входа по ссылке.', 405);
}

$code = accessCode();
if ($code === null) {
    redirect('index.php');
}

startSession();
$error = false;
if ($method === 'POST') {
    verifyCsrf($_POST['csrf'] ?? null);
    $submitted = $_POST['code'] ?? null;
    if (is_string($submitted) && hash_equals($code, $submitted)) {
        try {
            if (!session_regenerate_id(true)) {
                throw new RuntimeException('Session ID could not be renewed.');
            }
        } catch (RuntimeException $exception) {
            databaseUnavailable();
        }
        $_SESSION = ['access' => hash('sha256', $code)];
        redirect('index.php');
    }
    $error = true;
    http_response_code(401);
}
$token = csrfToken();
closeSession();

require __DIR__ . '/../views/header.php';
?>
<h1>Вход в Unit</h1>
<form class="panel" method="post" action="login.php">
    <input type="hidden" name="csrf" value="<?= e($token) ?>">
    <div class="field">
        <label for="code">Код доступа</label>
        <input id="code" name="code" type="password" autocomplete="current-password"
            aria-describedby="code-hint<?= $error ? ' code-error' : '' ?>"<?= $error ? ' aria-invalid="true"' : '' ?>
            minlength="32" maxlength="32" required>
        <p id="code-hint" class="subtle">Код состоит из 32 символов.</p>
    </div>
    <?php if ($error): ?>
        <p id="code-error" class="msg error" role="alert">Неверный код доступа.</p>
    <?php endif; ?>
    <div class="actions">
        <button class="btn primary" type="submit">Войти</button>
    </div>
</form>
<?php require __DIR__ . '/../views/footer.php'; ?>
