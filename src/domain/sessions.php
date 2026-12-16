<?php
declare(strict_types=1);

/**
 * Vehicle entries and exits.
 *
 * Every change to a lot's active vehicles first locks that lot's row, then counts, then writes,
 * all in one transaction. Simultaneous guards therefore queue per lot and can never exceed capacity.
 * The unique key on (lot_id, active_plate) is a second, database-level guard against duplicates.
 */

/** Pricing rule fields copied onto each session at entry. */
const RATE_FIELDS = ['hourly_rate', 'initial_hours', 'initial_fee', 'grace_minutes', 'daily_max'];

/**
 * Started hours are charged in full. The initial fee covers the first initial_hours.
 * With a daily maximum, each 24-hour block is priced separately and capped.
 * Amounts are computed in centavos to avoid rounding drift.
 * @return array{hours:int, amount:float}
 */
function parking_fee(array $rate, int $seconds): array {
    $seconds = max(0, $seconds);
    $hours = max(1, (int)ceil($seconds / 3600));
    $grace = (int)$rate['grace_minutes'] * 60;
    if ($grace > 0 && $seconds <= $grace) {
        return ['hours' => 0, 'amount' => 0.0];
    }
    $cents = static fn(mixed $v): int => (int)round((float)$v * 100);
    $block = static fn(int $h): int => $h <= 0 ? 0
        : $cents($rate['initial_fee']) + max(0, $h - (int)$rate['initial_hours']) * $cents($rate['hourly_rate']);
    if ($rate['daily_max'] === null) {
        $total = $block($hours);
    } else {
        $cap = $cents($rate['daily_max']);
        $total = intdiv($hours, 24) * min($cap, $block(24)) + min($cap, $block($hours % 24));
    }
    return ['hours' => $hours, 'amount' => $total / 100];
}

/** Human-readable pricing rules. @return string[] */
function rate_rules(array $r): array {
    $rules = [money($r['initial_fee']) . ' for the first ' . ((int)$r['initial_hours'] === 1 ? 'hour' : (int)$r['initial_hours'] . ' hours'),
        money($r['hourly_rate']) . ' for each succeeding hour or part of an hour'];
    if ((int)$r['grace_minutes'] > 0) {
        $rules[] = 'Free when leaving within ' . (int)$r['grace_minutes'] . ' minutes';
    }
    if ($r['daily_max'] !== null) {
        $rules[] = 'Maximum of ' . money($r['daily_max']) . ' per 24 hours';
    }
    return $rules;
}

function rate_short(array $r): string {
    $first = '₱' . rtrim(rtrim(number_format((float)$r['initial_fee'], 2), '0'), '.');
    $next = '₱' . rtrim(rtrim(number_format((float)$r['hourly_rate'], 2), '0'), '.');
    if ((int)$r['initial_hours'] === 1 && (float)$r['initial_fee'] === (float)$r['hourly_rate']) {
        return $next . '/hr';
    }
    return $first . ' first ' . (int)$r['initial_hours'] . ((int)$r['initial_hours'] === 1 ? ' hr' : ' hrs') . ', then ' . $next . '/hr';
}

function active_count(int $lotId, ?string $type = null): int {
    return (int)($type === null
        ? db_value("SELECT COUNT(*) FROM parking_sessions WHERE lot_id = ? AND status = 'Active'", [$lotId])
        : db_value("SELECT COUNT(*) FROM parking_sessions WHERE lot_id = ? AND status = 'Active' AND vehicle_type = ?", [$lotId, $type]));
}

function lock_lot(int $lotId): array {
    $lot = db_one('SELECT l.*, u.status AS owner_status FROM parking_lots l JOIN users u ON u.id = l.owner_id WHERE l.id = ? FOR UPDATE', [$lotId])
        ?? throw new UserError('This parking business no longer exists.');
    if ($lot['removed_at']) {
        throw new UserError("{$lot['name']} was removed by its owner, so it no longer records vehicles.");
    }
    return $lot;
}

