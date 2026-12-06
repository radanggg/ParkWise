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
[$guard, $guard2, $owner, $owner2] = array_map($user, ['guard', 'guard2', 'owner', 'owner2']);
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
refuses('non-guard cannot record', fn() => record_entry($north, $owner, 'TST 002'));
refuses('unapproved business', function () use ($harbor, $guard, $owner) { db_run('INSERT INTO guard_assignments (guard_id, lot_id) VALUES (?, ?)', [$guard['id'], $harbor]); record_entry($harbor, $guard, 'TST 003'); });
refuses('exit through another business', fn() => record_exit((int)$s['id'], $central, $guard, true));
refuses('unassigned guard exit', function () use ($s, $river, $guard2) { record_exit((int)$s['id'], $river, $guard2, true); });
db_run("UPDATE lot_rates SET hourly_rate = 99, initial_fee = 99 WHERE lot_id = ? AND vehicle_type = 'Car'", [$north]);
db_run('UPDATE parking_sessions SET time_in = NOW() - INTERVAL 150 MINUTE WHERE id = ?', [$s['id']]);
$x = record_exit((int)$s['id'], $north, $guard, false);
check('fee uses the rate at entry (3 h x 25)', (float)$x['total_amount'] === 75.0 && (int)$x['hours'] === 3);
db_run("UPDATE lot_rates SET hourly_rate = 25, initial_fee = 25 WHERE lot_id = ? AND vehicle_type = 'Car'", [$north]);
check('exit frees the space', find_lot($north)['occupied'] === $before['occupied']);
refuses('second exit', fn() => record_exit((int)$s['id'], $north, $guard, true));
check('unpaid fee is recorded but not confirmed', !$x['is_paid'] && $x['receipt_no'] === null);
$x = confirm_payment((int)$s['id'], $north, $guard);
check('payment confirmation issues a receipt', $x['is_paid'] && str_starts_with($x['receipt_no'], 'PW-'));
check('receipt number ends in a random part that cannot be guessed from the visit number',
    (bool)preg_match('/^PW-\d{8}-' . str_pad((string)$s['id'], 6, '0', STR_PAD_LEFT) . '-[A-HJ-NP-Z2-9]{4}$/', (string)$x['receipt_no']));
refuses('second payment confirmation', fn() => confirm_payment((int)$s['id'], $north, $guard));
$v = record_entry($north, $guard, 'VOID 1');
void_session((int)$v['id'], $north, $owner, 'Wrong plate typed');
check('void frees the space and keeps the row', active_count($north) === $before['occupied'] && find_session((int)$v['id'])['status'] === 'Voided');
db_run('UPDATE parking_lots SET is_closed = 1 WHERE id = ?', [$north]);
refuses('closed business refuses entry', fn() => record_entry($north, $guard, 'TST 009'));
db_run('UPDATE parking_lots SET is_closed = 0 WHERE id = ?', [$north]);
db_run("UPDATE users SET status = 'Suspended' WHERE id = ?", [$owner['id']]);
refuses('suspended owner: no entries', fn() => record_entry($north, $guard, 'TST 009'));
check('suspended owner: business hidden from drivers', find_public_lot($north) === null);
db_run("UPDATE users SET status = 'Active' WHERE id = ?", [$owner['id']]);
$n = active_count($north);
try { db_transaction(function () use ($north, $guard) { record_entry($north, $guard, 'ROLL 1'); throw new RuntimeException('x'); }); } catch (RuntimeException) {}
check('failed transaction leaves occupancy unchanged', active_count($north) === $n);
$data = lot_form_data(find_lot($north)); $data['rates']['Car']['capacity'] = $n - 1;
refuses('car capacity below parked cars', fn() => update_lot($north, $data));

