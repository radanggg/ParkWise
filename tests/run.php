<?php
declare(strict_types=1);
// Domain and concurrency tests. Run them with php bin/run-tests.php, which makes a throwaway _test database with fresh demo data:
//   php bin/run-tests.php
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
$p = record_entry($north, $guard, 'PAY 001');
db_run('UPDATE parking_sessions SET time_in = NOW() - INTERVAL 150 MINUTE WHERE id = ?', [$p['id']]);
refuses('cash less than the fee is refused', fn() => record_exit((int)$p['id'], $north, $guard, true, ['method' => 'Cash', 'received' => '10']));
check('... and the vehicle stays parked', find_session((int)$p['id'])['status'] === 'Active');
$x = record_exit((int)$p['id'], $north, $guard, true, ['method' => 'Cash', 'received' => '100']);
check('cash keeps the amount received, so the change shows (100 for 75)', $x['is_paid'] && $x['payment_method'] === 'Cash' && (float)$x['amount_received'] === 100.0 && (float)$x['total_amount'] === 75.0);
$p = record_entry($north, $guard, 'PAY 002');
record_exit((int)$p['id'], $north, $guard, false);
$x = confirm_payment((int)$p['id'], $north, $guard, ['method' => 'GCash']);
check('a later GCash payment records the fee as received', $x['payment_method'] === 'GCash' && (float)$x['amount_received'] === (float)$x['total_amount']);
refuses('an unknown payment method', fn() => checked_payment(['method' => 'Card'], 10.0));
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
$sh = static fn(array $days, string $start, string $end): array => ['days' => $days, 'start' => $start, 'end' => $end];
$back = assign_guard($central, $owner, split_name('Chris Reyes'), '0917 444 5566', 'Main entrance', $sh(['Thu', 'Fri'], '17:00', '21:00'), '1234');
check('same name and contact number: the existing guard is added back', $back['existing'] && $back['guard_id'] === (int)$guard['id'] && count(guard_lots((int)$guard['id'])) === $was);
$lara = assign_guard($north, $owner, split_name('Lara Cruz'), '0918 555 0000', 'Gate 2', $sh(WEEK_DAYS, '22:00', '06:00'), '1234');
$ng = db_one('SELECT * FROM users WHERE id = ?', [$lara['guard_id']]);
check('new guard added by name only: no email, no password to change', !$lara['existing'] && $ng['email'] === null && (int)$ng['must_change_password'] === 0 && user_roles((int)$ng['id']) === ['guard']);
$again = assign_guard($river, $owner2, split_name('Lara Cruz'), '+63 918 555 0000', 'Main entrance', $sh(['Mon', 'Tue', 'Wed', 'Thu', 'Fri'], '08:00', '16:00'), '1234');
check('another owner adding the same name and number gets the same person', $again['existing'] && $again['guard_id'] === $lara['guard_id']
    && count(array_unique(array_column(guard_lots($lara['guard_id']), 'owner_id'))) === 2);
refuses('already a guard at this business', fn() => assign_guard($north, $owner, split_name('Lara Cruz'), '0918 555 0000', 'a', $sh(['Mon'], '08:00', '09:00'), '1234'));
refuses('two guards with the same name at one business', fn() => assign_guard($north, $owner, split_name('lara  cruz'), '0999 111 2222', 'a', $sh(['Mon'], '08:00', '09:00'), '1234'));
check('the same name at another business is fine', !assign_guard($central, $owner, split_name('Lara Cruz'), '0999 111 2222', 'a', $sh(['Mon'], '08:00', '12:00'), '1234')['existing']);

echo "-- Guard shifts (days and hours, never two places at once)\n";
check('shift labels', shift_label($sh(['Mon', 'Tue', 'Wed', 'Thu', 'Fri'], '08:00', '16:00')) === 'Mon–Fri · 8:00 AM – 4:00 PM'
    && shift_label($sh(WEEK_DAYS, '22:00', '06:00')) === 'Every day · 10:00 PM – 6:00 AM' && shift_label($sh(['Mon', 'Wed', 'Sat', 'Sun'], '07:30', '12:00')) === 'Mon, Wed, Sat, Sun · 7:30 AM – 12:00 PM');
check('a night shift runs into the next morning', shifts_overlap($sh(['Mon'], '22:00', '06:00'), $sh(['Tue'], '05:00', '07:00')) && !shifts_overlap($sh(['Mon'], '22:00', '06:00'), $sh(['Tue'], '06:00', '08:00')));
check('Sunday night runs into Monday', shifts_overlap($sh(['Sun'], '23:00', '02:00'), $sh(['Mon'], '01:00', '03:00')));
check('back-to-back shifts do not overlap', !shifts_overlap($sh(['Mon'], '06:00', '14:00'), $sh(['Mon'], '14:00', '22:00')));
refuses('a guard cannot work two businesses at once', fn() => assign_guard($harbor, $owner, split_name('Lara Cruz'), '0918 555 0000', 'Main entrance', $sh(['Tue'], '05:00', '07:00'), '1234'));
refuses('two guards cannot cover one entrance at the same time', fn() => assign_guard($north, $owner, split_name('Mia Tan'), '0917 000 1111', 'Gate 2', $sh(['Mon'], '23:00', '01:00'), '1234'));
check('another entrance at the same time is fine', !assign_guard($north, $owner, split_name('Mia Tan'), '0917 000 1111', 'Back gate', $sh(['Mon'], '23:00', '01:00'), '1234')['existing']);
echo "-- Guard duty (entrance, exit or both at one post)\n";
$inG = assign_guard($north, $owner, split_name('Noel Ramos'), '0917 101 0001', 'East Wing', $sh(['Mon'], '08:00', '12:00'), '1234', 'Entrance');
$outG = assign_guard($north, $owner, split_name('Ivy Sy'), '0917 101 0002', 'East Wing', $sh(['Mon'], '08:00', '12:00'), '1234', 'Exit');
check('an entrance guard and an exit guard share one post at the same time', !$inG['existing'] && !$outG['existing']
    && db_value('SELECT duty FROM guard_assignments WHERE guard_id = ? AND lot_id = ?', [$outG['guard_id'], $north]) === 'Exit');
