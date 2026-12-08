<?php
/**
 * Database connection (PDO, MariaDB/MySQL).
 *
 * db() returns one shared connection per request. Every query in the
 * application uses prepared statements with bound parameters.
 */

declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $c = config('db');
    $dsn = $c['socket'] !== ''
        ? "mysql:unix_socket={$c['socket']};dbname={$c['name']};charset=utf8mb4"
        : "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4";

    $pdo = new PDO($dsn, $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errors throw, never fail silently
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,                  // real server-side prepared statements
    ]);

    // UTC storage and strict mode, as required by database/schema.sql.
    $pdo->exec("SET time_zone = '+00:00'");
    $pdo->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION,"
        . "ERROR_FOR_DIVISION_BY_ZERO,NO_ZERO_DATE,NO_ZERO_IN_DATE'");

    return $pdo;
}

/** MariaDB error number from a PDOException (e.g. 1062 duplicate key). */
function db_error_code(PDOException $e): int
{
    return (int) ($e->errorInfo[1] ?? 0);
}