echo "-- Vehicle types
";
refuses('type not accepted (cars only)', fn() => record_entry($north, $guard, 'MC 001', 'Motorcycle'));
refuses('unknown vehicle type', fn() => record_entry($river, $guard, 'MC 001', 'Truck'));
$m = record_entry($river, $guard, 'MC 002', 'Motorcycle');
check('motorcycle entry copies motorcycle rates', $m['vehicle_type'] === 'Motorcycle' && (float)$m['initial_fee'] === 10.0 && (int)$m['initial_hours'] === 2 && (float)$m['hourly_rate'] === 5.0);
db_run('UPDATE parking_sessions SET time_in = NOW() - INTERVAL 150 MINUTE WHERE id = ?', [$m['id']]);
$x = record_exit((int)$m['id'], $river, $guard, true);
check('motorcycle fee: 10 for 2 h + 5 (3 h)', (float)$x['total_amount'] === 15.0);
$rl = find_lot($river);
check('availability per type', $rl['rates']['Motorcycle']['available'] === 20 - active_count($river, 'Motorcycle') && $rl['available'] === $rl['rates']['Car']['available'] + $rl['rates']['Motorcycle']['available']);
$data = lot_form_data(find_lot($central)); unset($data['rates']['Motorcycle']);
refuses('cannot remove motorcycles while motorcycles are parked', fn() => update_lot($central, $data));
$data = lot_form_data(find_lot($central)); $data['rates']['Motorcycle']['capacity'] = 1;
refuses('motorcycle capacity below parked motorcycles', fn() => update_lot($central, $data));
$data = lot_form_data(find_lot($north)); $data['rates']['Motorcycle'] = ['capacity' => 8, 'initial_fee' => 10, 'initial_hours' => 1, 'hourly_rate' => 10, 'daily_max' => null];
update_lot($north, $data);
check('owner adds motorcycles: rates saved, capacity adds up', find_lot($north)['rates']['Motorcycle']['capacity'] === 8 && find_lot($north)['total_spaces'] === 48);
unset($data['rates']['Motorcycle']); update_lot($north, $data);
check('owner removes motorcycles when none are parked', !isset(find_lot($north)['rates']['Motorcycle']) && find_lot($north)['total_spaces'] === 40);

echo "-- Concurrency (separate processes)\n";
function race(array $jobs): array {
    $start = microtime(true) + 1.5; $procs = [];
    foreach ($jobs as $j) { $procs[] = [proc_open(array_merge([PHP_BINARY, __DIR__ . '/entry_worker.php'], array_map('strval', $j), [(string)$start]), [1 => ['pipe', 'w']], $pipes), $pipes[1]]; }
    return array_map(static function ($p) { $o = stream_get_contents($p[1]); proc_close($p[0]); return trim($o); }, $procs);
}
$free = find_lot($central)['rates']['Car']['available']; $jobs = [];
for ($i = 0; $i < 12; $i++) { $jobs[] = ['in', $central, $guard['id'], "RACE $i"]; }
$r = race($jobs);
check("12 entries for $free spaces: exactly $free accepted (" . implode(',', $r) . ')', count(array_keys($r, 'OK')) === $free && count(array_keys($r, 'REFUSED')) === 12 - $free);
check('car spaces equal capacity, never above', active_count($central, 'Car') === 10);
$m = record_entry($central, $guard, 'MOTO 1', 'Motorcycle');
check('cars full, motorcycles still enter their own spaces', $m['vehicle_type'] === 'Motorcycle');
refuses('cars full: another car refused', fn() => record_entry($central, $guard, 'CAR 99'));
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
refuses('another owner\'s email cannot become a guard', fn() => assign_guard($north, $owner, split_name(''), 'owner2@parkwise.test', '', 'a', 'b'));
$temp = assign_guard($north, $owner, split_name('New Guard'), 'newguard@parkwise.test', '', 'Gate 2', 'Night');
$ng = db_one("SELECT * FROM users WHERE email = 'newguard@parkwise.test'");
check('new guard account with forced password change', password_verify((string)$temp, $ng['password_hash']) && (int)$ng['must_change_password'] === 1 && user_roles((int)$ng['id']) === ['guard']);
refuses('owner cannot open another owner\'s business', fn() => owned_lot($river, (int)$owner['id']));

echo "-- Reviews (no account: receipt number and plate number of a paid visit)\n";
$visit = db_one("SELECT * FROM parking_sessions WHERE plate_key = 'ABC1234' AND lot_id = ? AND is_paid = 1", [$north]);
$rcpt = $visit['receipt_no'];
db_run("DELETE FROM login_attempts WHERE email LIKE '#%'");
save_receipt_review(find_lot($north), strtolower(" $rcpt "), 'abc-1234', '', 4, 'Quick and well lit.');
save_receipt_review(find_lot($north), $rcpt, 'ABC 1234', 'Jordan', 5, 'Even better this time.');
check('one review per paid visit, updated in place; receipt and plate formatting ignored', (int)db_value('SELECT COUNT(*) FROM reviews WHERE session_id = ?', [$visit['id']]) === 1
    && find_lot($north)['rating'] === 5.0 && db_value('SELECT reviewer_name FROM reviews WHERE session_id = ?', [$visit['id']]) === 'Jordan');