/** @return array the new session */
function record_entry(int $lotId, array $guard, string $plateInput, string $type = 'Car'): array {
    $plate = clean_plate($plateInput);
    $key = plate_key($plate);
    if (!in_array($type, VEHICLE_CLASSES, true)) {
        throw new UserError('Select the vehicle type.');
    }
    try {
        $id = db_transaction(function () use ($lotId, $guard, $plate, $key, $type): int {
            $lot = lock_lot($lotId);
            require_active_assignment((int)$guard['id'], $lotId, 'Entrance');
            if ($lot['approval_status'] !== 'Approved' || !in_array($lot['owner_status'], LOGIN_ALLOWED, true)) {
                throw new UserError('This parking business is not approved to accept vehicles.');
            }
            if ($lot['is_closed']) {
                throw new UserError('This parking business is temporarily closed. Entries are not accepted.');
            }
            if (db_value("SELECT id FROM parking_sessions WHERE lot_id = ? AND plate_key = ? AND status = 'Active'", [$lotId, $key])) {
                throw new UserError("$plate is already parked here. Record its exit first.");
            }
            // A reserved vehicle: its reservation is confirmed with this entry and it may use its own held space,
            // never one held for another customer. Arriving before its hold starts, it needs a free space like a walk-in.
            $reservation = db_one("SELECT * FROM reservations WHERE lot_id = ? AND plate_key = ? AND status = 'Pending' AND expires_at > NOW() FOR UPDATE", [$lotId, $key]);
            if ($reservation) {
                $type = $reservation['vehicle_type'];
            }
            $plural = strtolower(VEHICLE_PLURALS[$type]);
            $rate = db_one('SELECT * FROM lot_rates WHERE lot_id = ? AND vehicle_type = ?', [$lotId, $type])
                ?? throw new UserError("This parking business does not accept $plural.");
            $rate['grace_minutes'] = $lot['grace_minutes'];
            $parked = active_count($lotId, $type);
            $held = reserved_count($lotId, $type, (int)($reservation['id'] ?? 0));
            if ($parked + $held >= (int)$rate['capacity']) {
                throw new UserError($parked >= (int)$rate['capacity'] ? "No " . strtolower($type) . " spaces left. The facility is full for $plural."
                    : "No " . strtolower($type) . " spaces left for walk-ins: " . vehicle_count($held, $type) . ' reserved for arriving customers.');
            }
            $cols = implode(', ', RATE_FIELDS);
            // A reserved visit carries the reservation fee agreed at booking; it is added to the bill at exit.
            db_run("INSERT INTO parking_sessions (lot_id, plate_number, vehicle_type, plate_key, time_in, recorded_by, guard_in_id, reservation_fee, $cols)
                    VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?)",
                [$lotId, $plate, $type, $key, $guard['full_name'], $guard['id'], $reservation['reservation_fee'] ?? 0, ...array_map(static fn($f) => $rate[$f], RATE_FIELDS)]);
            $id = (int)db()->lastInsertId();
            if ($reservation) {
                db_run("UPDATE reservations SET status = 'Confirmed', session_id = ?, confirmed_by = ?, confirmed_at = NOW() WHERE id = ?", [$id, $guard['id'], $reservation['id']]);
                log_activity('reservation', 'Reservation confirmed', "$plate · {$lot['name']}", $reservation['code'], ['lot_id' => $lotId], $guard);
            }
            log_activity('parking', 'Vehicle entry', "$plate · {$lot['name']}", $type . ($reservation ? " · reservation {$reservation['code']}" : ''), ['lot_id' => $lotId], $guard);
            notify_vehicle_owner($key, (string)db_value('SELECT time_in FROM parking_sessions WHERE id = ?', [$id]),
                'Vehicle entry recorded', "$plate entered {$lot['name']}.");
            if (active_count($lotId, $type) >= (int)$rate['capacity']) {
                notify((int)$lot['owner_id'], 'business', "{$lot['name']}: " . strtolower($type) . ' spaces full', "All {$rate['capacity']} " . strtolower($type) . ' spaces are occupied.', url('owner/business', ['id' => $lotId]));
            }
            return $id;
        });
    } catch (PDOException $ex) {
        if (($ex->errorInfo[1] ?? 0) === 1062) {
            throw new UserError("$plate is already parked here. Record its exit first.");
        }
        throw $ex;
    }
    return find_session($id);
}

/** Completes an active session. A second attempt finds no active row and is refused. */
/** Payment methods at the gate. Cash records the amount handed over, so the receipt shows the change. */
const PAYMENT_METHODS = ['Cash', 'GCash'];

/**
 * The payment checked against the final fee: [method, amount received]. Cash needs at least the fee; GCash is the fee.
 * @param array{method?: ?string, received?: mixed} $payment
 */
