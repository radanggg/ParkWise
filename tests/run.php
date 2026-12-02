<?php
declare(strict_types=1);
// Domain and concurrency tests. Uses PARKWISE_DB_NAME, which must end in _test and hold fresh demo data:
//   set PARKWISE_DB_NAME=parkwise_test && php bin/seed-demo.php && php tests/run.php
require __DIR__ . '/../src/bootstrap.php';
if (!str_ends_with((string)config('db_name'), '_test')) { exit("Refusing to run: PARKWISE_DB_NAME must end in _test.\n"); }
$pass = $fail = 0;
function check(string $name, bool $ok): void { global $pass, $fail; $ok ? $pass++ : $fail++; echo ($ok ? 'ok   ' : 'FAIL ') . $name . "\n"; }
function refuses(string $name, callable $fn): void { try { $fn(); check($name, false); } catch (UserError|HttpError) { check($name, true); } }
$user = static fn(string $e) => db_one('SELECT * FROM users WHERE email = ?', ["$e@parkwise.test"]);
[$guard, $guard2, $owner, $owner2, $cust, $cust2] = array_map($user, ['guard', 'guard2', 'owner', 'owner2', 'customer', 'customer2']);
$lotId = static fn(string $n) => (int)db_value('SELECT id FROM parking_lots WHERE name LIKE ?', ["$n%"]);
[$north, $central, $harbor, $river] = [$lotId('Pilar'), $lotId('Veterans'), $lotId('Canelar'), $lotId('Tetuan')];

echo "-- Pricing\n";
$flat = ['hourly_rate' => 25, 'initial_hours' => 1, 'initial_fee' => 25, 'grace_minutes' => 0, 'daily_max' => null];
foreach ([[0, 25], [1, 25], [3600, 25], [3601, 50], [6900, 50], [7200, 50], [90000, 625]] as [$s, $exp]) { check("flat $s s = $exp", parking_fee($flat, $s)['amount'] == $exp); }
$tier = ['hourly_rate' => 15.5, 'initial_hours' => 3, 'initial_fee' => 50, 'grace_minutes' => 10, 'daily_max' => 250];
foreach ([[600, 0], [601, 50], [10800, 50], [10801, 65.5], [14400 + 1, 81], [86400, 250], [86401, 300], [2 * 86400 + 5 * 3600, 581]] as [$s, $exp]) { check("tiered $s s = $exp", parking_fee($tier, $s)['amount'] == $exp); }

echo "-- Opening hours\n";
$l = ['is_24h' => 0, 'opens_at' => '18:00:00', 'closes_at' => '02:00:00', 'open_days' => 'Fri'];
check('overnight: Fri 19:00 open', is_open_at($l, strtotime('2026-11-20 19:00')));
check('overnight: Sat 01:00 open', is_open_at($l, strtotime('2026-11-21 01:00')));
check('overnight: Fri 01:00 closed', !is_open_at($l, strtotime('2026-11-20 01:00')));
check('overnight: Sat 02:00 closed', !is_open_at($l, strtotime('2026-11-21 02:00')));