refuses('wrong plate for the receipt', fn() => save_receipt_review(find_lot($north), $rcpt, 'XYZ 999', '', 5, 'Fake review'));
refuses('receipt from another business', fn() => save_receipt_review(find_lot($river), $rcpt, 'ABC 1234', '', 5, 'Wrong place'));
$unpaid = db_one("SELECT * FROM parking_sessions WHERE lot_id = ? AND status = 'Completed' AND is_paid = 0 LIMIT 1", [$north]);
refuses('unpaid visit has no receipt to review', fn() => save_receipt_review(find_lot($north), (string)($unpaid['receipt_no'] ?? ''), $unpaid['plate_number'], '', 5, 'No receipt'));
refuses('rating out of range', fn() => save_receipt_review(find_lot($north), $rcpt, 'ABC 1234', '', 9, 'Great place'));
save_receipt_review(find_lot($north), $rcpt, 'ABC 1234', '', 4, 'Dry even in heavy rain.', ['rates' => 3, 'security' => 5, 'space' => null, 'flooding' => 5]);
$rv = db_one('SELECT * FROM reviews WHERE session_id = ?', [$visit['id']]);
check('category scores saved; unrated stays empty; no name posts as Verified driver', (int)$rv['rating_rates'] === 3 && (int)$rv['rating_security'] === 5
    && $rv['rating_space'] === null && (int)$rv['rating_flooding'] === 5 && $rv['reviewer_name'] === 'Verified driver');
refuses('category score out of range', fn() => save_receipt_review(find_lot($north), $rcpt, 'ABC 1234', '', 4, 'Great place', ['flooding' => 6]));
db_run("DELETE FROM login_attempts WHERE email LIKE '#%'");
for ($i = 0; $i < REVIEW_MAX_FAILED; $i++) {
    try { save_receipt_review(find_lot($north), "PW-GUESS-$i", 'ABC 1234', '', 5, 'Guessing receipts'); } catch (UserError) {}
}
refuses('after 10 wrong receipts, even the right one is blocked for 15 minutes', fn() => save_receipt_review(find_lot($north), $rcpt, 'ABC 1234', '', 5, 'Now correct'));
check('receipt guessing does not lock anyone out of signing in', (int)db_value("SELECT COUNT(*) FROM login_attempts WHERE email NOT LIKE '#%'") === 0);
db_run("DELETE FROM login_attempts WHERE email LIKE '#%'");
check('receipt lookup needs the matching plate', find_paid_visit($rcpt, 'ABC 1234') !== null && find_paid_visit($rcpt, 'ABC 1235') === null && find_paid_visit('', '') === null);
$sum = rating_breakdown(lot_reviews($north));
check('summary averages each category from the reviews that rated it', $sum['categories']['flooding']['average'] === 5.0 && $sum['categories']['space']['count'] === 0 && $sum['categories']['space']['average'] === null);