function checked_payment(array $payment, float $fee): array {
    $method = $payment['method'] ?? null;
    if ($method === null) {
        return [null, null];
    }
    if (!in_array($method, PAYMENT_METHODS, true)) {
        throw new UserError('Choose how the fee was paid: Cash or GCash.');
    }
    if ($method === 'GCash') {
        return ['GCash', $fee];
    }
    $received = filter_var($payment['received'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($received === false || $received < $fee || $received > 100000) {
        throw new UserError('Enter the cash received. The fee is ' . money($fee) . ($received !== false && $received < $fee ? ', more than the ' . money($received) . ' entered.' : '.'));
    }
    return ['Cash', round($received, 2)];
}

function record_exit(int $sessionId, int $lotId, array $guard, bool $paid, array $payment = []): array {
    db_transaction(function () use ($sessionId, $lotId, $guard, $paid, $payment): void {
        $lot = lock_lot($lotId);
        require_active_assignment((int)$guard['id'], $lotId, 'Exit');
        $s = db_one('SELECT *, NOW() AS db_now FROM parking_sessions WHERE id = ? AND lot_id = ? FOR UPDATE', [$sessionId, $lotId]);
        if (!$s) {
            throw new UserError('No parking record was found at this business.');
        }
        if ($s['status'] !== 'Active') {
            throw new UserError("The exit of {$s['plate_number']} was already processed.");
        }
        $out = max($s['db_now'], $s['time_in']);
        $fee = parking_fee($s, strtotime($out) - strtotime($s['time_in']));
        $fee['amount'] = round($fee['amount'] + (float)$s['reservation_fee'], 2);
        // Checked before anything is written: too little cash leaves the vehicle parked
        $pay = $paid ? checked_payment($payment, $fee['amount']) : [null, null];
        db_run("UPDATE parking_sessions SET status = 'Completed', time_out = ?, hours = ?, total_amount = ?, guard_out_id = ?, recorded_out_by = ? WHERE id = ?",
            [$out, $fee['hours'], $fee['amount'], $guard['id'], $guard['full_name'], $sessionId]);
        if ($paid) {
            mark_paid($sessionId, ...$pay);
        }
        db_run("UPDATE reservations SET status = 'Completed' WHERE session_id = ? AND status = 'Confirmed'", [$sessionId]);
        log_activity('parking', 'Vehicle exit', "{$s['plate_number']} · {$lot['name']}", money($fee['amount']), ['lot_id' => $lotId], $guard);
        notify_vehicle_owner($s['plate_key'], $s['time_in'], 'Vehicle exit recorded',
            "{$s['plate_number']} left {$lot['name']}. Fee " . money($fee['amount']) . ($paid ? ', paid.' : ', payment pending.'));
    });
    return find_session($sessionId);
}

/**
 * Receipt numbers look like PW-20261204-000123-K7QX. The visit number keeps them unique; the random
 * ending stops anyone who knows a plate number from guessing receipt numbers to look up that car's visits.
 */
function receipt_suffix(): string {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O or 1/I, so it is easy to type from a printed receipt
    $out = '';
    for ($i = 0; $i < 4; $i++) {
        $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $out;
}

function mark_paid(int $sessionId, ?string $method = null, ?float $received = null): void {
    db_run("UPDATE parking_sessions SET is_paid = 1, paid_at = NOW(), payment_method = ?, amount_received = ?,
            receipt_no = CONCAT('PW-', DATE_FORMAT(NOW(), '%Y%m%d'), '-', LPAD(id, 6, '0'), '-', ?)
            WHERE id = ? AND status = 'Completed' AND is_paid = 0", [$method, $received, receipt_suffix(), $sessionId]);
}

function confirm_payment(int $sessionId, int $lotId, array $guard, array $payment = []): array {
    db_transaction(function () use ($sessionId, $lotId, $guard, $payment): void {
        $lot = lock_lot($lotId);
        require_active_assignment((int)$guard['id'], $lotId, 'Exit');
        $s = db_one('SELECT * FROM parking_sessions WHERE id = ? AND lot_id = ? FOR UPDATE', [$sessionId, $lotId]);
        if (!$s || $s['status'] !== 'Completed') {
            throw new UserError('Payment can only be confirmed after the exit is recorded.');
        }
        if ($s['is_paid']) {
            throw new UserError('Payment was already confirmed.');
        }
        mark_paid($sessionId, ...checked_payment($payment, (float)$s['total_amount']));
        log_activity('parking', 'Payment confirmed', "{$s['plate_number']} · {$lot['name']}", money($s['total_amount']), ['lot_id' => $lotId], $guard);
    });
    return find_session($sessionId);
}

/** Owner correction for a mistyped entry. The row is kept for the record. */
function void_session(int $sessionId, int $lotId, array $owner, string $reason): void {
    if (mb_strlen($reason) < 5 || mb_strlen($reason) > 255) {
        throw new UserError('Give a reason of 5 to 255 characters.');
    }
    db_transaction(function () use ($sessionId, $lotId, $owner, $reason): void {
        $lot = lock_lot($lotId);
        $s = db_one('SELECT * FROM parking_sessions WHERE id = ? AND lot_id = ? FOR UPDATE', [$sessionId, $lotId]);
        if (!$s || $s['status'] !== 'Active') {
            throw new UserError('Only vehicles that are currently parked can be voided.');
        }
        db_run("UPDATE parking_sessions SET status = 'Voided', void_reason = ? WHERE id = ?", [$reason, $sessionId]);
        // A voided entry cannot count as the customer's arrival.
        db_run("UPDATE reservations SET status = 'Cancelled', cancelled_at = NOW() WHERE session_id = ? AND status = 'Confirmed'", [$sessionId]);
        log_activity('parking', 'Entry voided', "{$s['plate_number']} · {$lot['name']}", $reason, ['lot_id' => $lotId], $owner);
    });
}

function find_session(int $id): ?array {
    return db_one('SELECT s.*, l.name AS lot_name, l.address AS lot_address, (SELECT v.code FROM reservations v WHERE v.session_id = s.id) AS reservation_code
        FROM parking_sessions s JOIN parking_lots l ON l.id = s.lot_id WHERE s.id = ?', [$id]);
}

/** Filters shared by the owner and guard record tables. @return array{0:string,1:array,2:string} from/where, params, order */
function session_filters(int $lotId): array {
    $where = 's.lot_id = ?';
    $params = [$lotId];
    if (($q = plate_key(query('q'))) !== '') {
        $where .= ' AND s.plate_key LIKE ?';
        $params[] = like($q);
    }
    if (in_array($vt = query('vehicle'), VEHICLE_CLASSES, true)) {
        $where .= ' AND s.vehicle_type = ?';
        $params[] = $vt;
    }
    if (in_array($st = query('status'), ['Active', 'Completed', 'Voided'], true)) {
        $where .= ' AND s.status = ?';
        $params[] = $st;
    }
    if ($from = valid_date(query('from'))) {
        $where .= ' AND s.time_in >= ?';
        $params[] = $from;
    }
    if ($to = valid_date(query('to'))) {
        $where .= ' AND s.time_in < ? + INTERVAL 1 DAY';
        $params[] = $to;
    }
    $order = ['oldest' => 's.time_in ASC, s.id ASC', 'fee' => 's.total_amount DESC, s.id DESC', 'plate' => 's.plate_key, s.id DESC',
        'exit' => 's.time_out DESC, s.id DESC'][query('sort')] ?? 's.time_in DESC, s.id DESC';
    return ["FROM parking_sessions s WHERE $where", $params, $order];
}

/** Entries, exits and fees per day for a date range, with zero-filled days. */
function daily_activity(int $lotId, string $from, string $to): array {
    $days = [];
    for ($t = strtotime($from); $t <= strtotime($to); $t = strtotime('+1 day', $t)) {
        $days[date('Y-m-d', $t)] = ['entries' => 0, 'exits' => 0, 'fees' => 0.0, 'paid' => 0.0];
    }
    foreach (db_all("SELECT DATE(time_in) d, COUNT(*) n FROM parking_sessions WHERE lot_id = ? AND status <> 'Voided'
            AND time_in >= ? AND time_in < ? + INTERVAL 1 DAY GROUP BY d", [$lotId, $from, $to]) as $r) {
        $days[$r['d']]['entries'] = (int)$r['n'];
    }
    foreach (db_all("SELECT DATE(time_out) d, COUNT(*) n, SUM(total_amount) fees, SUM(IF(is_paid, total_amount, 0)) paid FROM parking_sessions
            WHERE lot_id = ? AND status = 'Completed' AND time_out >= ? AND time_out < ? + INTERVAL 1 DAY GROUP BY d", [$lotId, $from, $to]) as $r) {
        $days[$r['d']]['exits'] = (int)$r['n'];
        $days[$r['d']]['fees'] = (float)$r['fees'];
        $days[$r['d']]['paid'] = (float)$r['paid'];
    }
    return $days;
}

/** Completed visits and fees per vehicle type for a date range (by exit date). */
function type_breakdown(int $lotId, string $from, string $to): array {
    return db_all("SELECT vehicle_type, COUNT(*) AS visits, SUM(total_amount) AS fees, SUM(IF(is_paid, total_amount, 0)) AS paid
        FROM parking_sessions WHERE lot_id = ? AND status = 'Completed' AND time_out >= ? AND time_out < ? + INTERVAL 1 DAY
        GROUP BY vehicle_type ORDER BY vehicle_type", [$lotId, $from, $to]);
}

function lot_today(int $lotId): array {
    return daily_activity($lotId, date('Y-m-d'), date('Y-m-d'))[date('Y-m-d')];
}

function find_session_by_receipt(string $receiptNo): ?array {
    return db_one('SELECT s.*, l.name AS lot_name, l.address AS lot_address FROM parking_sessions s JOIN parking_lots l ON l.id = s.lot_id
        WHERE s.receipt_no = ? AND s.is_paid = 1', [$receiptNo]);
}