refuses('a guard on both sides conflicts with either', fn() => assign_guard($north, $owner, split_name('Rex Uy'), '0917 101 0003', 'East Wing', $sh(['Mon'], '09:00', '10:00'), '1234'));
refuses('two entrance guards cannot share one post at the same time', fn() => assign_guard($north, $owner, split_name('Ana Go'), '0917 101 0004', 'East Wing', $sh(['Mon'], '11:00', '13:00'), '1234', 'Entrance'));
refuses('an unknown duty', fn() => assign_guard($north, $owner, split_name('Ana Go'), '0917 101 0004', 'West Wing', $sh(['Mon'], '11:00', '13:00'), '1234', 'Gate'));
$inUser = db_one('SELECT * FROM users WHERE id = ?', [$inG['guard_id']]);
$outUser = db_one('SELECT * FROM users WHERE id = ?', [$outG['guard_id']]);
refuses('an exit guard cannot let a vehicle in', fn() => record_entry($north, $outUser, 'DTY 001'));
$dutyIn = record_entry($north, $inUser, 'DTY 001');
refuses('an entrance guard cannot record an exit', fn() => record_exit((int)$dutyIn['id'], $north, $inUser, true, ['method' => 'Cash', 'received' => 1000]));
$dutyOut = record_exit((int)$dutyIn['id'], $north, $outUser, false);
check('the exit guard records the exit', $dutyOut['status'] === 'Completed');
refuses('an entrance guard cannot take the payment at the exit', fn() => confirm_payment((int)$dutyIn['id'], $north, $inUser, ['method' => 'GCash']));
confirm_payment((int)$dutyIn['id'], $north, $outUser, ['method' => 'GCash']);
check('duty labels', GUARD_DUTIES['Both'] === 'Entrance and Exit' && duty_covers('Both', 'Exit') && !duty_covers('Entrance', 'Exit'));
$la = (int)db_value('SELECT id FROM guard_assignments WHERE guard_id = ? AND lot_id = ?', [$lara['guard_id'], $north]);
refuses('changing a shift onto another business\'s time', fn() => update_assignment($la, $north, 'Gate 2', $sh(['Mon'], '09:00', '10:00'), $owner));
update_assignment($la, $north, 'Gate 2', $sh(['Sat', 'Sun'], '22:00', '06:00'), $owner);
check('shift changed', shift_label(assignment_shift(db_one('SELECT * FROM guard_assignments WHERE id = ?', [$la]))) === 'Sat, Sun · 10:00 PM – 6:00 AM');
set_assignment_status($la, $north, 'Suspended', $owner, date('Y-m-d H:i:s', time() - 60));
check('suspended for a time: no sign-in until it ends', find_gate_guard($north, 'Lara Cruz') === null);
check('a suspension that has run its time ends by itself', release_due_suspensions() >= 1 && find_gate_guard($north, 'Lara Cruz') !== null
    && db_value('SELECT suspended_until FROM guard_assignments WHERE id = ?', [$la]) === null);

echo "-- Guard sign-in at the gate (business and name)\n";
check('name typed in any case and spacing finds the guard', (int)(find_gate_guard($north, '  lara   CRUZ. ')['id'] ?? 0) === $lara['guard_id']);
check('a guard who also has an email account signs in by name too', (int)(find_gate_guard($north, 'Chris Reyes')['id'] ?? 0) === (int)$guard['id']);
check('unknown name: no sign-in', find_gate_guard($north, 'Nobody Here') === null);
check('a guard of another business cannot sign in here', find_gate_guard($harbor, 'Lara Cruz') === null);
$la = (int)db_value('SELECT id FROM guard_assignments WHERE guard_id = ? AND lot_id = ?', [$lara['guard_id'], $north]);
set_assignment_status($la, $north, 'Suspended', $owner);
check('suspended at this business: no sign-in there', find_gate_guard($north, 'Lara Cruz') === null && find_gate_guard($river, 'Lara Cruz') !== null);
set_assignment_status($la, $north, 'Active', $owner);
check('an empty name never matches', find_gate_guard($north, ' ') === null);

echo "-- Gate PIN and shift window\n";
$mon = static fn(string $hm): int => strtotime("monday this week $hm");
$day = $sh(['Mon'], '08:00', '16:00');
check('on shift inside the hours', on_shift($day, 0, 0, $mon('10:00')) && !on_shift($day, 0, 0, $mon('16:00')));
check('the gate opens 30 minutes early and closes 15 minutes late', !on_shift($day, 0, 0, $mon('07:40')) && on_shift($day, 30, 0, $mon('07:40'))
    && on_shift($day, 0, 15, $mon('16:10')) && !on_shift($day, 30, 15, $mon('16:20')));
check('a Sunday night shift runs into Monday morning', on_shift($sh(['Sun'], '22:00', '06:00'), 0, 0, $mon('03:00')) && !on_shift($sh(['Sun'], '22:00', '06:00'), 0, 0, $mon('07:00')));
// Lara at North: on shift all day today, so only the PIN decides
db_run("UPDATE guard_assignments SET shift_days = ?, shift_start = '00:00', shift_end = '00:00' WHERE id = ?", [implode(',', WEEK_DAYS), $la]);
$gate = static function (string $name, string $pin) use ($north): string { try { gate_sign_in($north, $name, $pin); return 'OK'; } catch (UserError $ex) { return $ex->getCode() === GATE_WRONG ? 'WRONG' : 'REFUSED'; } };
check('name and the right PIN sign in', $gate('Lara Cruz', '1234') === 'OK' && db_value('SELECT last_login_at FROM users WHERE id = ?', [$lara['guard_id']]) !== null);
check('a wrong PIN, or a name that is not a guard here, is the same "wrong" answer', $gate('Lara Cruz', '9999') === 'WRONG' && $gate('Nobody Here', '1234') === 'WRONG');
for ($i = 0; $i < GATE_PIN_MAX_FAILED; $i++) { $gate('Lara Cruz', '0000'); }
check('five wrong PINs lock the guard, even with the right PIN', $gate('Lara Cruz', '1234') === 'REFUSED' && db_value('SELECT pin_locked_until FROM guard_assignments WHERE id = ?', [$la]) !== null);
set_gate_pin($la, $north, '5678', $owner);
check('a new PIN from the owner unlocks, and the old PIN stops working', $gate('Lara Cruz', '1234') === 'WRONG' && $gate('Lara Cruz', '5678') === 'OK');
refuses('a PIN must be 4 to 6 digits', fn() => set_gate_pin($la, $north, '12a4', $owner));
db_run('UPDATE guard_assignments SET gate_pin = NULL WHERE id = ?', [$la]);
check('no PIN set yet: no sign-in', $gate('Lara Cruz', '') === 'REFUSED');
set_gate_pin($la, $north, '1234', $owner);
db_run('UPDATE guard_assignments SET shift_start = ?, shift_end = ? WHERE id = ?', [date('H:i', time() + 3 * 3600), date('H:i', time() + 4 * 3600), $la]);
check('outside the shift: the right PIN is refused', $gate('Lara Cruz', '1234') === 'REFUSED');
db_run('UPDATE guard_assignments SET last_active_at = NOW() WHERE id = ?', [$la]);
check('off shift is not on duty, even while signed in', !in_array($la, array_column(guards_on_duty([$north]), 'id')));
db_run("UPDATE guard_assignments SET shift_start = '00:00', shift_end = '00:00' WHERE id = ?", [$la]);
check('on shift and signed in is on duty', in_array($la, array_column(guards_on_duty([$north]), 'id')));
db_run('UPDATE guard_assignments SET last_active_at = NULL, shift_days = ?, shift_start = ?, shift_end = ? WHERE id = ?', ['Sat,Sun', '22:00', '06:00', $la]);

