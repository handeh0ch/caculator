<?php

declare(strict_types=1);

require __DIR__ . '/services/Calculator.php';
require __DIR__ . '/config/database.php';
require __DIR__ . '/repositories/ScenarioRepository.php';

ini_set('display_errors', '0');
header('Content-Type: text/html; charset=UTF-8');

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
    if (!session_start([
        'use_strict_mode' => 1,
        'cookie_httponly' => 1,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ])) {
        pageError('Не удалось открыть сессию', 'Обновите страницу и попробуйте ещё раз.', 500);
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
    header('Location: ' . $location, true, 303);
    exit;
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
    pageError('Хранилище недоступно', 'Проверьте подключение к MySQL и повторите попытку.', 503);
}
