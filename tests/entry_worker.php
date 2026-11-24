<?php
// Child process of run.php: one competing vehicle entry or exit.
require __DIR__ . '/../src/bootstrap.php';
[, $mode, $lot, $guardId, $value] = $argv;
$guard = db_one('SELECT * FROM users WHERE id = ?', [$guardId]);
while (microtime(true) < (float)($argv[5] ?? 0)) { usleep(1000); }
try {
    $mode === 'in' ? record_entry((int)$lot, $guard, $value) : record_exit((int)$value, (int)$lot, $guard, true);
    echo 'OK';
} catch (UserError $e) { echo 'REFUSED'; } catch (Throwable $e) { echo 'ERROR ' . $e->getMessage(); }
