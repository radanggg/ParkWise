<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', config('db_host'), config('db_name')),
            config('db_user'),
            config('db_pass'),
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
        $pdo->exec("SET time_zone = '" . config('db_timezone') . "', sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION'");
    }
    return $pdo;
}

function db_run(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function db_all(string $sql, array $params = []): array {
    return db_run($sql, $params)->fetchAll();
}

function db_one(string $sql, array $params = []): ?array {
    return db_run($sql, $params)->fetch() ?: null;
}

function db_value(string $sql, array $params = []): mixed {
    return db_run($sql, $params)->fetchColumn();
}

/** Runs $fn in a transaction. Any exception rolls everything back. Nested calls join the outer transaction. */
function db_transaction(callable $fn): mixed {
    $pdo = db();
    if ($pdo->inTransaction()) {
        return $fn();
    }
    $pdo->beginTransaction();
    try {
        $result = $fn();
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
