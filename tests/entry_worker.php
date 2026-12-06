<?php
// Child process of run.php: one competing vehicle entry, exit or reservation (value "PLATE@Y-m-dTH:i", user id in place of the guard).
require __DIR__ . '/../src/bootstrap.php';
[, $mode, $lot, $guardId, $value] = $argv;
$guard = db_one('SELECT * FROM users WHERE id = ?', [$guardId]);
while (microtime(true) < (float)($argv[5] ?? 0)) { usleep(1000); }
try {
    if ($mode === 'reserve') {
        [$plate, $arrival] = explode('@', $value);
        book_reservation($guard, (int)$lot, ['vehicle_type' => 'Car', 'plate' => $plate, 'first_name' => 'Race', 'last_name' => 'Driver', 'phone' => '0917 000 0000', 'arrival' => $arrival]);
    } else {
        $mode === 'in' ? record_entry((int)$lot, $guard, $value) : record_exit((int)$value, (int)$lot, $guard, true);
    }
    echo 'OK';
} catch (UserError $e) { echo 'REFUSED'; } catch (Throwable $e) { echo 'ERROR ' . $e->getMessage(); }