echo "-- Business documents\n";
check('a new business starts without documents: all ' . count(LOT_DOCUMENTS) . ' to upload', lot_documents_to_fix(create_lot((int)$owner['id'], ['name' => 'Doc Test Lot', 'area_id' => (int)db_value('SELECT id FROM areas LIMIT 1'),
    'lot_type' => 'Parking Lot', 'address' => 'Test Street', 'latitude' => null, 'longitude' => null, 'description' => null, 'contact_phone' => null, 'grace_minutes' => 0,
    'reservation_grace' => 10, 'reservation_fee' => '0', 'entrances' => 'Main entrance', 'is_24h' => 1, 'opens_at' => null, 'closes_at' => null, 'open_days' => implode(',', WEEK_DAYS), 'is_closed' => 0,
    'rates' => ['Car' => ['capacity' => 5, 'initial_fee' => 20, 'initial_hours' => 1, 'hourly_rate' => 20, 'daily_max' => null]], 'amenities' => []])) === count(LOT_DOCUMENTS));
check('documents waiting for review: not ready to approve', !lot_documents_ready($harbor) && lot_document_state($harbor) === ['fix' => 0, 'pending' => count(LOT_DOCUMENTS), 'verified' => 0]);
db_run("UPDATE lot_documents SET status = 'rejected', reject_reason = 'Blurred' WHERE lot_id = ? AND doc_type = 'Tax Declaration'", [$harbor]);
check('a rejected document must be uploaded again', lot_documents_to_fix($harbor) === 1 && !lot_documents_ready($harbor));
db_run("UPDATE lot_documents SET status = 'verified' WHERE lot_id = ?", [$harbor]);
check('every document verified: ready to approve', lot_documents_ready($harbor) && lot_documents_to_fix($harbor) === 0);
db_run("UPDATE lot_documents SET status = 'pending' WHERE lot_id = ?", [$harbor]);
check('the five business documents, each with its own upload field', count(LOT_DOCUMENTS) === 5 && count(array_unique(array_map('lot_document_field', array_keys(LOT_DOCUMENTS)))) === 5
    && lot_document_field("Barangay Clearance or Mayor's Permit") === 'lotdoc_barangay_clearance_or_mayor_s_permit');
db_run("DELETE FROM lot_documents WHERE lot_id = ? AND doc_type = 'Fire Safety Inspection Certificate'", [$harbor]);
check('a business missing its FSIC cannot be approved', !lot_documents_ready($harbor) && lot_documents_to_fix($harbor) === 1);
echo "-- Identity photos (camera or upload, front and back)\n";
$_FILES = [];
$_POST = ['license_no' => 'N01-23-456789'];
$idErr = identity_errors();
check('sign-up needs the driver\'s license only, front and back: no second ID', count(IDENTITY_FILES) === 2
    && array_keys($idErr) === ['license_file', 'license_file_back']
    && str_contains($idErr['license_file_back'], "back of your driver's license") && str_contains($idErr['license_file'], 'Take or upload'));
check('identity photos arrive as JPEG (camera, or an upload re-encoded in the browser), never PDF or PNG', IDENTITY_TYPES === ['image/jpeg' => 'jpg'] && isset(DOCUMENT_TYPES['application/pdf']));
$camUser = create_user(split_name('Cam Tester'), 'cam.tester@example.com', '', 'Parkwise123', ['customer']);
save_identity($camUser, ['license' => ['path' => 't-lic.jpg'], 'license_back' => ['path' => 't-lic-back.jpg']]);
$camRow = db_one('SELECT id_type, id_file, license_file, license_file_back, id_status FROM users WHERE id = ?', [$camUser]);
check('both license photos are saved, the license is the valid ID, and they wait for the check', $camRow === ['id_type' => "Driver's License", 'id_file' => null, 'license_file' => 't-lic.jpg', 'license_file_back' => 't-lic-back.jpg', 'id_status' => 'pending']);
save_identity($camUser, ['license_back' => ['path' => 't-lic-back2.jpg']]);
$camRow = db_one('SELECT license_file, license_file_back FROM users WHERE id = ?', [$camUser]);
check('retaking one photo keeps the other', $camRow['license_file_back'] === 't-lic-back2.jpg' && $camRow['license_file'] === 't-lic.jpg');
db_run('DELETE FROM users WHERE id = ?', [$camUser]);
$_POST = [];
echo "-- Owner applications (no new ID: the sign-up ID is checked)\n";
$applicant = static fn(string $status) => ['id_status' => $status];
check('only a verified sign-up ID allows owner approval', owner_identity_problem($applicant('verified')) === null
    && owner_identity_problem($applicant('pending')) !== null && owner_identity_problem($applicant('rejected')) !== null && owner_identity_problem($applicant('none')) !== null);
check('an application needs only a valid contact number', application_errors('0917 123 4567') === [] && isset(application_errors('call me')['phone']));
refuses('owner cannot open another owner\'s business', fn() => owned_lot($river, (int)$owner['id']));

echo "-- Email codes (sign-up confirmation, password reset)\n";
if (mail_configured()) {
    echo "skip: email is set up, so these tests would send real email\n";
} else {
    $code = issue_code('Code.Test@Example.com', 'reset');
    check('a 6-digit code is made', (bool)preg_match('/^\d{6}$/', (string)$code));
    refuses('a second code within a minute is refused', fn() => issue_code('code.test@example.com', 'reset'));
    $wrong = $code === '000000' ? '111111' : '000000';
    check('a wrong code fails', !check_code('code.test@example.com', 'reset', $wrong));
    check('the right code works, with spaces typed in it', check_code('code.test@example.com', 'reset', substr($code, 0, 3) . ' ' . substr($code, 3)));
    refuses('a used code cannot be used again', fn() => check_code('code.test@example.com', 'reset', $code));
    db_run("UPDATE email_codes SET created_at = NOW() - INTERVAL 2 MINUTE WHERE email = 'code.test@example.com'");
    $code2 = issue_code('code.test@example.com', 'reset');
    for ($i = 0; $i < CODE_MAX_TRIES; $i++) { check_code('code.test@example.com', 'reset', $code2 === '000000' ? '111111' : '000000'); }
    refuses('after 5 wrong tries the code stops working', fn() => check_code('code.test@example.com', 'reset', $code2));
    check('codes are stored only as a hash', !db_value('SELECT 1 FROM email_codes WHERE code_hash = ?', [$code2]));
}
$pending = create_user(split_name('New Signup'), 'new.signup@example.com', '0917 000 0000', 'Parkwise123', ['customer'], false, true, false);
check('a sign-up account starts with its email unconfirmed', db_value('SELECT email_verified_at FROM users WHERE id = ?', [$pending]) === null);
check('accounts made by ParkWise start confirmed', db_value("SELECT email_verified_at FROM users WHERE email = 'owner@parkwise.test'") !== null);

