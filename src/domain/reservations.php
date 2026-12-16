<?php
declare(strict_types=1);

/**
 * Reservations. Spaces are counted, not numbered: a Pending reservation takes one space of its vehicle type from
 * RESERVATION_LEAD_MINUTES before the arrival time until expires_at (arrival + grace period + any extension).
 * Before that, walk-ins can use the space. The guard confirms the arrival, which records the visit; a reservation
 * nobody confirmed by expires_at becomes a No-show and its space is free again.
 *
 * Availability is computed from the timestamps, so it is right even when release_due_reservations() has not run yet.
 */

const RESERVATION_LEAD_MINUTES = 60;
const RESERVATION_MIN_AHEAD = 15;
const RESERVATION_MAX_AHEAD_HOURS = 24;
const RESERVATION_EXTENSION = 10;
const RESERVATION_REMINDER_MINUTES = 10;
const NO_SHOW_LIMIT = 3;
const NO_SHOW_DAYS = 30;
const NO_SHOW_BLOCK_DAYS = 7;
const MAX_PENDING_PER_ACCOUNT = 2;
const RESERVATION_TONES = ['Pending' => 'blue', 'Confirmed' => 'green', 'Completed' => 'grey', 'Cancelled' => 'grey', 'No-show' => 'red'];
/** What each status means to people. Nobody accepts a booking by hand: it is reserved at once, and the guard confirms the arrival. */
const RESERVATION_LABELS = ['Pending' => 'Reserved', 'Confirmed' => 'Arrived', 'Completed' => 'Completed', 'Cancelled' => 'Cancelled', 'No-show' => 'No-show'];
/** The owner's reservation filter: key => [label, statuses]. Bookings are never accepted by hand: the guard confirms the arrival. */
const RESERVATION_GROUPS = ['pending' => ['Waiting for Arrival', ['Pending']], 'accepted' => ['Arrived', ['Confirmed', 'Completed']], 'rejected' => ['Cancelled or No-show', ['Cancelled', 'No-show']]];
/** Notice endings for customers whose reservation the business or the system cancelled; they follow the business name. */
const CLOSED_RESERVATION_NOTE = 'closed temporarily, so this reservation was cancelled. You can book elsewhere.';
const REMOVED_RESERVATION_NOTE = 'was removed by its owner, so this reservation was cancelled. You can book elsewhere.';
const UNAVAILABLE_RESERVATION_NOTE = 'is not taking reservations right now, so this reservation was cancelled. You can book elsewhere.';

/** SQL condition: a Pending reservation that takes a space right now. Use with the alias v. */
function reservation_holds_sql(): string {
    return "v.status = 'Pending' AND v.arrival_at <= NOW() + INTERVAL " . RESERVATION_LEAD_MINUTES . ' MINUTE AND v.expires_at > NOW()';
}

/** Spaces of one type taken by reservations right now, optionally leaving one reservation out. */
function reserved_count(int $lotId, string $type, int $exceptId = 0): int {
    return (int)db_value('SELECT COUNT(*) FROM reservations v WHERE v.lot_id = ? AND v.vehicle_type = ? AND v.id <> ? AND ' . reservation_holds_sql(), [$lotId, $type, $exceptId]);
}

/** How many spaces of each type may be reserved at once, as the owner set it. 0 means no reservations for that type. */
function reservable_spaces(array $lot, string $type): int {
    return (int)($lot['rates'][$type]['reserve_slots'] ?? 0);
}

/** Vehicle types a business takes reservations for: type => reservable spaces. */
function reservable_types(array $lot): array {
    if ($lot['is_closed'] || $lot['approval_status'] !== 'Approved') {
        return [];
    }
    $out = [];
    foreach (array_keys($lot['rates']) as $type) {
        if ($n = reservable_spaces($lot, $type)) {
            $out[$type] = $n;
        }
    }
    return $out;
}

/**
 * Why the signed-in person cannot reserve at a business that takes reservations, as a short button label; null when
 * they can (or for a guest, who is asked to sign in). A full business still opens the form, which explains the times.
 */
