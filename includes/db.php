<?php
require_once __DIR__ . '/../config/config.php';

/**
 * Returns a single shared PDO connection (singleton).
 * All queries in the project use prepared statements through this object.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            die('<h2 style="font-family:sans-serif">Database connection failed.</h2>
                 <p style="font-family:sans-serif">Please check config/config.php</p>');
        }
    }
    return $pdo;
}

/** Run a query and return the statement */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function fetch_one(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function fetch_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function fetch_val(string $sql, array $params = [])
{
    return q($sql, $params)->fetchColumn();
}
