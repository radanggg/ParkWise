<?php
declare(strict_types=1);
// Loads demo accounts, businesses and 30 days of visits into an EMPTY database.
// For local demonstrations only: php bin/seed-demo.php
if (PHP_SAPI !== 'cli') { exit(1); }
require __DIR__ . '/../src/bootstrap.php';
if ((int)db_value('SELECT COUNT(*) FROM users') > 0) {
    fwrite(STDERR, "The database already contains accounts. Nothing was changed.\n");
    exit(1);
}
mt_srand(7);
$pw = 'Parkwise123';
db_transaction(function () use ($pw): void {
    create_user(split_name('Demo Admin'), 'admin@parkwise.test', '', $pw, ['superadmin']);
    $o1 = create_user(split_name('Alex Morgan'), 'owner@parkwise.test', '+63 917 222 3344', $pw, ['customer', 'owner']);
    $o2 = create_user(split_name('Sam Rivera'), 'owner2@parkwise.test', '+63 917 222 3355', $pw, ['customer', 'owner']);
    $g1 = create_user(split_name('Chris Reyes'), 'guard@parkwise.test', '+63 917 444 5566', $pw, ['guard']);
    $g2 = create_user(split_name('Pat Santos'), 'guard2@parkwise.test', '+63 917 777 8899', $pw, ['guard']);
    $c1 = create_user(split_name('Jordan Davis'), 'customer@parkwise.test', '+63 917 111 2233', $pw, ['customer']);
    create_user(split_name('Liza Mendoza'), 'customer2@parkwise.test', '', $pw, ['customer']);
    $base = ['description' => null, 'contact_phone' => '+63 62 991 0000', 'grace_minutes' => 0, 'is_24h' => 1,
        'opens_at' => null, 'closes_at' => null, 'open_days' => implode(',', WEEK_DAYS), 'is_closed' => 0];
    $area = static fn(string $name): int => (int)db_value('SELECT id FROM areas WHERE name = ?', [$name]);
    $rate = static fn(int $capacity, float $fee, int $hours, float $hourly, ?float $max = null): array
        => ['capacity' => $capacity, 'initial_fee' => $fee, 'initial_hours' => $hours, 'hourly_rate' => $hourly, 'daily_max' => $max];
    // Demo businesses in Zamboanga City. Names are fictional; coordinates are approximate.
    $lots = [
        create_lot($o1, ['name' => 'Pilar Street Parking', 'area_id' => $area('Zone II (Poblacion)'), 'lot_type' => 'Parking Lot', 'address' => 'Pilar Street', 'latitude' => 6.9071, 'longitude' => 122.0772,
            'rates' => ['Car' => $rate(40, 25, 1, 25)],
            'amenities' => ['covered', 'cctv', 'security', 'pwd', 'restroom'], 'description' => 'Covered parking in the downtown business district, a short walk from the city hall area.'] + $base),
        create_lot($o1, ['name' => 'Veterans Avenue Parking', 'area_id' => $area('Zone IV (Poblacion)'), 'lot_type' => 'Street Parking', 'address' => 'Veterans Avenue', 'latitude' => 6.9118, 'longitude' => 122.0790, 'grace_minutes' => 10,
            'rates' => ['Car' => $rate(10, 50, 3, 15, 250), 'Motorcycle' => $rate(15, 20, 3, 5, 100)], 'amenities' => ['well_lit']] + $base),
        create_lot($o1, ['name' => 'Canelar Pay Parking', 'area_id' => $area('Canelar'), 'lot_type' => 'Parking Lot', 'address' => 'Canelar Road', 'latitude' => null, 'longitude' => null,
            'rates' => ['Car' => $rate(20, 20, 1, 20), 'Motorcycle' => $rate(10, 10, 1, 10)], 'is_24h' => 0, 'opens_at' => '07:00', 'closes_at' => '21:00', 'amenities' => []] + $base),
        create_lot($o2, ['name' => 'Tetuan Parking Deck', 'area_id' => $area('Tetuan'), 'lot_type' => 'Parking Building', 'address' => 'Don Alfaro Street', 'latitude' => 6.9212, 'longitude' => 122.0893,
            'rates' => ['Car' => $rate(32, 20, 1, 20), 'Motorcycle' => $rate(20, 10, 2, 5)], 'amenities' => ['cctv', 'security', 'ev']] + $base),
    ];
    db_run("UPDATE parking_lots SET approval_status = 'Approved' WHERE id <> ?", [$lots[2]]);
    foreach ([[$g1, $lots[0], $o1], [$g1, $lots[1], $o1], [$g1, $lots[3], $o2], [$g2, $lots[0], $o1]] as $a) {
        db_run('INSERT INTO guard_assignments (guard_id, lot_id, assigned_by) VALUES (?, ?, ?)', $a);
    }
    db_run("INSERT INTO vehicles (user_id, make_model, plate_number, plate_key, is_default, created_at) VALUES (?, 'Toyota Vios', 'ABC 1234', 'ABC1234', 1, NOW() - INTERVAL 40 DAY)", [$c1]);
    $visit = static function (int $lotId, string $plate, int $in, ?int $out, bool $paid, string $type = 'Car') use ($g1): void {
        $r = db_one('SELECT r.*, l.grace_minutes FROM lot_rates r JOIN parking_lots l ON l.id = r.lot_id WHERE r.lot_id = ? AND r.vehicle_type = ?', [$lotId, $type]);
        $fee = $out ? parking_fee($r, $out - $in) : null;
        db_run('INSERT INTO parking_sessions (lot_id, plate_number, vehicle_type, plate_key, time_in, time_out, hours, total_amount, status, is_paid, paid_at, recorded_by, recorded_out_by, guard_in_id, guard_out_id, hourly_rate, initial_hours, initial_fee, grace_minutes, daily_max)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$lotId, $plate, $type, plate_key($plate), date('Y-m-d H:i:s', $in), $out ? date('Y-m-d H:i:s', $out) : null,
            $fee['hours'] ?? null, $fee['amount'] ?? null, $out ? 'Completed' : 'Active', (int)$paid, $paid ? date('Y-m-d H:i:s', $out) : null, 'Chris Reyes', $out ? 'Chris Reyes' : null, $g1, $out ? $g1 : null,
            $r['hourly_rate'], $r['initial_hours'], $r['initial_fee'], $r['grace_minutes'], $r['daily_max']]);
    };
    $plate = static fn(): string => chr(mt_rand(65, 90)) . chr(mt_rand(65, 90)) . chr(mt_rand(65, 90)) . ' ' . mt_rand(1000, 9999);
    foreach ([$lots[0], $lots[1], $lots[3]] as $lot) {
        for ($d = 29; $d >= 1; $d--) {
            for ($i = mt_rand(2, 7); $i > 0; $i--) {
                $in = strtotime("-$d days 07:00") + mt_rand(0, 9 * 3600);
                $visit($lot, $plate(), $in, $in + mt_rand(600, 6 * 3600), mt_rand(1, 10) > 1);
            }
        }
    }
    $in = strtotime('-2 days 09:10');
    $visit($lots[0], 'ABC 1234', $in, $in + 6900, true);
    foreach ([[$lots[0], 12], [$lots[1], 8], [$lots[3], 5]] as [$lot, $n]) {
        while ($n-- > 0) {
            $visit($lot, $plate(), time() - mt_rand(300, 5 * 3600), null, false);
        }
    }
    // Motorcycles: 30 days of visits and some parked now, where motorcycles are accepted
    foreach ([[$lots[1], 4], [$lots[3], 3]] as [$lot, $parked]) {
        for ($d = 29; $d >= 1; $d--) {
            for ($i = mt_rand(1, 4); $i > 0; $i--) {
                $in = strtotime("-$d days 07:00") + mt_rand(0, 10 * 3600);
                $visit($lot, $plate(), $in, $in + mt_rand(600, 5 * 3600), mt_rand(1, 10) > 1, 'Motorcycle');
            }
        }
        while ($parked-- > 0) {
            $visit($lot, $plate(), time() - mt_rand(300, 4 * 3600), null, false, 'Motorcycle');
        }
    }
    db_run("UPDATE parking_sessions SET receipt_no = CONCAT('PW-', DATE_FORMAT(paid_at, '%Y%m%d'), '-', LPAD(id, 6, '0')) WHERE is_paid = 1");
});
echo "Demo data loaded. Every password is: $pw\nadmin@parkwise.test, owner@parkwise.test, owner2@parkwise.test, guard@parkwise.test, guard2@parkwise.test, customer@parkwise.test, customer2@parkwise.test\n";