function reserve_blocked_reason(array $lot): ?string {
    if (!reservable_types($lot)) {
        return 'No Reservations Here';
    }
    $u = current_user();
    if (!$u) {
        return null;
    }
    if ((int)$lot['owner_id'] === (int)$u['id']) {
        return 'Your Business: Drivers Reserve Here';
    }
    return is_customer() ? null : 'Driver Accounts Reserve';
}

/** A reserve button that cannot be used: visible reason as its text, announced as unavailable. */
function reserve_blocked_button(string $reason, string $class = 'btn'): string {
    return '<button type="button" class="' . e($class) . ' is-disabled" disabled aria-disabled="true" title="' . e($reason) . '">' . icon('calendar', 15) . e($reason) . '</button>';
}

function reservation_badge(string $status): string {
    return badge(RESERVATION_LABELS[$status] ?? $status, RESERVATION_TONES[$status] ?? 'grey');
}

/** PW- and five characters from the receipt alphabet (no 0/O, 1/I), e.g. PW-7K3Q9. */
function reservation_code(): string {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = 'PW-';
    for ($i = 0; $i < 5; $i++) {
        $code .= $alphabet[random_int(0, 31)];
    }
    return $code;
}

function find_reservation(int $id): ?array {
    return db_one('SELECT v.*, l.name AS lot_name, l.address AS lot_address FROM reservations v JOIN parking_lots l ON l.id = v.lot_id WHERE v.id = ?', [$id]);
}

/** The customer's own reservation, or 404. */
function own_reservation(int $userId, int $id): array {
    $r = find_reservation($id);
    if (!$r || (int)$r['user_id'] !== $userId) {
        throw new HttpError(404, 'Reservation not found.');
    }
    return $r;
}

