<?php
declare(strict_types=1);
// Loads demo accounts, businesses, guards, documents, reservations and 30 days of visits, for local demonstrations:
//   php bin/seed-demo.php
// It adds to what the database already holds and never changes existing accounts, businesses or visits. Everything
// is loaded in one transaction, so a failure leaves the database as it was. It runs once: when the demo data is
// already there, it stops without changing anything.
if (PHP_SAPI !== 'cli') { exit(1); }
require __DIR__ . '/../src/bootstrap.php';

const DEMO_EMAIL_DOMAIN = '@parkwise.test';
const DEMO_BUSINESSES = ['Pilar Street Parking', 'Veterans Avenue Parking', 'Canelar Pay Parking', 'Tetuan Parking Deck'];
const DEMO_PLATE = 'ABC1234';

// Stop before changing anything when the demo data, or something it needs to be unique, is already there.
$stop = null;
if ($email = db_value('SELECT email FROM users WHERE email LIKE ? ORDER BY id LIMIT 1', ['%' . DEMO_EMAIL_DOMAIN])) {
    $stop = "The demo data is already loaded: the account $email exists.";
} elseif ($name = db_value('SELECT name FROM parking_lots WHERE name IN (?, ?, ?, ?) LIMIT 1', DEMO_BUSINESSES)) {
    $stop = "A parking business named \"$name\" already exists, and the demo uses that name.";
} elseif (db_value('SELECT 1 FROM vehicles WHERE plate_key = ?', [DEMO_PLATE]) || db_value('SELECT 1 FROM reservations WHERE active_plate = ?', [DEMO_PLATE])) {
    $stop = 'Plate ABC 1234, which the demo customer uses, is already on an account or an upcoming reservation.';
}
if ($stop) {
    fwrite(STDERR, "$stop Nothing was changed.\n");
    exit(1);
}