echo "-- Entry and exit\n";
$before = find_lot($north);
$s = record_entry($north, $guard, ' tst-  001 ');
check('plate is normalised', $s['plate_number'] === 'TST- 001' && $s['plate_key'] === 'TST001');
check('occupied +1, available -1', find_lot($north)['occupied'] === $before['occupied'] + 1 && find_lot($north)['available'] === $before['available'] - 1);
refuses('duplicate plate in other formatting', fn() => record_entry($north, $guard, 'TST001'));
try { db_run("INSERT INTO parking_sessions (lot_id, plate_number, plate_key, time_in, recorded_by, hourly_rate) VALUES (?, 'x', 'TST001', NOW(), 'x', 1)", [$north]); check('database blocks duplicate active plate', false); } catch (PDOException) { check('database blocks duplicate active plate', true); }
refuses('invalid plate', fn() => record_entry($north, $guard, '<b>'));
refuses('unassigned guard entry', fn() => record_entry($river, $guard2, 'TST 002'));
refuses('customer cannot record', fn() => record_entry($north, $cust, 'TST 002'));
refuses('unapproved business', function () use ($harbor, $guard, $owner) { db_run('INSERT INTO guard_assignments (guard_id, lot_id) VALUES (?, ?)', [$guard['id'], $harbor]); record_entry($harbor, $guard, 'TST 003'); });
refuses('exit through another business', fn() => record_exit((int)$s['id'], $central, $guard, true));
refuses('unassigned guard exit', function () use ($s, $river, $guard2) { record_exit((int)$s['id'], $river, $guard2, true); });
db_run('UPDATE parking_lots SET hourly_rate = 99, initial_fee = 99 WHERE id = ?', [$north]);
db_run('UPDATE parking_sessions SET time_in = NOW() - INTERVAL 150 MINUTE WHERE id = ?', [$s['id']]);
$x = record_exit((int)$s['id'], $north, $guard, false);
check('fee uses the rate at entry (3 h x 25)', (float)$x['total_amount'] === 75.0 && (int)$x['hours'] === 3);
db_run('UPDATE parking_lots SET hourly_rate = 25, initial_fee = 25 WHERE id = ?', [$north]);
check('exit frees the space', find_lot($north)['occupied'] === $before['occupied']);
refuses('second exit', fn() => record_exit((int)$s['id'], $north, $guard, true));
check('unpaid fee is recorded but not confirmed', !$x['is_paid'] && $x['receipt_no'] === null);
$x = confirm_payment((int)$s['id'], $north, $guard);
check('payment confirmation issues a receipt', $x['is_paid'] && str_starts_with($x['receipt_no'], 'PW-'));
refuses('second payment confirmation', fn() => confirm_payment((int)$s['id'], $north, $guard));
$v = record_entry($north, $guard, 'VOID 1');
void_session((int)$v['id'], $north, $owner, 'Wrong plate typed');
check('void frees the space and keeps the row', active_count($north) === $before['occupied'] && find_session((int)$v['id'])['status'] === 'Voided');
db_run('UPDATE parking_lots SET is_closed = 1 WHERE id = ?', [$north]);
refuses('closed business refuses entry', fn() => record_entry($north, $guard, 'TST 009'));
db_run('UPDATE parking_lots SET is_closed = 0 WHERE id = ?', [$north]);
db_run("UPDATE users SET status = 'Suspended' WHERE id = ?", [$owner['id']]);
refuses('suspended owner: no entries', fn() => record_entry($north, $guard, 'TST 009'));
check('suspended owner: business hidden from customers', find_public_lot($north) === null);
db_run("UPDATE users SET status = 'Active' WHERE id = ?", [$owner['id']]);
$n = active_count($north);
try { db_transaction(function () use ($north, $guard) { record_entry($north, $guard, 'ROLL 1'); throw new RuntimeException('x'); }); } catch (RuntimeException) {}
check('failed transaction leaves occupancy unchanged', active_count($north) === $n);
$lot = find_lot($north); $data = array_intersect_key($lot, array_flip(LOT_FIELDS));
refuses('capacity below parked vehicles', fn() => update_lot($north, ['total_spaces' => $n - 1] + $data));

echo "-- Concurrency (separate processes)\n";
function race(array $jobs): array {
    $start = microtime(true) + 1.5; $procs = [];
    foreach ($jobs as $j) { $procs[] = [proc_open(array_merge([PHP_BINARY, __DIR__ . '/entry_worker.php'], array_map('strval', $j), [(string)$start]), [1 => ['pipe', 'w']], $pipes), $pipes[1]]; }
    return array_map(static function ($p) { $o = stream_get_contents($p[1]); proc_close($p[0]); return trim($o); }, $procs);
}
$free = find_lot($central)['available']; $jobs = [];
for ($i = 0; $i < 12; $i++) { $jobs[] = ['in', $central, $guard['id'], "RACE $i"]; }
$r = race($jobs);
check("12 entries for $free spaces: exactly $free accepted (" . implode(',', $r) . ')', count(array_keys($r, 'OK')) === $free && count(array_keys($r, 'REFUSED')) === 12 - $free);
check('occupied equals capacity, never above', active_count($central) === 10);
$sid = (int)db_value("SELECT id FROM parking_sessions WHERE lot_id = ? AND status = 'Active' LIMIT 1", [$central]);
$r = race(array_fill(0, 6, ['out', $central, $guard['id'], $sid]));
check('6 exits of one vehicle: exactly 1 accepted', count(array_keys($r, 'OK')) === 1);
$r = race(array_fill(0, 6, ['in', $river, $guard['id'], 'SAME 1']));
check('6 entries of one plate: exactly 1 accepted', count(array_keys($r, 'OK')) === 1);