/** Until when a plate or an account may not reserve after too many no-shows; null when allowed. */
function reservation_blocked_until(string $plateKey, int $userId): ?string {
    $row = db_one("SELECT COUNT(*) n, MAX(expires_at) last FROM reservations WHERE status = 'No-show' AND expires_at > NOW() - INTERVAL " . NO_SHOW_DAYS . ' DAY
        AND (plate_key = ? OR user_id = ?)', [$plateKey, $userId]);
    if ((int)$row['n'] < NO_SHOW_LIMIT) {
        return null;
    }
    $until = date('Y-m-d H:i:s', strtotime($row['last']) + NO_SHOW_BLOCK_DAYS * 86400);
    return $until > date('Y-m-d H:i:s') ? $until : null;
}

/**
 * Books a space. $in: vehicle_type, plate, first_name, middle_name, last_name, phone, arrival ("Y-m-d\TH:i").
 * @throws UserError with the field it belongs to in $ex->field when there is one
 * @return array the reservation
 */
function book_reservation(array $user, int $lotId, array $in): array {
    $fail = static fn(string $field, string $message) => throw new ReservationError($field, $message);
    $lot = find_public_lot($lotId) ?? throw new HttpError(404, 'This parking business is not available.');
    if ($lot['owner_id'] === (int)$user['id']) {
        $fail('', 'You cannot reserve at your own business.');
    }
    $type = (string)($in['vehicle_type'] ?? '');
    $types = reservable_types($lot);
    if (!$types) {
        $fail('', 'This business does not take reservations right now.');
    }
    if (!isset($types[$type])) {
        $fail('vehicle_type', 'Choose a vehicle type this business takes reservations for.');
    }
    try {
        $plate = clean_plate((string)($in['plate'] ?? ''));
    } catch (UserError $ex) {
        $fail('plate', $ex->getMessage());
    }
    $key = plate_key($plate);
    $name = ['first' => trim((string)($in['first_name'] ?? '')), 'middle' => trim((string)($in['middle_name'] ?? '')), 'last' => trim((string)($in['last_name'] ?? ''))];
    foreach (name_errors($name) as $field => $message) {
        $fail($field, $message);
    }
    $phone = trim((string)($in['phone'] ?? ''));
    if (!valid_mobile($phone)) {
        $fail('phone', MOBILE_HINT);
    }
    $arrival = DateTime::createFromFormat('!Y-m-d\TH:i', (string)($in['arrival'] ?? '')) ?: DateTime::createFromFormat('!Y-m-d H:i', (string)($in['arrival'] ?? ''));
    if (!$arrival) {
        $fail('arrival', 'Enter the arrival date and time.');
    }
    $at = $arrival->getTimestamp();
    if ($at < time() + RESERVATION_MIN_AHEAD * 60 - 60 || $at > time() + RESERVATION_MAX_AHEAD_HOURS * 3600) {
        $fail('arrival', 'Choose an arrival time from ' . RESERVATION_MIN_AHEAD . ' minutes to ' . RESERVATION_MAX_AHEAD_HOURS . ' hours from now.');
    }
    if (!is_open_at($lot, $at)) {
        $fail('arrival', "{$lot['name']} is closed at that time (" . hours_label($lot) . ').');
    }
    if ($until = reservation_blocked_until($key, (int)$user['id'])) {
        $fail('', 'After ' . NO_SHOW_LIMIT . ' no-shows in ' . NO_SHOW_DAYS . ' days, reservations are paused until ' . when($until) . '. You can still walk in.');
    }
    if ((int)db_value("SELECT COUNT(*) FROM reservations WHERE user_id = ? AND status = 'Pending'", [$user['id']]) >= MAX_PENDING_PER_ACCOUNT) {
        $fail('', 'You can have up to ' . MAX_PENDING_PER_ACCOUNT . ' upcoming reservations. Cancel one or wait until it is used.');
    }
    $arrivalAt = date('Y-m-d H:i:00', $at);
    $grace = (int)$lot['reservation_grace'];
    $fee = $lot['reservation_fee'];
    try {
        $id = db_transaction(function () use ($lot, $user, $type, $plate, $key, $name, $phone, $arrivalAt, $grace, $fee, $types, $fail): int {
            lock_lot($lot['id']);
            if (db_value("SELECT 1 FROM reservations WHERE active_plate = ?", [$key])) {
                $fail('plate', "$plate already has an upcoming reservation. Cancel it first.");
            }
            // Reservations whose hold could overlap this one's, counting a possible extension.
            $start = "? - INTERVAL " . RESERVATION_LEAD_MINUTES . ' MINUTE';
            $end = '? + INTERVAL ' . ($grace + RESERVATION_EXTENSION) . ' MINUTE';
            $overlapping = (int)db_value("SELECT COUNT(*) FROM reservations WHERE lot_id = ? AND vehicle_type = ? AND status = 'Pending'
                    AND arrival_at - INTERVAL " . RESERVATION_LEAD_MINUTES . " MINUTE < $end AND expires_at > $start",
                [$lot['id'], $type, $arrivalAt, $arrivalAt]);
            if ($overlapping >= $types[$type]) {
                $fail('arrival', 'All ' . $types[$type] . ' reservable ' . strtolower(VEHICLE_PLURALS[$type]) . ' spaces are taken around that time. Choose another time, or walk in.');
            }
            // An arrival inside the hold window takes a space at once, so one must be free now.
            if (strtotime($arrivalAt) <= time() + RESERVATION_LEAD_MINUTES * 60) {
                $capacity = (int)db_value('SELECT capacity FROM lot_rates WHERE lot_id = ? AND vehicle_type = ?', [$lot['id'], $type]);
                if (active_count($lot['id'], $type) + reserved_count($lot['id'], $type) >= $capacity) {
                    $fail('arrival', 'No ' . strtolower($type) . ' space is free for that time. Choose a later time.');
                }
            }
            for ($try = 0; ; $try++) {
                try {
                    db_run('INSERT INTO reservations (code, user_id, lot_id, vehicle_type, plate_number, plate_key, first_name, middle_name, last_name, phone, arrival_at, grace_minutes, reservation_fee, expires_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ? + INTERVAL ? MINUTE)',
                        [reservation_code(), $user['id'], $lot['id'], $type, $plate, $key, $name['first'], $name['middle'] ?: null, $name['last'], $phone, $arrivalAt, $grace, $fee, $arrivalAt, $grace]);
                    break;
                } catch (PDOException $ex) {
                    // A repeated code: draw another. A repeated plate is reported below.
                    if (($ex->errorInfo[1] ?? 0) !== 1062 || !str_contains($ex->getMessage(), 'uq_reservation_code') || $try >= 5) {
                        throw $ex;
                    }
                }
            }
            return (int)db()->lastInsertId();
        });
    } catch (PDOException $ex) {
        if (($ex->errorInfo[1] ?? 0) === 1062) {
            $fail('plate', "$plate already has an upcoming reservation. Cancel it first.");
        }
        throw $ex;
    }
    $r = find_reservation($id);
    log_activity('reservation', 'Reservation made', "$plate · {$lot['name']}", "{$r['code']} · arrival " . when($r['arrival_at']), ['lot_id' => $lot['id']], $user);
    notify((int)$user['id'], 'reservation', "Reservation {$r['code']} is booked",
        "{$lot['name']}, " . when($r['arrival_at']) . '. Show the code to the guard; the space is held until ' . when($r['expires_at'], 'g:i A') . '.',
        url('customer/reservation', ['id' => $id]));
    return $r;
}

/** A reservation problem that belongs next to one form field ('' for the whole form). */
final class ReservationError extends UserError {
    public function __construct(public string $field, string $message) {
        parent::__construct($message);
    }
}

/** Customers cancel before the arrival time; the space is free at once. */
function cancel_reservation(array $user, int $id): array {
    $r = own_reservation((int)$user['id'], $id);
    $done = db_run("UPDATE reservations SET status = 'Cancelled', cancelled_at = NOW() WHERE id = ? AND status = 'Pending' AND arrival_at > NOW()", [$id])->rowCount();
    if (!$done) {
        throw new UserError($r['status'] === 'Pending' ? 'The arrival time has passed, so this reservation can no longer be cancelled.' : 'This reservation is no longer upcoming.');
    }
    log_activity('reservation', 'Reservation cancelled', "{$r['plate_number']} · {$r['lot_name']}", $r['code'], ['lot_id' => $r['lot_id']], $user);
    return find_reservation($id);
}

/** Once per reservation, before it expires: RESERVATION_EXTENSION more minutes. */
function extend_reservation(array $user, int $id): array {
    $r = own_reservation((int)$user['id'], $id);
    $done = db_run("UPDATE reservations SET extended_min = ?, expires_at = expires_at + INTERVAL ? MINUTE
        WHERE id = ? AND status = 'Pending' AND extended_min = 0 AND expires_at > NOW()", [RESERVATION_EXTENSION, RESERVATION_EXTENSION, $id])->rowCount();
    if (!$done) {
        throw new UserError($r['extended_min'] ? 'This reservation was already extended once.' : 'This reservation can no longer be extended.');
    }
    $r = find_reservation($id);
    log_activity('reservation', 'Reservation extended', "{$r['plate_number']} · {$r['lot_name']}", "{$r['code']} · until " . when($r['expires_at'], 'g:i A'), ['lot_id' => $r['lot_id']], $user);
    return $r;
}

/** A business that stops taking vehicles cancels its pending reservations and tells each customer. */
function cancel_lot_reservations(int $lotId, string $why): int {
    $n = 0;
    $name = '';
    foreach (db_all("SELECT v.*, l.name AS lot_name FROM reservations v JOIN parking_lots l ON l.id = v.lot_id WHERE v.lot_id = ? AND v.status = 'Pending'", [$lotId]) as $r) {
        if (db_run("UPDATE reservations SET status = 'Cancelled', cancelled_at = NOW() WHERE id = ? AND status = 'Pending'", [$r['id']])->rowCount()) {
            $n++;
            $name = $r['lot_name'];
            if ($r['user_id']) {
                notify((int)$r['user_id'], 'reservation', "Reservation {$r['code']} cancelled", "{$r['lot_name']} $why", url('customer/reservation', ['id' => $r['id']]));
            }
        }
    }
    if ($n) {
        log_activity('reservation', 'Reservations cancelled', $name, "$n upcoming · $why", ['lot_id' => $lotId]);
    }
    return $n;
}

/** When an account is suspended or revoked: its own upcoming reservations, and those at the businesses it owns. */
function cancel_account_reservations(int $userId): int {
    $n = db_run("UPDATE reservations SET status = 'Cancelled', cancelled_at = NOW() WHERE user_id = ? AND status = 'Pending'", [$userId])->rowCount();
    foreach (db_all('SELECT id FROM parking_lots WHERE owner_id = ?', [$userId]) as $l) {
        $n += cancel_lot_reservations((int)$l['id'], UNAVAILABLE_RESERVATION_NOTE);
    }
    return $n;
}

/**
 * Marks expired reservations as No-show and sends arrival reminders. Runs at the start of every request and from
 * bin/release-reservations.php; each row is claimed with a conditional UPDATE, so parallel runs never repeat one.
 * @return int no-shows released
 */
function release_due_reservations(): int {
    $released = 0;
    foreach (db_all("SELECT v.*, l.name AS lot_name FROM reservations v JOIN parking_lots l ON l.id = v.lot_id
            WHERE v.status = 'Pending' AND v.expires_at <= NOW() ORDER BY v.expires_at LIMIT 100") as $r) {
        if (!db_run("UPDATE reservations SET status = 'No-show' WHERE id = ? AND status = 'Pending' AND expires_at <= NOW()", [$r['id']])->rowCount()) {
            continue;
        }
        $released++;
        log_activity('reservation', 'No-show released', "{$r['plate_number']} · {$r['lot_name']}", $r['code'], ['lot_id' => $r['lot_id']], ['full_name' => 'System', 'id' => null]);
        if ($r['user_id']) {
            notify((int)$r['user_id'], 'reservation', "Reservation {$r['code']} released",
                "No arrival was confirmed at {$r['lot_name']} by " . when($r['expires_at'], 'g:i A') . '. After ' . NO_SHOW_LIMIT . ' no-shows in ' . NO_SHOW_DAYS
                . ' days, reservations pause for ' . NO_SHOW_BLOCK_DAYS . ' days.', url('customer/reservation', ['id' => $r['id']]));
        }
    }
    foreach (db_all("SELECT v.*, l.name AS lot_name FROM reservations v JOIN parking_lots l ON l.id = v.lot_id
            WHERE v.status = 'Pending' AND v.reminded_at IS NULL AND v.arrival_at <= NOW() + INTERVAL " . RESERVATION_REMINDER_MINUTES . ' MINUTE AND v.expires_at > NOW() LIMIT 100') as $r) {
        if (!db_run('UPDATE reservations SET reminded_at = NOW() WHERE id = ? AND reminded_at IS NULL', [$r['id']])->rowCount() || !$r['user_id']) {
            continue;
        }
        $capacity = (int)db_value('SELECT capacity FROM lot_rates WHERE lot_id = ? AND vehicle_type = ?', [$r['lot_id'], $r['vehicle_type']]);
        $full = active_count((int)$r['lot_id'], $r['vehicle_type']) >= $capacity;
        notify((int)$r['user_id'], 'reservation', "Arriving soon: {$r['lot_name']}", $full
            ? "Every space is taken right now. Your reservation gets the next one that frees up, before walk-ins. Code {$r['code']}."
            : "Your space is held until " . when($r['expires_at'], 'g:i A') . ". Show code {$r['code']} at the gate.", url('customer/reservation', ['id' => $r['id']]));
    }
    notify_guards_of_arrivals();
    return $released;
}

/**
 * Tells the active guards of a business, once per booking, that a reserved driver's arrival time has started and how long
 * the space is held. The guard terminal shows it as a pop-up; it also stays in the bell menu.
 */
function notify_guards_of_arrivals(): void {
    foreach (db_all("SELECT v.*, l.name AS lot_name FROM reservations v JOIN parking_lots l ON l.id = v.lot_id
            WHERE v.status = 'Pending' AND v.guards_notified_at IS NULL AND v.arrival_at <= NOW() AND v.expires_at > NOW() LIMIT 100") as $r) {
        if (!db_run('UPDATE reservations SET guards_notified_at = NOW() WHERE id = ? AND guards_notified_at IS NULL', [$r['id']])->rowCount()) {
            continue;
        }
        $guards = db_all("SELECT guard_id FROM guard_assignments WHERE lot_id = ? AND status = 'Active' AND duty IN ('Entrance','Both')", [$r['lot_id']]);
        foreach ($guards as $g) {
            notify((int)$g['guard_id'], 'reservation', "Reserved arrival: {$r['plate_number']}",
                "{$r['first_name']} {$r['last_name']}'s reservation {$r['code']} ({$r['vehicle_type']}) has started. The space is held until " . when($r['expires_at'], 'g:i A') . '.',
                url('guard/dashboard', ['lot' => $r['lot_id'], 'mode' => 'reservations', 'q' => $r['code']]));
        }
    }
}

/** Upcoming reservations of a business for the guard: Pending, arriving within RESERVATION_MAX_AHEAD_HOURS. */
function lot_upcoming_reservations(int $lotId, string $search = ''): array {
    $where = "v.lot_id = ? AND v.status = 'Pending' AND v.arrival_at <= NOW() + INTERVAL " . RESERVATION_MAX_AHEAD_HOURS . ' HOUR';
    $params = [$lotId];
    if ($search !== '') {
        $where .= ' AND (v.code = ? OR v.plate_key = ?)';
        array_push($params, strtoupper(preg_replace('/\s+/', '', $search)), plate_key($search));
    }
    return db_all("SELECT v.* FROM reservations v WHERE $where ORDER BY v.arrival_at", $params);
}

/** Guard confirms a reserved vehicle at the gate: the entry is recorded under its reservation. */
function confirm_reservation(int $reservationId, int $lotId, array $guard): array {
    $r = db_one("SELECT * FROM reservations WHERE id = ? AND lot_id = ?", [$reservationId, $lotId]) ?? throw new UserError('No reservation was found at this business.');
    if ($r['status'] !== 'Pending') {
        throw new UserError("Reservation {$r['code']} is " . strtolower($r['status']) . '.');
    }
    if (strtotime($r['expires_at']) <= time()) {
        throw new UserError("Reservation {$r['code']} expired at " . when($r['expires_at'], 'g:i A') . '. Record the vehicle as a walk-in if there is space.');
    }
    return record_entry($lotId, $guard, $r['plate_number'], $r['vehicle_type']);
}

/** Reservation figures of a business over a date range (by arrival date). */
function reservation_stats(int $lotId, string $from, string $to): array {
    $row = db_one("SELECT COUNT(*) total, SUM(status IN ('Confirmed','Completed')) arrived, SUM(status = 'No-show') no_shows, SUM(status = 'Cancelled') cancelled,
            SUM(status = 'Pending') pending FROM reservations WHERE lot_id = ? AND arrival_at >= ? AND arrival_at < ? + INTERVAL 1 DAY", [$lotId, $from, $to]);
    $decided = (int)$row['arrived'] + (int)$row['no_shows'];
    return array_map('intval', $row) + ['no_show_rate' => $decided ? (int)round($row['no_shows'] / $decided * 100) : null];
}

/**
 * What the reservation pop-up needs for a customer: their details to prefill (name, phone, their verified vehicle or
 * last reservation's plate), the arrival window, and whether they can book at all right now.
 * @return array{prefill: array, minArrival: string, maxArrival: string, blockedUntil: ?string, pending: int}
 */
function reservation_form(array $user): array {
    $uid = (int)$user['id'];
    $vehicle = customer_vehicles($uid)[0] ?? null;
    $last = db_one('SELECT * FROM reservations WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$uid]);
    // Earliest arrival, rounded up to the next 5 minutes; the suggested one is 15 minutes after that.
    $min = (int)ceil((time() + RESERVATION_MIN_AHEAD * 60) / 300) * 300;
    return [
        'prefill' => ['first_name' => $user['first_name'], 'middle_name' => (string)$user['middle_name'], 'last_name' => $user['last_name'],
            'phone' => $user['phone'] ?: ($last['phone'] ?? ''), 'plate' => $vehicle['plate_number'] ?? $last['plate_number'] ?? '',
            'vehicle_type' => $vehicle['vehicle_type'] ?? $last['vehicle_type'] ?? '', 'arrival' => date('Y-m-d\TH:i', $min + 900)],
        'minArrival' => date('Y-m-d\TH:i', $min),
        'maxArrival' => date('Y-m-d\TH:i', time() + RESERVATION_MAX_AHEAD_HOURS * 3600),
        'blockedUntil' => reservation_blocked_until('', $uid),
        'pending' => (int)db_value("SELECT COUNT(*) FROM reservations WHERE user_id = ? AND status = 'Pending'", [$uid]),
    ];
}
