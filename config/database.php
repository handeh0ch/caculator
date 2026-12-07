<?php

declare(strict_types=1);

function database(): PDO
{
    $host = getenv('UNIT_DB_HOST') ?: '127.0.0.1';
    $port = getenv('UNIT_DB_PORT') ?: '3306';
    $name = getenv('UNIT_DB_NAME') ?: 'unit';
    $user = getenv('UNIT_DB_USER');
    $password = getenv('UNIT_DB_PASSWORD');
    if ($user === false || $user === '' || !extension_loaded('pdo_mysql')) {
        throw new RuntimeException('MySQL connection is not configured.');
    }

    return new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user,
        $password === false ? '' : $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_FOUND_ROWS => true,
        ]);
}