echo "-- Guards (many-to-many)\n";
check('guard works for businesses of two owners', count(array_unique(array_column(guard_lots((int)$guard['id']), 'owner_id'))) === 2);
$a = (int)db_value('SELECT id FROM guard_assignments WHERE guard_id = ? AND lot_id = ?', [$guard['id'], $central]);
$was = count(guard_lots((int)$guard['id']));
set_assignment_status($a, $central, 'Removed', $owner);
check('removal affects one business only', count(guard_lots((int)$guard['id'])) === $was - 1);
refuses('removed guard cannot record there', fn() => record_entry($central, $guard, 'TST 010'));
refuses('assignment of another business', fn() => set_assignment_status($a, $river, 'Active', $owner2));
check('existing guard reassigned without new password', assign_guard($central, $owner, split_name(''), 'guard@parkwise.test', '', 'Main entrance', 'Day') === null && count(guard_lots((int)$guard['id'])) === $was);
refuses('customer email cannot become a guard', fn() => assign_guard($north, $owner, split_name(''), 'customer@parkwise.test', '', 'a', 'b'));
$temp = assign_guard($north, $owner, split_name('New Guard'), 'newguard@parkwise.test', '', 'Gate 2', 'Night');
$ng = db_one("SELECT * FROM users WHERE email = 'newguard@parkwise.test'");
check('new guard account with forced password change', password_verify((string)$temp, $ng['password_hash']) && (int)$ng['must_change_password'] === 1 && user_roles((int)$ng['id']) === ['guard']);
refuses('owner cannot open another owner\'s business', fn() => owned_lot($river, (int)$owner['id']));

echo "-- Reviews\n";
$cust['roles'] = ['customer']; $cust2['roles'] = ['customer']; $owner['roles'] = ['customer', 'owner'];
save_review(find_lot($north), $cust, 4, 'Quick and well lit.');
save_review(find_lot($north), $cust, 5, 'Even better this time.');
check('one review per customer, updated in place', (int)db_value('SELECT COUNT(*) FROM reviews WHERE lot_id = ? AND user_id = ?', [$north, $cust['id']]) === 1 && find_lot($north)['rating'] === 5.0);
refuses('no visit, no review', fn() => save_review(find_lot($north), $cust2, 5, 'Never been there'));
refuses('owner cannot review own business', fn() => save_review(find_lot($north), $owner, 5, 'Best lot ever'));
refuses('rating out of range', fn() => save_review(find_lot($north), $cust, 9, 'Great place'));

echo "-- Totals\n";
$t = owner_totals((int)$owner['id']); $sum = ['occupied' => 0, 'capacity' => 0, 'entries_today' => 0, 'exits_today' => 0, 'fees_today' => 0.0];
foreach (find_lots('l.owner_id = ?', [$owner['id']]) as $l) { $d = lot_today($l['id']); $sum['occupied'] += $l['occupied']; $sum['capacity'] += $l['total_spaces']; $sum['entries_today'] += $d['entries']; $sum['exits_today'] += $d['exits']; $sum['fees_today'] += $d['fees']; }
foreach ($sum as $k => $v) { check("combined $k equals the sum of businesses ($v)", abs($t[$k] - $v) < 0.001); }
$raw = (float)db_value("SELECT SUM(total_amount) FROM parking_sessions WHERE lot_id = ? AND status = 'Completed' AND time_out >= CURDATE() - INTERVAL 13 DAY", [$north]);
check('daily revenue adds up to raw records', abs(array_sum(array_column(daily_activity($north, date('Y-m-d', strtotime('-13 days')), date('Y-m-d')), 'fees')) - $raw) < 0.001);

echo "-- Integrity\n";
check('no business above capacity', !db_all("SELECT l.id FROM parking_lots l WHERE (SELECT COUNT(*) FROM parking_sessions s WHERE s.lot_id = l.id AND s.status = 'Active') > l.total_spaces"));
foreach (['session' => 'INSERT INTO parking_sessions (lot_id, plate_number, plate_key, time_in, recorded_by, hourly_rate) VALUES (99999, "a", "a", NOW(), "a", 1)', 'assignment' => 'INSERT INTO guard_assignments (guard_id, lot_id) VALUES (99999, 1)', 'owner delete' => "DELETE FROM users WHERE id = {$owner['id']}"] as $k => $sql) { try { db_run($sql); check("foreign key: $k", false); } catch (PDOException) { check("foreign key: $k", true); } }
check('no reservation or parking_spaces table', !db_all("SHOW TABLES LIKE '%space%'") && !db_all("SHOW TABLES LIKE '%reserv%'") && !db_all("SHOW TABLES LIKE '%book%'"));
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
