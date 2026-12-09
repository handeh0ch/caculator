<?php

declare(strict_types=1);

function database(): PDO
{
    $host = getenv('UNIT_DB_HOST') ?: '127.0.0.1';
    $port = getenv('UNIT_DB_PORT') ?: '5432';
    $name = getenv('UNIT_DB_NAME') ?: 'unit';
    $user = getenv('UNIT_DB_USER');
    $password = getenv('UNIT_DB_PASSWORD');
    $sslMode = getenv('UNIT_DB_SSLMODE') ?: 'verify-full';
    if ($user === false || $user === '' || !extension_loaded('pdo_pgsql')) {
        throw new RuntimeException('PostgreSQL connection is not configured.');
    }

    $unnamedStatements = PHP_VERSION_ID >= 80400 ? Pdo\Pgsql::ATTR_DISABLE_PREPARES : PDO::PGSQL_ATTR_DISABLE_PREPARES;
    return new PDO("pgsql:host=$host;port=$port;dbname=$name;sslmode=$sslMode", $user,
        $password === false ? '' : $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            $unnamedStatements => true,
            PDO::ATTR_TIMEOUT => 5,
        ]);
}