echo "-- Customer accounts (optional; a plate joins an account only with a receipt)\n";
db_run("DELETE FROM login_attempts WHERE email LIKE '#%'");
$cust = $user('customer');
check('demo customer holds ABC 1234 and sees its receipt visit', customer_visit((int)$cust['id'], (int)$visit['id']) !== null && count(customer_vehicles((int)$cust['id'])) === 1);
$newCustomer = static function (string $name, string $email): array { $id = create_user(split_name($name), $email, '', 'Parkwise123', ['customer']); return db_one('SELECT * FROM users WHERE id = ?', [$id]); };
$c2 = $newCustomer('Lee Tan', 'lee@parkwise.test');
$c3 = $newCustomer('Kim Reyes', 'kim@parkwise.test');
refuses('a wrong receipt cannot add a plate', fn() => add_customer_vehicle($c2, 'NEW 777', 'PW-20260101-000001-AAAA'));
check('the failed try counts against the guessing limit', (int)db_value("SELECT COUNT(*) FROM login_attempts WHERE email = '#vehicle'") === 1);
refuses('a plate on another account does not move with the same receipt', fn() => add_customer_vehicle($c2, 'ABC 1234', $rcpt));
$paidVisit = static function (string $plate, string $back) use ($north, $guard): array {
    $s = record_entry($north, $guard, $plate);
    db_run("UPDATE parking_sessions SET time_in = NOW() - INTERVAL $back WHERE id = ?", [$s['id']]);
    return record_exit((int)$s['id'], $north, $guard, true);
};
$old = $paidVisit('NEW 777', '3 DAY');
$proof = $paidVisit('NEW 777', '2 HOUR');
$v2 = add_customer_vehicle($c2, ' new-777 ', strtolower($proof['receipt_no']), 'Honda City', 'Gray');
check('vehicle added with a receipt: type from the visit, first vehicle is the default', $v2['plate_number'] === 'NEW 777' && $v2['vehicle_type'] === 'Car' && (int)$v2['is_default'] === 1);
check('history starts at the receipt visit, not before', customer_visit((int)$c2['id'], (int)$proof['id']) !== null && customer_visit((int)$c2['id'], (int)$old['id']) === null);
refuses('the same plate twice on one account', fn() => add_customer_vehicle($c2, 'NEW 777', $proof['receipt_no']));
$alerts = static fn(array $u, string $title) => (int)db_value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND category = 'parking' AND title = ?", [$u['id'], $title]);
$third = record_entry($north, $guard, 'NEW 777');
$third = record_exit((int)$third['id'], $north, $guard, true);
check('entry and exit alerts go to the account holding the plate', $alerts($c2, 'Vehicle entry recorded') === 1 && $alerts($c2, 'Vehicle exit recorded') === 1);
check('no alerts for visits of other plates', $alerts($c3, 'Vehicle entry recorded') === 0);
$v3 = add_customer_vehicle($c3, 'NEW 777', $third['receipt_no']);
check('a newer receipt moves the plate; the previous account is told', !customer_vehicles((int)$c2['id'])
    && (int)db_value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title = 'NEW 777 was moved to another account'", [$c2['id']]) === 1);
check('the new holder sees visits from their receipt on, not the previous holder\'s', customer_visit((int)$c3['id'], (int)$third['id']) !== null && customer_visit((int)$c3['id'], (int)$proof['id']) === null
    && customer_visit((int)$c2['id'], (int)$proof['id']) === null);
refuses('an older receipt cannot take the plate back', fn() => add_customer_vehicle($c2, 'NEW 777', $proof['receipt_no']));
save_customer_review(find_lot($north), $c3, (int)$third['id'], 5, 'Smooth exit and a fair rate.', ['security' => 4]);
$rv = db_one('SELECT * FROM reviews WHERE session_id = ?', [$third['id']]);
check('customer reviews a visit from history without the receipt; shown as first name and initial', (int)$rv['user_id'] === (int)$c3['id'] && $rv['reviewer_name'] === 'Kim R.' && (int)$rv['rating_security'] === 4);
check('a reviewed visit leaves the to-review list', !in_array((int)$third['id'], array_map('intval', array_column(customer_unreviewed_visits((int)$c3['id']), 'id')), true));
refuses('customer cannot review a visit outside their history', fn() => save_customer_review(find_lot($north), $c3, (int)$proof['id'], 5, 'Not my visit'));
refuses('customer cannot review a visit at another business', fn() => save_customer_review(find_lot($river), $c3, (int)$third['id'], 5, 'Wrong place'));
save_receipt_review(find_lot($north), $third['receipt_no'], 'NEW 777', 'Kim', 4, 'Updated with the receipt.');
$rv = db_one('SELECT * FROM reviews WHERE session_id = ?', [$third['id']]);
check('a later receipt review updates the same review and keeps it on the account', (int)db_value('SELECT COUNT(*) FROM reviews WHERE session_id = ?', [$third['id']]) === 1
    && (int)$rv['user_id'] === (int)$c3['id'] && (int)$rv['rating'] === 4);
set_favorite((int)$c3['id'], $north, true);
set_favorite((int)$c3['id'], $north, true);
check('saving twice keeps one saved business', favorite_ids((int)$c3['id']) === [$north]);
refuses('a business hidden from drivers cannot be saved', fn() => set_favorite((int)$c3['id'], $harbor, true));
check('browser-saved parking joins the account; unknown and hidden businesses are skipped',
    import_favorites((int)$c3['id'], [$river, $harbor, 99999, 'x', $north]) === [$north, $river]);
set_favorite((int)$c3['id'], $north, false);
check('removing a saved business', favorite_ids((int)$c3['id']) === [$river]);
remove_vehicle_row($v3);
check('removing a vehicle removes its visits from history', customer_visit((int)$c3['id'], (int)$third['id']) === null);
db_run("DELETE FROM login_attempts WHERE email LIKE '#%'");
for ($i = 0; $i < REVIEW_MAX_FAILED; $i++) {
    try { add_customer_vehicle($c2, 'NEW 777', "PW-GUESS-$i"); } catch (UserError) {}
}
refuses('after 10 wrong receipts, adding a vehicle is blocked for 15 minutes', fn() => add_customer_vehicle($c2, 'NEW 777', $third['receipt_no']));
db_run("DELETE FROM login_attempts WHERE email LIKE '#%'");

echo "-- Totals\n";
$t = owner_totals((int)$owner['id']); $sum = ['occupied' => 0, 'capacity' => 0, 'entries_today' => 0, 'exits_today' => 0, 'fees_today' => 0.0];
foreach (find_lots('l.owner_id = ?', [$owner['id']]) as $l) { $d = lot_today($l['id']); $sum['occupied'] += $l['occupied']; $sum['capacity'] += $l['total_spaces']; $sum['entries_today'] += $d['entries']; $sum['exits_today'] += $d['exits']; $sum['fees_today'] += $d['fees']; }
foreach ($sum as $k => $v) { check("combined $k equals the sum of businesses ($v)", abs($t[$k] - $v) < 0.001); }
$raw = (float)db_value("SELECT SUM(total_amount) FROM parking_sessions WHERE lot_id = ? AND status = 'Completed' AND time_out >= CURDATE() - INTERVAL 13 DAY", [$north]);
check('daily revenue adds up to raw records', abs(array_sum(array_column(daily_activity($north, date('Y-m-d', strtotime('-13 days')), date('Y-m-d')), 'fees')) - $raw) < 0.001);

echo "-- Integrity\n";
check('no vehicle type above its capacity', !db_all("SELECT r.lot_id FROM lot_rates r WHERE (SELECT COUNT(*) FROM parking_sessions s WHERE s.lot_id = r.lot_id AND s.status = 'Active' AND s.vehicle_type = r.vehicle_type) > r.capacity"));
foreach (['session' => 'INSERT INTO parking_sessions (lot_id, plate_number, plate_key, time_in, recorded_by, hourly_rate) VALUES (99999, "a", "a", NOW(), "a", 1)', 'assignment' => 'INSERT INTO guard_assignments (guard_id, lot_id) VALUES (99999, 1)', 'owner delete' => "DELETE FROM users WHERE id = {$owner['id']}"] as $k => $sql) { try { db_run($sql); check("foreign key: $k", false); } catch (PDOException) { check("foreign key: $k", true); } }
try { db_run("INSERT INTO vehicles (user_id, plate_number, plate_key, verified_from) VALUES (?, 'ABC 1234', 'ABC1234', NOW())", [$c2['id']]); check('database keeps each plate on one account', false); } catch (PDOException) { check('database keeps each plate on one account', true); }
$deleted = null;
try {
    db_transaction(function () use ($c3, $third, &$deleted): void {
        db_run('DELETE FROM users WHERE id = ?', [$c3['id']]);
        $deleted = !db_value('SELECT 1 FROM favorites WHERE user_id = ?', [$c3['id']])
            && db_value('SELECT 1 FROM reviews WHERE session_id = ? AND user_id IS NULL', [$third['id']]);
        throw new RuntimeException('roll back');
    });
} catch (RuntimeException) {}
check('deleting a customer removes their saved parking and keeps their reviews', (bool)$deleted);
check('no reservation or parking_spaces table', !db_all("SHOW TABLES LIKE '%space%'") && !db_all("SHOW TABLES LIKE '%reserv%'") && !db_all("SHOW TABLES LIKE '%book%'"));
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