$existing = (int)db_value('SELECT COUNT(*) FROM users');
mt_srand(7);
$pw = 'Parkwise123';
$written = []; // sample document files, removed again if loading fails
try {
    $receipt = db_transaction(function () use ($pw, &$written): string {
        create_user(split_name('Demo Admin'), 'admin@parkwise.test', '', $pw, ['superadmin']);
        $o1 = create_user(split_name('Alex Morgan'), 'owner@parkwise.test', '+63 917 222 3344', $pw, ['owner']);
        $o2 = create_user(split_name('Sam Rivera'), 'owner2@parkwise.test', '+63 917 222 3355', $pw, ['owner']);
        $g1 = create_user(split_name('Chris Reyes'), 'guard@parkwise.test', '+63 917 444 5566', $pw, ['guard']);
        $g2 = create_user(split_name('Pat Santos'), 'guard2@parkwise.test', '+63 917 777 8899', $pw, ['guard']);
        $base = ['description' => null, 'contact_phone' => '+63 62 991 0000', 'grace_minutes' => 0, 'reservation_grace' => 10, 'reservation_fee' => '20', 'entrances' => "Main entrance\nBack gate", 'is_24h' => 1,
            'opens_at' => null, 'closes_at' => null, 'open_days' => implode(',', WEEK_DAYS), 'is_closed' => 0];
        $area = static fn(string $name): int => (int)db_value('SELECT id FROM areas WHERE name = ?', [$name]);
        $rate = static fn(int $capacity, float $fee, int $hours, float $hourly, ?float $max = null): array
            => ['capacity' => $capacity, 'initial_fee' => $fee, 'initial_hours' => $hours, 'hourly_rate' => $hourly, 'daily_max' => $max, 'reserve_slots' => intdiv($capacity * 6, 10)];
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
        // Only the demo businesses: Canelar stays waiting for approval, as a business to review.
        $demoLots = implode(',', $lots);
        db_run('UPDATE parking_lots SET approval_status = ? WHERE id IN (?, ?, ?)', ['Approved', $lots[0], $lots[1], $lots[3]]);

        // Business documents: sample PDFs named after the business id. Verified for the approved businesses; waiting
        // for review at Canelar.
        $samplePdf = static function (string $file, array $lines): int {
            $text = 'BT /F1 22 Tf 72 770 Td (' . array_shift($lines) . ') Tj /F1 12 Tf';
            foreach ($lines as $line) {
                $text .= ' 0 -24 Td (' . $line . ') Tj';
            }
            $text .= ' ET';
            $objects = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
                '<< /Length ' . strlen($text) . " >>\nstream\n$text\nendstream", '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];
            $pdf = "%PDF-1.4\n";
            $offsets = [];
            foreach ($objects as $i => $o) {
                $offsets[] = strlen($pdf);
                $pdf .= ($i + 1) . " 0 obj\n$o\nendobj\n";
            }
            $xref = strlen($pdf);
            $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n" . implode('', array_map(static fn($o) => sprintf("%010d 00000 n \n", $o), $offsets))
                . "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
            $size = file_put_contents(DOCUMENT_DIR . '/' . $file, $pdf);
            if ($size === false) {
                throw new RuntimeException('Could not write ' . DOCUMENT_DIR . '/' . $file);
            }
            return $size;
        };
        foreach ($lots as $lotId) {
            $lot = db_one('SELECT l.name, u.full_name FROM parking_lots l JOIN users u ON u.id = l.owner_id WHERE l.id = ?', [$lotId]);
            foreach (LOT_DOCUMENTS as $type => $_) {
                $file = 'demo-' . $lotId . '-' . trim((string)preg_replace('/\W+/', '-', strtolower($type)), '-') . '.pdf';
                $size = $samplePdf($file, ["Sample $type", "Business: {$lot['name']}", "Name: {$lot['full_name']}", 'Demo data for testing ParkWise. Not a real document.']);
                $written[] = $file;
                db_run('INSERT INTO lot_documents (lot_id, doc_type, file_path, file_name, file_size, status, reviewed_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$lotId, $type, $file, "sample-$file", $size, $lotId === $lots[2] ? 'pending' : 'verified', $lotId === $lots[2] ? null : date('Y-m-d H:i:s')]);
            }
        }

        // Chris works days at three businesses on different weekdays; Pat covers Pilar's main entrance at night.
        foreach ([[$g1, $lots[0], $o1, 'Main entrance', 'Mon,Tue,Wed', '06:00', '14:00'], [$g1, $lots[1], $o1, 'Main entrance', 'Thu,Fri', '06:00', '14:00'],
                [$g1, $lots[3], $o2, 'Main entrance', 'Sat,Sun', '08:00', '16:00'], [$g2, $lots[0], $o1, 'Main entrance', 'Mon,Tue,Wed,Thu,Fri,Sat,Sun', '14:00', '22:00']] as $a) {
            db_run('INSERT INTO guard_assignments (guard_id, lot_id, assigned_by, entrance, shift_days, shift_start, shift_end, gate_pin) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [...$a, password_hash('1234', PASSWORD_DEFAULT)]);
        }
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
        // Receipt numbers of the demo visits, in the format of mark_paid(): date, visit number and a random ending.
        foreach (db_all("SELECT id FROM parking_sessions WHERE is_paid = 1 AND lot_id IN ($demoLots)") as $r) {
            db_run("UPDATE parking_sessions SET receipt_no = CONCAT('PW-', DATE_FORMAT(paid_at, '%Y%m%d'), '-', LPAD(id, 6, '0'), '-', ?) WHERE id = ?", [receipt_suffix(), $r['id']]);
        }

        // An optional driver account: ABC 1234 added with the receipt of its Pilar Street visit, and two saved businesses.
        $c = create_user(split_name('Jamie Cruz'), 'customer@parkwise.test', '+63 917 555 1212', $pw, ['customer']);
        $proof = db_one('SELECT * FROM parking_sessions WHERE plate_key = ? AND is_paid = 1 AND lot_id = ? ORDER BY id LIMIT 1', [DEMO_PLATE, $lots[0]]);
        db_run("INSERT INTO vehicles (user_id, plate_number, plate_key, vehicle_type, make_model, color, is_default, verified_from) VALUES (?, 'ABC 1234', ?, 'Car', 'Toyota Vios', 'White', 1, ?)",
            [$c, DEMO_PLATE, $proof['time_in']]);
        db_run('INSERT INTO favorites (user_id, lot_id) VALUES (?, ?), (?, ?)', [$c, $lots[0], $c, $lots[3]]);
        // Reservations: the Pilar Street visit above was reserved, a booking at Tetuan was a no-show, and one is upcoming.
        $book = static fn(int $lot, int $arrival, string $status, ?array $session = null) => db_run("INSERT INTO reservations (code, user_id, lot_id, vehicle_type,
                plate_number, plate_key, first_name, last_name, phone, arrival_at, grace_minutes, expires_at, status, session_id, confirmed_by, confirmed_at, created_at)
                VALUES (?, ?, ?, 'Car', 'ABC 1234', ?, 'Jamie', 'Cruz', '+63 917 555 1212', ?, 10, ?, ?, ?, ?, ?, ?)",
            [reservation_code(), $c, $lot, DEMO_PLATE, date('Y-m-d H:i:s', $arrival), date('Y-m-d H:i:s', $arrival + 600), $status, $session['id'] ?? null,
                $session ? $g1 : null, $session['time_in'] ?? null, date('Y-m-d H:i:s', $arrival - 5400)]);
        $book($lots[0], strtotime($proof['time_in']) - 300, 'Completed', $proof);
        $book($lots[3], strtotime('-6 days 17:00'), 'No-show');
        book_reservation(db_one('SELECT * FROM users WHERE id = ?', [$c]), $lots[0], ['vehicle_type' => 'Car', 'plate' => 'ABC 1234', 'first_name' => 'Jamie',
            'last_name' => 'Cruz', 'phone' => '+63 917 555 1212', 'arrival' => date('Y-m-d\TH:i', (int)ceil((time() + 7200) / 300) * 300)]);

        // A guard added the current way: by name and contact number only, with no email or password.
        assign_guard($lots[3], db_one('SELECT * FROM users WHERE id = ?', [$o2]), split_name('Dana Lim'), '+63 917 888 1234', 'Main entrance',
            ['days' => WEEK_DAYS, 'start' => '16:00', 'end' => '00:00'], '1234');

        // Photos: drawn sample pictures (SVG) of each approved business, the first one as the cover.
        $scene = static function (int $seed, array $sky, string $wall): string {
            mt_srand($seed);
            $cars = '';
            foreach ([90, 250, 410, 570, 730] as $i => $x) {
                if (mt_rand(0, 4) === 0) {
                    continue;
                }
                $c = ['#c62828', '#1565c0', '#f5f5f5', '#424242', '#9e9e9e', '#2e7d32', '#f9a825'][mt_rand(0, 6)];
                $cars .= "<g transform=\"translate($x 430)\"><rect x=\"8\" y=\"0\" width=\"104\" height=\"150\" rx=\"22\" fill=\"$c\"/><rect x=\"20\" y=\"26\" width=\"80\" height=\"30\" rx=\"8\" fill=\"#1d2b3a\" opacity=\".75\"/><rect x=\"20\" y=\"104\" width=\"80\" height=\"22\" rx=\"7\" fill=\"#1d2b3a\" opacity=\".6\"/></g>";
            }
            $lines = '';
            foreach ([80, 240, 400, 560, 720, 880] as $x) {
                $lines .= "<rect x=\"$x\" y=\"410\" width=\"6\" height=\"190\" fill=\"#e8edf2\" opacity=\".85\"/>";
            }
            $windows = '';
            for ($r = 0; $r < 4; $r++) {
                for ($k = 0; $k < 7; $k++) {
                    $windows .= '<rect x="' . (170 + $k * 80) . '" y="' . (120 + $r * 58) . '" width="46" height="34" rx="4" fill="#dfeaf5" opacity="' . (mt_rand(45, 90) / 100) . '"/>';
                }
            }
            return '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="800" viewBox="0 0 960 600"><defs>'
                . "<linearGradient id=\"s\" x1=\"0\" y1=\"0\" x2=\"0\" y2=\"1\"><stop offset=\"0\" stop-color=\"{$sky[0]}\"/><stop offset=\"1\" stop-color=\"{$sky[1]}\"/></linearGradient>"
                . '<linearGradient id="g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#5b6672"/><stop offset="1" stop-color="#2f3740"/></linearGradient></defs>'
                . '<rect width="960" height="600" fill="url(#s)"/><circle cx="820" cy="90" r="46" fill="#fff6d5" opacity=".7"/>'
                . "<rect x=\"140\" y=\"90\" width=\"580\" height=\"300\" rx=\"6\" fill=\"$wall\"/>$windows"
                . '<rect x="0" y="380" width="960" height="220" fill="url(#g)"/>' . $lines . $cars
                . '<g transform="translate(790 250)"><rect x="-4" y="60" width="8" height="120" fill="#cfd8e3"/><rect x="-38" y="0" width="76" height="76" rx="14" fill="#0a4988" stroke="#fff" stroke-width="5"/><text x="0" y="55" font-family="Arial, sans-serif" font-size="52" font-weight="700" fill="#fff" text-anchor="middle">P</text></g></svg>';
        };
        $looks = [[['#8ec5f0', '#dceefa'], '#c9b79c'], [['#f6c48f', '#fde7cf'], '#b7c4cf'], [['#9fd3e6', '#e8f4f8'], '#d6c7b0'], [['#7fb3e0', '#cfe3f5'], '#a9b6c2']];
        foreach ([$lots[0], $lots[1], $lots[3]] as $n => $lotId) {
            for ($p = 0; $p < 2; $p++) {
                $file = "demo-lot-$lotId-" . ($p + 1) . '.svg';
                [$sky, $wall] = $looks[($n + $p) % 4];
                if (file_put_contents(PUBLIC_DIR . '/uploads/lots/' . $file, $scene($lotId * 10 + $p, $sky, $wall)) === false) {
                    throw new RuntimeException("Could not write the photo $file");
                }
                $written[] = '../../public/uploads/lots/' . $file;
                db_run('INSERT INTO lot_images (lot_id, path, is_cover) VALUES (?, ?, ?)', [$lotId, $file, (int)($p === 0)]);
            }
        }
        mt_srand(11);

        // Reviews from drivers on paid visits (not ABC 1234, so the demo driver still has a visit to rate).
        $reviewers = ['Maria Santos', 'John Dela Cruz', 'Ana Reyes', 'Mark Villanueva', 'Grace Tan', 'Paolo Garcia', 'Liza Ramos', 'Ken Mendoza'];
        $comments = [5 => ['Easy to find and the guard was very helpful.', 'Clean, well lit and fair rates. Will park here again.', 'Quick entry and exit, the receipt came right away.'],
            4 => ['Good spot near downtown. Gets busy around lunch.', 'Safe parking and friendly staff. Rates are fair.'],
            3 => ['Okay overall, but the lines for exit were long.', 'Decent, though some slots are narrow.']];
        foreach ([$lots[0], $lots[1], $lots[3]] as $lotId) {
            $visits = db_all('SELECT id, paid_at FROM parking_sessions WHERE lot_id = ? AND is_paid = 1 AND plate_key <> ? ORDER BY RAND(?) LIMIT 4', [$lotId, DEMO_PLATE, $lotId]);
            foreach ($visits as $i => $v) {
                $rating = [5, 4, 5, 3][$i];
                $pick = $comments[$rating][mt_rand(0, count($comments[$rating]) - 1)];
                db_run('INSERT INTO reviews (lot_id, session_id, user_id, reviewer_name, rating, rating_rates, rating_security, rating_space, rating_flooding, comment, created_at) VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$lotId, $v['id'], $reviewers[mt_rand(0, count($reviewers) - 1)], $rating, max(1, $rating - mt_rand(0, 1)), $rating, max(1, $rating - mt_rand(0, 1)), mt_rand(3, 5), $pick, $v['paid_at']]);
            }
        }

        // History: log what happened on the dates it happened, the way the app logs it, so Business History,
        // Statistics and Monitoring have a past. The businesses were registered and approved before the first visit.
        $log = static fn(string $cat, string $action, string $target, ?string $note, ?int $actorId, string $actor, ?int $lotId, string $at, ?int $userId = null)
            => db_run('INSERT INTO activity_logs (actor, action, target, note, category, actor_id, target_user_id, lot_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$actor, $action, mb_substr($target, 0, 160), $note, $cat, $actorId, $userId, $lotId, $at]);
        $adminId = (int)db_value('SELECT id FROM users WHERE email = ?', ['admin@parkwise.test']);
        $at = static fn(string $when): string => date('Y-m-d H:i:s', strtotime($when));
        foreach ($lots as $i => $lotId) {
            $lot = db_one('SELECT l.name, l.owner_id, l.approval_status, u.full_name FROM parking_lots l JOIN users u ON u.id = l.owner_id WHERE l.id = ?', [$lotId]);
            $registered = $at('-' . (34 - $i) . ' days 09:15');
            db_run('UPDATE parking_lots SET created_at = ? WHERE id = ?', [$registered, $lotId]);
            $log('business', 'Business registered', $lot['name'], 'Documents: ' . implode(', ', array_keys(LOT_DOCUMENTS)), (int)$lot['owner_id'], $lot['full_name'], $lotId, $registered);
            if ($lot['approval_status'] === 'Approved') {
                $approved = $at('-' . (32 - $i) . ' days 14:40');
                foreach (array_keys(LOT_DOCUMENTS) as $k => $type) {
                    $log('approval', 'Verified business document', "{$lot['name']} · $type", null, $adminId, 'Demo Admin', $lotId, date('Y-m-d H:i:s', strtotime($approved) - 600 + $k * 60));
                }
                $log('approval', 'Business approved', $lot['name'], null, $adminId, 'Demo Admin', $lotId, $approved, (int)$lot['owner_id']);
            }
        }
        foreach (db_all("SELECT a.*, u.full_name, l.name AS lot_name, o.full_name AS owner_name FROM guard_assignments a JOIN users u ON u.id = a.guard_id
                JOIN parking_lots l ON l.id = a.lot_id JOIN users o ON o.id = l.owner_id WHERE a.lot_id IN ($demoLots) AND a.assigned_by IS NOT NULL ORDER BY a.id") as $k => $a) {
            if (db_value("SELECT 1 FROM activity_logs WHERE category = 'guard' AND action = 'Guard assigned' AND target = ?", ["{$a['full_name']} · {$a['lot_name']}"])) {
                continue; // assign_guard() already logged it
            }
            $log('guard', 'Guard assigned', "{$a['full_name']} · {$a['lot_name']}", $k ? 'Already a guard at other businesses' : 'New guard', (int)$a['assigned_by'], $a['owner_name'], (int)$a['lot_id'], $at('-31 days 10:' . (10 + $k)), (int)$a['guard_id']);
        }
        $names = array_column(db_all("SELECT id, name FROM parking_lots WHERE id IN ($demoLots)"), 'name', 'id');
        foreach (db_all("SELECT * FROM parking_sessions WHERE lot_id IN ($demoLots) ORDER BY time_in, id") as $v) {
            $where = "{$v['plate_number']} · {$names[$v['lot_id']]}";
            $log('parking', 'Vehicle entry', $where, $v['vehicle_type'], (int)$v['guard_in_id'], $v['recorded_by'], (int)$v['lot_id'], $v['time_in']);
            if ($v['time_out']) {
                $log('parking', 'Vehicle exit', $where, money($v['total_amount']), (int)$v['guard_out_id'], (string)$v['recorded_out_by'], (int)$v['lot_id'], $v['time_out']);
            }
            if ($v['is_paid']) {
                $log('parking', 'Payment confirmed', $where, money($v['total_amount']), (int)$v['guard_out_id'], (string)$v['recorded_out_by'], (int)$v['lot_id'], $v['paid_at']);
            }
        }
        foreach (db_all("SELECT r.*, s.receipt_no, l.name FROM reviews r JOIN parking_sessions s ON s.id = r.session_id JOIN parking_lots l ON l.id = r.lot_id WHERE r.lot_id IN ($demoLots)") as $r) {
            $log('review', 'Review submitted', $r['name'], "{$r['rating']}/5 · receipt {$r['receipt_no']}", null, $r['reviewer_name'], (int)$r['lot_id'], date('Y-m-d H:i:s', strtotime($r['created_at']) + 1800));
        }
        foreach (db_all("SELECT r.*, l.name FROM reservations r JOIN parking_lots l ON l.id = r.lot_id WHERE r.status IN ('Completed', 'No-show')") as $r) {
            $where = "{$r['plate_number']} · {$r['name']}";
            $log('reservation', 'Reservation made', $where, "{$r['code']} · arrival " . when($r['arrival_at']), $c, 'Jamie Cruz', (int)$r['lot_id'], $r['created_at']);
            $r['status'] === 'Completed'
                ? $log('reservation', 'Reservation confirmed', $where, $r['code'], (int)$r['confirmed_by'], 'Chris Reyes', (int)$r['lot_id'], $r['confirmed_at'])
                : $log('reservation', 'No-show released', $where, $r['code'], null, 'System', (int)$r['lot_id'], $r['expires_at']);
        }
        return (string)$proof['receipt_no'];
    });
} catch (Throwable $ex) {
    foreach ($written as $file) {
        @unlink(DOCUMENT_DIR . '/' . $file);
    }
    fwrite(STDERR, 'The demo data could not be loaded, so nothing was changed: ' . $ex->getMessage() . "\n");
    exit(1);
}

echo "Demo data loaded. Every demo password is $pw\n"
    . "Super Admin: admin@parkwise.test · Owners: owner@parkwise.test, owner2@parkwise.test · Driver: customer@parkwise.test\n"
    . "Guards sign in with Parking Guard on the sign-in page: Pilar Street Parking + \"Chris Reyes\", or Tetuan Parking Deck + \"Dana Lim\", each with gate PIN 1234, during their shift.\n"
    . "(Chris Reyes and Pat Santos can also sign in with guard@parkwise.test and guard2@parkwise.test.)\n"
    . "customer@parkwise.test holds plate ABC 1234 and a reservation at Pilar Street Parking in about 2 hours.\n"
    . "Drivers need no account. To try Find My Receipt and reviews: receipt $receipt, plate ABC 1234 (Pilar Street Parking)\n"
    . ($existing ? "The $existing account" . ($existing === 1 ? '' : 's') . " already in the database " . ($existing === 1 ? 'was' : 'were') . " not changed.\n" : '');
