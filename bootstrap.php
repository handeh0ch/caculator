<?php

declare(strict_types=1);

require __DIR__ . '/services/Calculator.php';
require __DIR__ . '/config/database.php';
require __DIR__ . '/repositories/ScenarioRepository.php';
require __DIR__ . '/repositories/PostgresSessionHandler.php';

ini_set('display_errors', '0');
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rawFields(array $input): array
{
    $fields = [];
    foreach (array_keys(MODEL_DEFAULTS + ['name' => '']) as $field) {
        $fields[$field] = is_string($input[$field] ?? null) ? $input[$field] : '';
    }

    return $fields;
}

function scenarioId(mixed $raw): ?int
{
    $id = parseUnsigned($raw, 4294967295);
    return $id === 0 ? null : $id;
}

function startSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $options = [
        'use_strict_mode' => 1,
        'cookie_httponly' => 1,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !localMode() || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ];
    try {
        if (accessCode() !== null) {
            session_set_save_handler(new PostgresSessionHandler(database()), true);
            $options['gc_maxlifetime'] = PostgresSessionHandler::LIFETIME;
            $options['gc_probability'] = 1;
        }
        if (!session_start($options)) {
            throw new RuntimeException('Session could not be started.');
        }
    } catch (RuntimeException $exception) {
        databaseUnavailable();
    }
}

function localMode(): bool
{
    return getenv('UNIT_LOCAL_MODE') === '1' && getenv('VERCEL') !== '1';
}

function accessCode(): ?string
{
    $code = getenv('UNIT_ACCESS_CODE');
    if (($code === false || $code === '') && localMode()) {
        return null;
    }
    if (!is_string($code) || !preg_match('/\A[!-~]{32}\z/', $code)) {
        pageError('Вход недоступен', 'Проверьте код доступа в настройках приложения.', 503);
    }
    return $code;
}

function requireAccess(): void
{
    $code = accessCode();
    if ($code === null) {
        return;
    }
    if (!isset($_COOKIE[session_name()])) {
        redirect('login.php');
    }

    startSession();
    if (!hash_equals(hash('sha256', $code), $_SESSION['access'] ?? '')) {
        redirect('login.php');
    }
}

function csrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function verifyCsrf(mixed $token): void
{
    if (!isset($_SESSION['csrf']) || !is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        pageError('Запрос отклонён', 'Откройте форму заново и повторите действие.', 403);
    }
}

function redirect(string $location): never
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        closeSession();
    }
    header('Location: ' . $location, true, 303);
    exit;
}

function closeSession(): void
{
    try {
        if (session_write_close()) {
            return;
        }
    } catch (RuntimeException $exception) {
        databaseUnavailable();
    }
    databaseUnavailable();
}

function pageError(string $title, string $message, int $status): never
{
    http_response_code($status);
    require __DIR__ . '/views/header.php';
    ?>
    <h1><?= e($title) ?></h1>
    <p class="intro"><?= e($message) ?></p>
    <a class="btn" href="index.php">К калькулятору</a>
    <?php
    require __DIR__ . '/views/footer.php';
    exit;
}

function scenarioNotFound(): never
{
    pageError('Сценарий не найден', 'Откройте список сценариев и выберите сохранённую модель.', 404);
}

function databaseUnavailable(): never
{
    pageError('Хранилище недоступно', 'Проверьте подключение к PostgreSQL и повторите попытку.', 503);
}