echo "-- Reviews (no account: receipt number and plate number of a paid visit)\n";
$visit = db_one("SELECT * FROM parking_sessions WHERE plate_key = 'ABC1234' AND lot_id = ? AND is_paid = 1", [$north]);
$rcpt = $visit['receipt_no'];
db_run('DELETE FROM reviews WHERE lot_id = ?', [$north]); // start from no reviews: the demo data has some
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
refuses('a wrong receipt cannot add a plate', fn() => add_customer_vehicle($c2, 'NEW 777', 'PW-20260101-000001-AAAA', '', 'White'));
check('the failed try counts against the guessing limit', (int)db_value("SELECT COUNT(*) FROM login_attempts WHERE email = '#vehicle'") === 1);
refuses('a plate on another account does not move with the same receipt', fn() => add_customer_vehicle($c2, 'ABC 1234', $rcpt, '', 'White'));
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
refuses('the same plate twice on one account', fn() => add_customer_vehicle($c2, 'NEW 777', $proof['receipt_no'], '', 'White'));
$alerts = static fn(array $u, string $title) => (int)db_value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND category = 'parking' AND title = ?", [$u['id'], $title]);
$third = record_entry($north, $guard, 'NEW 777');
$third = record_exit((int)$third['id'], $north, $guard, true);
check('entry and exit alerts go to the account holding the plate', $alerts($c2, 'Vehicle entry recorded') === 1 && $alerts($c2, 'Vehicle exit recorded') === 1);
check('no alerts for visits of other plates', $alerts($c3, 'Vehicle entry recorded') === 0);
$v3 = add_customer_vehicle($c3, 'NEW 777', $third['receipt_no'], '', 'White');
check('a newer receipt moves the plate; the previous account is told', !customer_vehicles((int)$c2['id'])
    && (int)db_value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title = 'NEW 777 was moved to another account'", [$c2['id']]) === 1);
check('the new holder sees visits from their receipt on, not the previous holder\'s', customer_visit((int)$c3['id'], (int)$third['id']) !== null && customer_visit((int)$c3['id'], (int)$proof['id']) === null
    && customer_visit((int)$c2['id'], (int)$proof['id']) === null);
refuses('an older receipt cannot take the plate back', fn() => add_customer_vehicle($c2, 'NEW 777', $proof['receipt_no'], '', 'White'));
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
    try { add_customer_vehicle($c2, 'NEW 777', "PW-GUESS-$i", '', 'White'); } catch (UserError) {}
}
refuses('after 10 wrong receipts, adding a vehicle is blocked for 15 minutes', fn() => add_customer_vehicle($c2, 'NEW 777', $third['receipt_no'], '', 'White'));
db_run("DELETE FROM login_attempts WHERE email LIKE '#%'");
// Vehicles registered with their OR/CR wait for the Super Admin. The file paths are made up: nothing is written to disk.
$orcr = ['orcr' => ['path' => 'test-missing-orcr.png']];
refuses('a vehicle needs its color', fn() => add_customer_vehicle($c2, 'NEW 777', $third['receipt_no']));
refuses('an OR/CR registration needs its color', fn() => register_customer_vehicle($c2, 'ORC 101', 'Car', '', ' ', $orcr));
refuses('an OR/CR registration cannot take a plate verified on another account', fn() => register_customer_vehicle($c2, 'ABC 1234', 'Car', '', 'Red', $orcr));
$rv1 = register_customer_vehicle($c2, 'orc 101', 'Car', 'Toyota Vios', 'Red', $orcr);
check('an OR/CR registration waits for the check and is not usable yet', $rv1['status'] === 'pending' && $rv1['proof'] === 'orcr'
    && !in_array((int)$rv1['id'], array_map('intval', array_column(customer_vehicles((int)$c2['id']), 'id')), true)
    && in_array((int)$rv1['id'], array_map('intval', array_column(customer_vehicles((int)$c2['id'], false), 'id')), true));
