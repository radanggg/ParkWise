<?php
declare(strict_types=1);
// Runs the tests on a throwaway database, so the live `parkwise` database is never touched:
//   php bin/run-tests.php
// It creates <live name>_test, imports parkwise.sql, loads the demo data, runs tests/run.php, then drops the database.
// Pass --keep to leave the test database in place afterwards (for looking at what the tests did).
if (PHP_SAPI !== 'cli') { exit(1); }
require __DIR__ . '/../src/bootstrap.php';

$live = (string)config('db_name');
$name = str_ends_with($live, '_test') ? $live : $live . '_test';
if (!preg_match('/^\w+$/', $name)) {
    exit("Unusable database name.\n");
}
$keep = in_array('--keep', $argv, true);
$php = PHP_BINARY;
$root = dirname(__DIR__);

$pdo = new PDO(sprintf('mysql:host=%s;charset=utf8mb4', config('db_host')), (string)config('db_user'), (string)config('db_pass'),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$drop = static fn() => $pdo->exec("DROP DATABASE IF EXISTS `$name`");
$drop();
$pdo->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$name`");
// parkwise.sql without its CREATE DATABASE and USE lines, which would switch to the live database
$sql = implode("\n", array_filter(file("$root/parkwise.sql", FILE_IGNORE_NEW_LINES), static fn($l) => !preg_match('/^(CREATE DATABASE|USE )/i', $l)));
$pdo->exec($sql);

putenv("PARKWISE_DB_NAME=$name");
$status = 1;
passthru(escapeshellarg($php) . ' ' . escapeshellarg("$root/bin/seed-demo.php") . ' > ' . (PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null'), $seeded);
if ($seeded === 0) {
    passthru(escapeshellarg($php) . ' ' . escapeshellarg("$root/tests/run.php"), $status);
} else {
    echo "The demo data could not be loaded into $name.\n";
}
if ($keep) {
    echo "Kept the test database $name.\n";
} else {
    $drop();
}
exit($status);