refuses('the same plate cannot be sent twice while waiting', fn() => register_customer_vehicle($c2, 'ORC 101', 'Car', '', 'Red', $orcr));
refuses('a rejection needs a reason', fn() => decide_vehicle($owner, (int)$rv1['id'], false, 'no'));
decide_vehicle($owner, (int)$rv1['id'], false, 'The OR/CR photo is blurry.');
check('a rejected vehicle keeps the reason and the customer is told', db_value('SELECT review_note FROM vehicles WHERE id = ?', [$rv1['id']]) === 'The OR/CR photo is blurry.'
    && (int)db_value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title = 'Please check ORC 101 again'", [$c2['id']]) === 1);
$rv2 = register_customer_vehicle($c2, 'ORC 101', 'Car', 'Toyota Vios', 'Red', ['orcr' => ['path' => 'test-missing-orcr2.png']]);
check('sending again after a rejection reuses the vehicle', (int)$rv2['id'] === (int)$rv1['id'] && $rv2['status'] === 'pending' && $rv2['review_note'] === null);
decide_vehicle($owner, (int)$rv2['id'], true, '');
$rv2 = db_one('SELECT * FROM vehicles WHERE id = ?', [$rv2['id']]);
check('a verified OR/CR vehicle is usable; the first one becomes the default', $rv2['status'] === 'verified' && (int)$rv2['is_default'] === 1
    && count(customer_vehicles((int)$c2['id'])) === 1);
refuses('a vehicle cannot be checked twice', fn() => decide_vehicle($owner, (int)$rv2['id'], true, ''));
remove_vehicle_row($rv2);

echo "-- Reservations (counts, not slots: a held space is one fewer for walk-ins)\n";
// Tetuan: 3 of 32 car spaces reservable; 10-minute grace; a P20 reservation fee.
db_run("UPDATE lot_rates SET reserve_slots = 3 WHERE lot_id = ? AND vehicle_type = 'Car'", [$river]);
db_run('UPDATE parking_lots SET reservation_grace = 10, reservation_fee = 20 WHERE id = ?', [$river]);
$c4 = $newCustomer('Ana Lim', 'ana@parkwise.test');
$c5 = $newCustomer('Ben Go', 'ben@parkwise.test');
$at = static fn(int $minutes): string => date('Y-m-d\TH:i', time() + $minutes * 60);
$form = static fn(string $plate, int $minutes, string $type = 'Car'): array
    => ['vehicle_type' => $type, 'plate' => $plate, 'first_name' => 'Lee', 'last_name' => 'Tan', 'phone' => '0917 123 4567', 'arrival' => $at($minutes)];
$book = static fn(array $u, string $plate, int $minutes, string $type = 'Car'): array => book_reservation($u, $river, $form($plate, $minutes, $type));
$status = static fn(array $r): string => (string)db_value('SELECT status FROM reservations WHERE id = ?', [$r['id']]);
$before = find_lot($river);
$r1 = $book($c2, ' res-001 ', 30);
check('code is PW- and 5 characters without 0, O, 1 or I', (bool)preg_match('/^PW-[A-HJ-NP-Z2-9]{5}$/', $r1['code']));
check('held until arrival + grace; plate normalised', $r1['status'] === 'Pending' && strtotime($r1['expires_at']) - strtotime($r1['arrival_at']) === 600 && $r1['plate_number'] === 'RES-001' && $r1['plate_key'] === 'RES001');
$after = find_lot($river);
check('arriving within the hour: one car space held, motorcycles untouched', $after['rates']['Car']['reserved'] === 1 && $after['rates']['Car']['available'] === $before['rates']['Car']['available'] - 1
    && $after['rates']['Motorcycle']['available'] === $before['rates']['Motorcycle']['available']);
$far = $book($c3, 'RES 002', 100);
check('arriving later: no space held yet', find_lot($river)['rates']['Car']['reserved'] === 1);
refuses('one upcoming reservation per plate, in any formatting', fn() => $book($c3, 'RES001', 120));
try { db_run("INSERT INTO reservations (code, lot_id, vehicle_type, plate_number, plate_key, first_name, last_name, phone, arrival_at, grace_minutes, expires_at)
    VALUES ('PW-TEST1', ?, 'Car', 'x', 'RES001', 'a', 'b', '1', NOW(), 10, NOW() + INTERVAL 10 MINUTE)", [$river]); check('database keeps one pending reservation per plate', false); } catch (PDOException) { check('database keeps one pending reservation per plate', true); }
refuses('arrival less than 15 minutes ahead', fn() => $book($c4, 'RES 003', 5));
refuses('arrival more than 24 hours ahead', fn() => $book($c4, 'RES 003', 25 * 60));
refuses('invalid contact number', fn() => book_reservation($c4, $river, ['phone' => 'call me'] + $form('RES 003', 60)));
refuses('vehicle type the business does not take', fn() => book_reservation($c4, $north, $form('RES 003', 60, 'Motorcycle')));
refuses('owner cannot reserve at their own business', fn() => book_reservation($owner2, $river, $form('RES 003', 60)));
refuses('closed business', function () use ($book, $c4, $river) { db_run('UPDATE parking_lots SET is_closed = 1 WHERE id = ?', [$river]); try { $book($c4, 'RES 003', 60); } finally { db_run('UPDATE parking_lots SET is_closed = 0 WHERE id = ?', [$river]); } });
// Canelar opens 07:00-21:00: the next 23:00 is always within 24 hours.
$late = strtotime('today 23:00') < time() + 1800 ? strtotime('tomorrow 23:00') : strtotime('today 23:00');
db_run("UPDATE parking_lots SET approval_status = 'Approved' WHERE id = ?", [$harbor]);
try { book_reservation($c4, $harbor, ['arrival' => date('Y-m-d\TH:i', $late)] + $form('RES 003', 60)); check('business closed at the arrival time', false); }
catch (UserError $ex) { check('business closed at the arrival time: ' . $ex->getMessage(), str_contains($ex->getMessage(), 'closed at that time')); }
db_run("UPDATE parking_lots SET approval_status = 'Pending' WHERE id = ?", [$harbor]);
$r3 = $book($c3, 'RES 003', 50);
refuses('at most 2 upcoming reservations per account', fn() => $book($c3, 'RES 004', 120));
refuses('reservable share is a cap: 3 of 32 car spaces around that time', fn() => $book($c4, 'RES 004', 40));
$r7 = $book($c4, 'RES 007', 600);
check('the cap counts overlapping holds only: a later time is still free', $r7['status'] === 'Pending');
check('guard sees upcoming reservations; search by code or plate', count(lot_upcoming_reservations($river)) === 4
    && array_column(lot_upcoming_reservations($river, strtolower($r3['code'])), 'id') === [$r3['id']] && array_column(lot_upcoming_reservations($river, 'res-003'), 'id') === [$r3['id']]);

// Walk-ins: only spaces nobody holds. Two are held now (RES 001 in 30 min, RES 003 in 50 min).
$parked = active_count($river, 'Car');
db_run("UPDATE lot_rates SET capacity = ? WHERE lot_id = ? AND vehicle_type = 'Car'", [$parked + 3, $river]);
record_entry($river, $guard, 'WALK 1');
try { record_entry($river, $guard, 'WALK 2'); check('walk-in refused when the free spaces are held', false); } catch (UserError $ex) { check('walk-in refused when the free spaces are held: ' . $ex->getMessage(), str_contains($ex->getMessage(), 'walk-ins')); }
refuses('a reserved car arriving before its hold cannot take a space held for someone else', fn() => record_entry($river, $guard, 'RES 002'));
check('... and its reservation stays upcoming', $status($far) === 'Pending');
$s1 = record_entry($river, $guard, 'RES 001', 'Motorcycle');
$r1 = find_reservation((int)$r1['id']);
check('typing the reserved plate confirms the reservation, with its vehicle type', $r1['status'] === 'Confirmed' && (int)$r1['session_id'] === (int)$s1['id'] && $s1['vehicle_type'] === 'Car'
    && (int)$r1['confirmed_by'] === (int)$guard['id'] && find_session((int)$s1['id'])['reservation_code'] === $r1['code']);
$s3 = confirm_reservation((int)$r3['id'], $river, $guard);
check('guard confirms from the list: the last space was its own', $status($r3) === 'Confirmed' && active_count($river, 'Car') === $parked + 3);
refuses('confirming twice', fn() => confirm_reservation((int)$r3['id'], $river, $guard));
refuses('confirming at another business', fn() => confirm_reservation((int)$far['id'], $north, $guard));
record_exit((int)$s1['id'], $river, $guard, true);
check('exit completes the reservation', $status($r1) === 'Completed');
$x = find_session((int)$s1['id']);
check('a reserved visit pays the reservation fee agreed at booking on top of parking', (float)$r1['reservation_fee'] === 20.0 && (float)$x['reservation_fee'] === 20.0
    && abs((float)$x['total_amount'] - parking_fee($x, strtotime($x['time_out']) - strtotime($x['time_in']))['amount'] - 20) < 0.001);
void_session((int)$s3['id'], $river, $owner2, 'Typed at the wrong gate');
check('voiding the entry cancels its reservation', $status($r3) === 'Cancelled');
db_run("UPDATE lot_rates SET capacity = 32 WHERE lot_id = ? AND vehicle_type = 'Car'", [$river]);

refuses('another customer cannot cancel it', fn() => cancel_reservation($c3, (int)$r7['id']));
cancel_reservation($c4, (int)$r7['id']);
check('customer cancels before arrival', $status($r7) === 'Cancelled');
$r8 = $book($c4, 'RES 008', 120);
db_run('UPDATE reservations SET arrival_at = NOW() - INTERVAL 2 MINUTE, expires_at = NOW() + INTERVAL 8 MINUTE WHERE id = ?', [$r8['id']]);
refuses('no cancelling after the arrival time', fn() => cancel_reservation($c4, (int)$r8['id']));
$x = extend_reservation($c4, (int)$r8['id']);
check('extend once by 10 minutes', (int)$x['extended_min'] === 10 && strtotime($x['expires_at']) - strtotime($x['arrival_at']) === 1200);
refuses('extend a second time', fn() => extend_reservation($c4, (int)$r8['id']));
db_run('UPDATE reservations SET reminded_at = NULL WHERE id = ?', [$r8['id']]);
release_due_reservations(); release_due_reservations();
check('one arrival reminder', (int)db_value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title LIKE 'Arriving soon%'", [$c4['id']]) === 1);
$alerted = db_all("SELECT n.user_id, COUNT(*) n FROM notifications n WHERE n.title = 'Reserved arrival: RES 008' GROUP BY n.user_id ORDER BY n.user_id");
$onDuty = array_map('intval', array_column(db_all("SELECT guard_id FROM guard_assignments WHERE lot_id = ? AND status = 'Active' ORDER BY guard_id", [$river]), 'guard_id'));
check('the business\'s active guards are told once that a reserved arrival has started', $onDuty && array_map('intval', array_column($alerted, 'user_id')) == $onDuty
    && max(array_column($alerted, 'n')) == 1 && db_value('SELECT guards_notified_at FROM reservations WHERE id = ?', [$r8['id']]) !== null);
db_run('UPDATE reservations SET expires_at = NOW() - INTERVAL 1 SECOND WHERE id = ?', [$r8['id']]);
check('an expired hold frees its space at once, before any release runs', reserved_count($river, 'Car') === 0);
check('release marks it a no-show and tells the customer', release_due_reservations() === 1 && $status($r8) === 'No-show'
    && (int)db_value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title = ?", [$c4['id'], "Reservation {$r8['code']} released"]) === 1);
check('a second release finds nothing', release_due_reservations() === 0);
refuses('a no-show cannot be confirmed', fn() => confirm_reservation((int)$r8['id'], $river, $guard));
db_run("INSERT INTO reservations (code, user_id, lot_id, vehicle_type, plate_number, plate_key, first_name, last_name, phone, arrival_at, grace_minutes, expires_at, status)
    VALUES ('PW-TEST2', ?, ?, 'Car', 'RES 008', 'RES008', 'a', 'b', '1', NOW() - INTERVAL 3 DAY, 10, NOW() - INTERVAL 3 DAY + INTERVAL 10 MINUTE, 'No-show'),
           ('PW-TEST3', ?, ?, 'Car', 'RES 008', 'RES008', 'a', 'b', '1', NOW() - INTERVAL 9 DAY, 10, NOW() - INTERVAL 9 DAY + INTERVAL 10 MINUTE, 'No-show')", [$c4['id'], $river, $c4['id'], $river]);
check('3 no-shows in 30 days pause reservations for 7 days', reservation_blocked_until('', (int)$c4['id']) !== null);
refuses('paused account cannot reserve', fn() => $book($c4, 'RES 009', 120));
refuses('paused plate cannot reserve from another account', fn() => $book($c5, 'RES 008', 120));
db_run("UPDATE reservations SET arrival_at = NOW() - INTERVAL 31 DAY, expires_at = NOW() - INTERVAL 31 DAY + INTERVAL 10 MINUTE WHERE code = 'PW-TEST3'");
check('no-shows older than 30 days do not count', reservation_blocked_until('RES008', (int)$c4['id']) === null);

$m = $book($c5, 'MC 777', 120, 'Motorcycle');
$data = lot_form_data(find_lot($river)); unset($data['rates']['Motorcycle']);
db_run("UPDATE parking_sessions SET status = 'Voided', void_reason = 'test' WHERE lot_id = ? AND vehicle_type = 'Motorcycle' AND status = 'Active'", [$river]);
refuses('cannot remove a vehicle type with upcoming reservations', fn() => update_lot($river, $data));
$data = lot_form_data(find_lot($river)); $data['is_closed'] = 1;
update_lot($river, $data);
check('closing the business cancels upcoming reservations and tells the customers', $status($m) === 'Cancelled' && $status($far) === 'Cancelled'
    && (int)db_value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title = ?", [$c5['id'], "Reservation {$m['code']} cancelled"]) === 1);
db_run('UPDATE parking_lots SET is_closed = 0 WHERE id = ?', [$river]);
$cust = $user('customer');
db_run("UPDATE users SET status = 'Suspended' WHERE id = ?", [$cust['id']]);
cancel_account_reservations((int)$cust['id']);
check('suspending an account cancels its upcoming reservations', !db_value("SELECT 1 FROM reservations WHERE user_id = ? AND status = 'Pending'", [$cust['id']]));
db_run("UPDATE users SET status = 'Active' WHERE id = ?", [$cust['id']]);

$racers = [];
for ($i = 0; $i < 6; $i++) { $racers[] = ['reserve', $river, $newCustomer("Racer $i", "racer$i@parkwise.test")['id'], "RACE R$i@" . $at(20 * 60)]; }
$r = race($racers);
check('6 bookings for 3 reservable spaces at once: exactly 3 accepted (' . implode(',', $r) . ')', count(array_keys($r, 'OK')) === 3 && count(array_keys($r, 'REFUSED')) === 3);
db_run("UPDATE lot_rates SET reserve_slots = 19 WHERE lot_id = ? AND vehicle_type = 'Car'", [$river]);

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
check('no parking_spaces table: reservations count spaces, they never assign one', !db_all("SHOW TABLES LIKE '%space%'"));
check('no business holds more spaces than its capacity', !db_all("SELECT r.lot_id FROM lot_rates r WHERE (SELECT COUNT(*) FROM reservations v WHERE v.lot_id = r.lot_id AND v.vehicle_type = r.vehicle_type AND " . reservation_holds_sql() . ") > r.capacity"));
echo "-- Feed times\n";
check('ago: under a minute is just now', ago(date('Y-m-d H:i:s', time() - 20)) === 'just now');
check('ago: minutes, hours and days', ago(date('Y-m-d H:i:s', time() - 300)) === '5 min ago' && ago(date('Y-m-d H:i:s', time() - 3 * 3600)) === '3 hr ago'
    && ago(date('Y-m-d H:i:s', time() - 86400 - 60)) === '1 day ago' && ago(date('Y-m-d H:i:s', time() - 3 * 86400)) === '3 days ago');
check('ago: a week or more shows the date', ago('2026-01-05 10:00:00') === 'Jan 5, 2026');
echo "-- Deactivate account\n";
try {
    db_transaction(function (): void {
        $id = create_user(['first' => 'Dee', 'middle' => '', 'last' => 'Active'], 'dee@parkwise.test', '09171234567', 'Parkwise123', ['customer']);
        db_run("UPDATE users SET status = 'Warned' WHERE id = ?", [$id]);
        deactivate_account($id);
        $row = db_one('SELECT status, reactivate_as FROM users WHERE id = ?', [$id]);
        check('deactivating keeps the old status to restore', $row['status'] === 'Deactivated' && $row['reactivate_as'] === 'Warned');
        try { attempt_login('dee@parkwise.test', 'wrong-pass1', '10.9.9.9'); check('a wrong password does not reactivate', false); }
        catch (UserError) { check('a wrong password does not reactivate', db_value('SELECT status FROM users WHERE id = ?', [$id]) === 'Deactivated'); }
        $u = attempt_login('dee@parkwise.test', 'Parkwise123', '10.9.9.9');
        $row = db_one('SELECT status, reactivate_as FROM users WHERE id = ?', [$id]);
        check('signing in again reactivates with the old status', !empty($u['reactivated']) && $row['status'] === 'Warned' && $row['reactivate_as'] === null);
        db_run("UPDATE users SET status = 'Suspended' WHERE id = ?", [$id]);
        try { deactivate_account($id); check('a suspended account cannot deactivate itself', false); } catch (UserError) { check('a suspended account cannot deactivate itself', true); }
        throw new RuntimeException('roll back');
    });
} catch (RuntimeException) {}

echo "-- Name change requests\n";
try {
    db_transaction(function (): void {
        $id = create_user(['first' => 'Mara', 'middle' => '', 'last' => 'Santos'], 'mara@parkwise.test', '09171234568', 'Parkwise123', ['customer']);
        $u = db_one('SELECT * FROM users WHERE id = ?', [$id]) + ['roles' => ['customer']];
        $admin = db_one("SELECT u.* FROM users u JOIN user_roles r ON r.user_id = u.id AND r.role = 'superadmin' LIMIT 1");
        $new = ['first' => 'Mara', 'middle' => '', 'last' => 'Reyes'];
        check('name request: the same name is refused', isset(name_request_errors($u, ['first' => 'mara', 'middle' => '', 'last' => 'SANTOS'], 'Married last year', 'PSA Marriage Certificate')['first_name']));
        check('name request: a reason and a known document are required', array_keys(name_request_errors($u, $new, 'no', 'Library card')) === ['name_reason', 'name_doc_type']);
        $rid = create_name_request($u, $new, 'Married last year', 'PSA Marriage Certificate', 'test-only.pdf');
        check('name request: only one can wait at a time', isset(name_request_errors($u, ['first' => 'Mara', 'middle' => '', 'last' => 'Cruz'], 'Another change', 'Passport')['first_name']));
        try { decide_name_request($admin, $rid, false, ''); check('name request: rejecting needs a reason', false); } catch (UserError) { check('name request: rejecting needs a reason', true); }
        $r = decide_name_request($admin, $rid, true, '');
        check('name request: approving renames the account', db_value('SELECT full_name FROM users WHERE id = ?', [$id]) === 'Mara Reyes' && $r['new_name'] === 'Mara Reyes'
            && db_value('SELECT status FROM name_change_requests WHERE id = ?', [$rid]) === 'Approved');
        try { decide_name_request($admin, $rid, true, ''); check('name request: a decided request cannot be decided again', false); } catch (UserError) { check('name request: a decided request cannot be decided again', true); }
        check('name request: a civil record leaves the ID on file alone', db_value('SELECT id_file FROM users WHERE id = ?', [$id]) === null);
        $u = db_one('SELECT * FROM users WHERE id = ?', [$id]) + ['roles' => ['customer']];
        $rid2 = create_name_request($u, ['first' => 'Maria', 'middle' => '', 'last' => 'Reyes'], 'First name misspelled', 'Passport', 'test-only-passport.pdf');
        $r2 = decide_name_request($admin, $rid2, true, '');
        $row = db_one('SELECT full_name, id_type, id_file FROM users WHERE id = ?', [$id]);
        check('name request: an approved ID becomes the ID on file', $r2['id_replaced'] && $row['full_name'] === 'Maria Reyes' && $row['id_type'] === 'Passport' && $row['id_file'] === 'test-only-passport.pdf');
        throw new RuntimeException('roll back');
    });
} catch (RuntimeException) {}

echo "-- Change requests (published details change only after the administrator approves)\n";
$L = find_lot($north);
$base = array_intersect_key($L, array_flip(LOT_FIELDS)) + ['amenities' => $L['amenities'],
    'rates' => array_map(static fn($r) => array_intersect_key($r, array_flip(RATE_INPUTS)), $L['rates'])];
$firstType = array_key_first($base['rates']);
$chgAdmin = db_one("SELECT u.* FROM users u JOIN user_roles r ON r.user_id = u.id AND r.role = 'superadmin' LIMIT 1");
check('an approved business is published', lot_is_published($L));
check('the same details change nothing', lot_change_rows($L, $base) === []);
$want = ['name' => $L['name'] . ' Plaza', 'contact_phone' => '0999 000 0000'] + $base;
$want['rates'][$firstType]['capacity'] += 5;
check('only locked details are compared: the name and slots, not the contact number', array_column(lot_change_rows($L, $want), 0) === ['Business name', VEHICLE_PLURALS[$firstType]]);
refuses('a request that changes nothing', fn() => request_lot_change($L, $base, $owner));
$reqId = request_lot_change($L, $want, $owner);
check('the request waits and the business is unchanged', (int)lot_change_request($north, 'Pending')['id'] === $reqId && find_lot($north)['name'] === $L['name']);
refuses('one request waits at a time', fn() => request_lot_change($L, $want, $owner));
refuses('rejecting needs a reason', fn() => decide_lot_change($reqId, false, 'no', $chgAdmin));
db_run('UPDATE parking_lots SET contact_phone = ? WHERE id = ?', ['0917 111 2222', $north]);
decide_lot_change($reqId, true, '', $chgAdmin);
$after = find_lot($north);
check('approving applies the changes', $after['name'] === $L['name'] . ' Plaza' && (int)$after['rates'][$firstType]['capacity'] === (int)$L['rates'][$firstType]['capacity'] + 5);
check('approving keeps the contact number the owner set since', $after['contact_phone'] === '0917 111 2222' && $after['approval_status'] === 'Approved');
refuses('a decided request cannot be decided again', fn() => decide_lot_change($reqId, true, '', $chgAdmin));
$req2 = request_lot_change($after, ['name' => 'Something Else'] + $base, $owner);
decide_lot_change($req2, false, 'The new name does not match the permit.', $chgAdmin);
check('rejecting leaves the business as it was and keeps the reason', find_lot($north)['name'] === $L['name'] . ' Plaza' && lot_change_request($north)['review_note'] === 'The new name does not match the permit.');
$req3 = request_lot_change(find_lot($north), ['name' => 'Third Try'] + $base, $owner);
cancel_lot_change($north, $owner);
check('the owner can cancel a waiting request', db_value('SELECT status FROM lot_change_requests WHERE id = ?', [$req3]) === 'Cancelled');
<<<<<<< HEAD
echo "-- Removing a business (the row and its records stay; it leaves every list)\n";
$rm = find_lot($river);
db_run("UPDATE guard_assignments SET status = 'Active' WHERE guard_id = ? AND lot_id = ?", [$guard['id'], $river]);
$inside = record_entry($river, $guard, 'RMV 001', array_key_first($rm['rates']));
refuses('a business with a parked vehicle cannot be removed', fn() => remove_lot($river, $owner2));
record_exit((int)$inside['id'], $river, $guard, false);
db_run("UPDATE parking_sessions SET status = 'Completed', time_out = NOW() WHERE lot_id = ? AND status = 'Active'", [$river]); // the demo cars leave too
refuses('only its owner can remove it', fn() => remove_lot($river, $owner));
$fanId = (int)db_value("SELECT u.id FROM users u JOIN user_roles r ON r.user_id = u.id AND r.role = 'customer' LIMIT 1");
db_run('INSERT IGNORE INTO favorites (user_id, lot_id) VALUES (?, ?)', [$fanId, $river]);
$done = remove_lot($river, $owner2);
$gone = find_lot($river);
check('removing keeps the row and marks it removed', $gone !== null && $gone['removed_at'] !== null && lot_state($gone)[0] === 'Removed');
check('a removed business is not public', find_public_lot($river) === null);
check('its guards are unassigned', $done['guards'] > 0 && !db_value("SELECT COUNT(*) FROM guard_assignments WHERE lot_id = ? AND status <> 'Removed'", [$river]));
check('saved parking drops it', !db_value('SELECT COUNT(*) FROM favorites WHERE lot_id = ?', [$river]));
check('its visits stay', (int)db_value('SELECT COUNT(*) FROM parking_sessions WHERE id = ?', [$inside['id']]) === 1);
refuses('the owner no longer opens it', fn() => owned_lot($river, (int)$owner2['id']));
refuses('a removed business records no entries', fn() => record_entry($river, $guard, 'RMV 002'));
refuses('it cannot be removed twice', fn() => remove_lot($river, $owner2));
check('the owner dashboard no longer counts it', owner_totals((int)$owner2['id'])['businesses'] === (int)db_value('SELECT COUNT(*) FROM parking_lots WHERE owner_id = ? AND removed_at IS NULL', [$owner2['id']]));
echo "-- One location, one business (another owner cannot pin on the same spot)\n";
$N = find_lot($north);
[$nLat, $nLng] = [(float)$N['latitude'], (float)$N['longitude']];
$taken = lot_location_error($nLat, $nLng, (int)$owner2['id']);
check('another owner cannot use the same pin', $taken !== null && str_contains($taken, $N['name']));
check('a pin a few meters away is the same spot', lot_location_error($nLat + 0.0001, $nLng, (int)$owner2['id']) !== null);
check('a pin about 100 m away is free', lot_location_error($nLat + 0.0009, $nLng, (int)$owner2['id']) === null);
check('the same owner may add a business at its own spot', lot_location_error($nLat, $nLng, (int)$owner['id']) === null);
check('a business does not block its own pin when edited', lot_location_error($nLat, $nLng, (int)$N['owner_id'], $north) === null);
check('a removed business frees its spot', lot_location_error((float)find_lot($river)['latitude'], (float)find_lot($river)['longitude'], (int)$owner['id']) === null);
// Canelar has no pin in the demo data: give it one 500 m from Pilar for this check
db_run('UPDATE parking_lots SET latitude = ?, longitude = ? WHERE id = ?', [$nLat + 0.0045, $nLng, $harbor]);
$H = find_lot($harbor);
check('a business under review blocks the spot without showing its name', $H['approval_status'] === 'Pending'
    && ($w = lot_location_error((float)$H['latitude'], (float)$H['longitude'], (int)$owner2['id'])) !== null && !str_contains($w, $H['name']));
db_run("UPDATE parking_lots SET approval_status = 'Rejected' WHERE id = ?", [$harbor]);
check('a rejected business does not block the spot', lot_location_error((float)$H['latitude'], (float)$H['longitude'], (int)$owner2['id']) === null);
db_run('UPDATE parking_lots SET approval_status = ? WHERE id = ?', [$H['approval_status'], $harbor]);
=======
echo "-- Contact numbers, guard shifts and business hours, reservation wording\n";
check('a mobile number needs 11 digits from the 0; +63 is the same number', valid_mobile('0917 555 1212') && valid_mobile('+63 917 555 1212')
    && !valid_mobile('098765432') && !valid_mobile('062 991 0000') && !valid_mobile('0917-555-12a2'));
check('a business number may also be a landline with its area code', valid_contact_number('062 991 0000') && valid_contact_number('+63 62 991 0000') && !valid_contact_number('12345'));
$shop = ['open_days' => 'Mon,Tue,Thu,Fri,Sat', 'is_24h' => 0, 'opens_at' => '09:00:00', 'closes_at' => '18:00:00'];
check('a shift inside the business hours needs no warning', shift_hours_warning($shop, ['days' => ['Mon', 'Tue'], 'start' => '09:00', 'end' => '17:00']) === null);
$w = (string)shift_hours_warning($shop, ['days' => ['Mon', 'Wed'], 'start' => '08:00', 'end' => '16:00']);
check('a shift on a closed day or before opening is flagged', str_contains($w, 'closed on Wed') && str_contains($w, 'outside the opening hours'));
$night = ['open_days' => implode(',', WEEK_DAYS), 'is_24h' => 0, 'opens_at' => '18:00:00', 'closes_at' => '02:00:00'];
check('past-midnight hours: a shift after midnight inside them fits', shift_hours_warning($night, ['days' => ['Sat'], 'start' => '00:00', 'end' => '02:00']) === null
    && shift_hours_warning($night, ['days' => ['Sat'], 'start' => '16:00', 'end' => '22:00']) !== null);
check('a new reservation reads Reserved, not Pending; the guard makes it Arrived', RESERVATION_LABELS['Pending'] === 'Reserved' && RESERVATION_LABELS['Confirmed'] === 'Arrived'
    && str_contains(reservation_badge('Pending'), 'Reserved'));
>>>>>>> main
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
