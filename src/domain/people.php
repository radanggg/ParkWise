<?php
declare(strict_types=1);

/** Guards, vehicles, reviews, notifications, activity logs. */

// ---- Activity log and notifications ----

function log_activity(string $category, string $action, string $target, string $note = '', array $refs = [], ?array $actor = null): void {
    $actor ??= current_user();
    db_run('INSERT INTO activity_logs (actor, action, target, note, category, actor_id, target_user_id, lot_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$actor['full_name'] ?? 'System', $action, mb_substr($target, 0, 160), $note !== '' ? $note : null, $category,
         $actor['id'] ?? null, $refs['user_id'] ?? null, $refs['lot_id'] ?? null]);
}

function notify(int $userId, string $category, string $title, string $body = '', string $link = ''): void {
    if (db_value('SELECT 1 FROM notification_opt_outs WHERE user_id = ? AND category = ?', [$userId, $category])) {
        return;
    }
    db_run('INSERT INTO notifications (user_id, category, title, body, link) VALUES (?, ?, ?, ?, ?)',
        [$userId, $category, mb_substr($title, 0, 160), mb_substr($body, 0, 400), $link ?: null]);
}

function notify_admins(string $title, string $body, string $link): void {
    foreach (db_all("SELECT user_id FROM user_roles WHERE role = 'superadmin'") as $r) {
        notify((int)$r['user_id'], 'approval', $title, $body, $link);
    }
}

function unread_count(int $userId): int {
    return (int)db_value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
}

function recent_notifications(int $userId, int $limit = 5): array {
    return db_all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT ' . $limit, [$userId]);
}

// ---- Guards ----

/** What a guard handles at their post: vehicles coming in, going out, or both. Value => label. */
const GUARD_DUTIES = ['Entrance' => 'Entrance', 'Exit' => 'Exit', 'Both' => 'Entrance and Exit'];

/** Whether a duty covers entries ('Entrance') or exits ('Exit'). */
function duty_covers(string $duty, string $need): bool {
    return $duty === 'Both' || $duty === $need;
}

/** The guard works at this business; with $need ('Entrance' or 'Exit'), their post also handles that side of the gate. */
function require_active_assignment(int $guardId, int $lotId, ?string $need = null): void {
    $duty = db_value("SELECT a.duty FROM guard_assignments a JOIN users u ON u.id = a.guard_id
            JOIN user_roles r ON r.user_id = u.id AND r.role = 'guard'
            WHERE a.guard_id = ? AND a.lot_id = ? AND a.status = 'Active' AND u.status IN ('Active','Warned')", [$guardId, $lotId]);
    if (!$duty) {
        throw new UserError('You are not assigned to this parking business.');
    }
    if ($need && !duty_covers($duty, $need)) {
        throw new UserError($need === 'Entrance' ? 'Your post handles exits only. Vehicles are let in by the guard at the entrance.'
            : 'Your post handles entries only. Vehicles leave through the guard at the exit.');
    }
}

/** Lots a guard may work at now. */
function guard_lots(int $guardId): array {
    return find_lots("l.id IN (SELECT lot_id FROM guard_assignments WHERE guard_id = ? AND status = 'Active')", [$guardId]);
}

function lot_guards(int $lotId): array {
    return db_all("SELECT a.*, u.full_name, u.first_name, u.last_name, u.email, u.phone, u.photo, u.status AS account_status,
            (SELECT COUNT(*) FROM parking_sessions s WHERE s.lot_id = a.lot_id AND s.guard_in_id = a.guard_id AND s.time_in >= CURDATE()) AS entries_today
        FROM guard_assignments a JOIN users u ON u.id = a.guard_id WHERE a.lot_id = ? AND a.status <> 'Removed' ORDER BY u.full_name", [$lotId]);
}

/** Names are typed by hand at the gate: compare them without letter case, dots, commas or extra spaces. */
function person_key(string $name): string {
    $plain = (string)preg_replace('/[^\p{L}\p{N}\s-]/u', '', mb_strtolower($name));
    return trim((string)preg_replace('/\s+/u', ' ', $plain));
}

/** Contact numbers in any format: digits only, +63 written as 0. */
function phone_key(string $phone): string {
    $digits = (string)preg_replace('/\D/', '', $phone);
    return str_starts_with($digits, '63') && in_array(strlen($digits), [11, 12], true) ? '0' . substr($digits, 2) : $digits;
}

/** A Philippine mobile number: 0917 123 4567 or +63 917 123 4567 (11 digits from the 0). Spaces, dashes and brackets are fine. */
function valid_mobile(string $phone): bool {
    return (bool)preg_match('/^\+?[0-9 ()-]+$/', $phone) && (bool)preg_match('/^09\d{9}$/', phone_key($phone));
}

/** A business number: a mobile number, or a landline with its area code, e.g. 062 991 0000 or +63 62 991 0000. */
function valid_contact_number(string $phone): bool {
    return (bool)preg_match('/^\+?[0-9 ()-]+$/', $phone) && (bool)preg_match('/^0\d{9,10}$/', phone_key($phone));
}

const MOBILE_HINT = 'Enter a mobile number with 11 digits, like 0917 123 4567.';

/** The ways a guard's name can be typed at the gate: full name, or first and last name. */
function guard_name_keys(array $user): array {
    return array_unique([person_key((string)$user['full_name']), person_key($user['first_name'] . ' ' . $user['last_name'])]);
}

/** Shifts: working days and a start and end time; an end at or before the start runs past midnight. */
const WEEK_MINUTES = 7 * 1440;
/** Code of a UserError about overlapping shifts, so the form shows it beside the shift times. */
const SHIFT_CONFLICT = 409;
/** Code of a UserError for a wrong name or PIN at the gate: it counts against the sign-in limit. */
const GATE_WRONG = 401;
/** The gate opens this many minutes before a shift starts, and a signed-in guard may finish up this long after it ends. */
const GATE_EARLY_MINUTES = 30;
const GATE_LATE_MINUTES = 15;
/** Wrong PINs in a row before the guard's gate sign-in at that business locks, and for how long. */
const GATE_PIN_MAX_FAILED = 5;
const GATE_PIN_LOCK_MINUTES = 15;

/** Why a gate PIN cannot be used, or null. Owners set it: 4 to 6 digits. */
function pin_error(string $pin): ?string {
    return preg_match('/^\d{4,6}$/', $pin) ? null : 'Enter a PIN of 4 to 6 digits.';
}

/**
 * Whether $at falls inside the shift. The window can open $early minutes before the start and close $late minutes
 * after the end; a night shift that runs past Sunday midnight wraps into Monday.
 */
function on_shift(array $shift, int $early = 0, int $late = 0, ?int $at = null): bool {
    $at ??= time();
    $m = ((int)date('N', $at) - 1) * 1440 + (int)date('G', $at) * 60 + (int)date('i', $at);
    foreach (shift_ranges($shift) as [$from, $to]) {
        foreach ([-WEEK_MINUTES, 0, WEEK_MINUTES] as $wrap) {
            if ($m >= $from - $early + $wrap && $m < $to + $late + $wrap) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Guards on duty now at the given businesses: an Active assignment, inside the shift, and signed in at the gate
 * (a page opened within the guard idle timeout). @return array assignment rows with full_name
 */
function guards_on_duty(array $lotIds): array {
    if (!$lotIds) {
        return [];
    }
    $in = implode(',', array_fill(0, count($lotIds), '?'));
    $rows = db_all("SELECT a.*, u.full_name FROM guard_assignments a JOIN users u ON u.id = a.guard_id
        WHERE a.lot_id IN ($in) AND a.status = 'Active' AND a.last_active_at >= NOW() - INTERVAL ? SECOND", [...$lotIds, (int)config('guard_idle_timeout')]);
    return array_values(array_filter($rows, static fn(array $a): bool => on_shift(assignment_shift($a), 0, GATE_LATE_MINUTES)));
}

/**
 * The open hours of a business that no active guard's shift covers, over one week in 15-minute steps. Nobody records
 * entries then, so the live counts drift. @return array{hours: float, gaps: string[], more: int} the first gaps as
 * "Mon 4:00 PM – Tue 8:00 AM", and how many more there are
 */
function unguarded_hours(array $lot): array {
    $shifts = array_map('assignment_shift', db_all("SELECT * FROM guard_assignments WHERE lot_id = ? AND status = 'Active'", [$lot['id']]));
    $monday = strtotime('monday this week');
    $step = 15;
    $minutes = 0;
    $runs = [];
    $start = null;
    for ($m = 0; $m <= WEEK_MINUTES; $m += $step) {
        $ts = $monday + $m * 60;
        $gap = $m < WEEK_MINUTES && is_open_at($lot, $ts) && !array_filter($shifts, static fn(array $s): bool => on_shift($s, 0, 0, $ts));
        if ($gap) {
            $minutes += $step;
            $start ??= $ts;
        } elseif ($start !== null) {
            $runs[] = [$start, $ts];
            $start = null;
        }
    }
    $label = static fn(array $r): string => date('D g:i A', $r[0]) . ' – ' . (date('Ymd', $r[0]) === date('Ymd', $r[1]) ? date('g:i A', $r[1]) : date('D g:i A', $r[1]));
    return ['hours' => $minutes / 60, 'gaps' => array_map($label, array_slice($runs, 0, 3)), 'more' => max(0, count($runs) - 3)];
}

/** Sets or changes a guard's gate PIN at one business; it also lifts a lock from wrong PINs. */
function set_gate_pin(int $assignmentId, int $lotId, string $pin, array $owner): void {
    if ($why = pin_error($pin)) {
        throw new UserError($why);
    }
    $a = db_one('SELECT a.*, u.full_name, l.name AS lot_name FROM guard_assignments a JOIN users u ON u.id = a.guard_id JOIN parking_lots l ON l.id = a.lot_id
        WHERE a.id = ? AND a.lot_id = ?', [$assignmentId, $lotId]) ?? throw new UserError('This guard is not assigned to this business.');
    db_run('UPDATE guard_assignments SET gate_pin = ?, pin_failures = 0, pin_locked_until = NULL WHERE id = ?', [password_hash($pin, PASSWORD_DEFAULT), $assignmentId]);
    log_activity('guard', $a['gate_pin'] ? 'Gate PIN changed' : 'Gate PIN set', "{$a['full_name']} · {$a['lot_name']}", '', ['user_id' => $a['guard_id'], 'lot_id' => $lotId], $owner);
}

/**
 * Gate sign-in: the business, the guard's name and the PIN the owner set, inside the shift (from GATE_EARLY_MINUTES
 * before it starts). Wrong PINs lock that guard's sign-in at the business for a while. @return array the guard (users row)
 */
function gate_sign_in(int $lotId, string $typedName, string $pin): array {
    $guard = find_gate_guard($lotId, $typedName);
    $a = $guard ? db_one("SELECT * FROM guard_assignments WHERE guard_id = ? AND lot_id = ? AND status = 'Active'", [$guard['id'], $lotId]) : null;
    if ($a && $a['pin_locked_until'] && strtotime($a['pin_locked_until']) > time()) {
        throw new UserError('Too many wrong PINs. Try again after ' . when($a['pin_locked_until'], 'g:i A') . ', or ask the owner to set a new PIN.');
    }
    if ($a && !$a['gate_pin']) {
        throw new UserError('You have no gate PIN yet. Ask the owner to set one for you on the Guards page.');
    }
    if (!$a || !password_verify($pin, $a['gate_pin'])) {
        if ($a) {
            $fails = (int)$a['pin_failures'] + 1;
            $lock = $fails >= GATE_PIN_MAX_FAILED;
            db_run('UPDATE guard_assignments SET pin_failures = ?, pin_locked_until = ? WHERE id = ?',
                [$lock ? 0 : $fails, $lock ? date('Y-m-d H:i:s', time() + GATE_PIN_LOCK_MINUTES * 60) : null, $a['id']]);
        }
        throw new UserError('The name or PIN is wrong. Type your name as the owner entered it.', GATE_WRONG);
    }
    $shift = assignment_shift($a);
    if (!on_shift($shift, GATE_EARLY_MINUTES)) {
        throw new UserError('You are not on shift now. Your shift here is ' . shift_label($shift) . '. You can sign in from ' . GATE_EARLY_MINUTES . ' minutes before it starts.');
    }
    // A business closed all day today has no gate to keep (its shift may still be on the schedule)
    $lot = db_one('SELECT name, open_days, is_24h, opens_at, closes_at FROM parking_lots WHERE id = ?', [$lotId]);
    if (!in_array(date('D'), explode(',', (string)$lot['open_days']), true) && !is_open_at($lot, time())) {
        throw new UserError("{$lot['name']} is closed today (" . hours_label($lot) . '), so the gate terminal does not open.');
    }
    db_run('UPDATE guard_assignments SET pin_failures = 0, pin_locked_until = NULL, last_active_at = NOW() WHERE id = ?', [$a['id']]);
    db_run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$guard['id']]);
    return $guard;
}

/** The posted shift (shift_days[], shift_start, shift_end). @return array{0: array{days: string[], start: string, end: string}, 1: array errors} */
function shift_input(): array {
    $days = array_values(array_intersect(WEEK_DAYS, array_filter((array)($_POST['shift_days'] ?? []), 'is_string')));
    $shift = ['days' => $days, 'start' => input('shift_start'), 'end' => input('shift_end')];
    $err = $days ? [] : ['shift_days' => 'Choose the days of the shift.'];
    $time = '/^([01]\d|2[0-3]):[0-5]\d(:00)?$/';
    if (!preg_match($time, $shift['start']) || !preg_match($time, $shift['end'])) {
        $err['shift_start'] = 'Enter the start and end time of the shift.';
    } elseif (substr($shift['start'], 0, 5) === substr($shift['end'], 0, 5)) {
        $err['shift_start'] = 'A shift cannot start and end at the same time.';
    }
    $shift['start'] = substr($shift['start'], 0, 5);
    $shift['end'] = substr($shift['end'], 0, 5);
    return [$shift, $err];
}

/** A shift from an assignment row. */
function assignment_shift(array $a): array {
    return ['days' => $a['shift_days'] === '' ? [] : explode(',', $a['shift_days']), 'start' => substr($a['shift_start'], 0, 5), 'end' => substr($a['shift_end'], 0, 5)];
}

/** "Mon–Fri · 8:00 AM – 4:00 PM", "Every day · 10:00 PM – 6:00 AM". */
function shift_label(array $shift): string {
    $idx = array_map(static fn($d) => array_search($d, WEEK_DAYS, true), $shift['days']);
    sort($idx);
    $runs = [];
    foreach ($idx as $i) {
        if ($runs && end($runs)[1] === $i - 1) {
            $runs[count($runs) - 1][1] = $i;
        } else {
            $runs[] = [$i, $i];
        }
    }
    $days = count($idx) === 7 ? 'Every day' : implode(', ', array_map(static fn($r) => WEEK_DAYS[$r[0]] . ($r[1] > $r[0] ? ($r[1] - $r[0] > 1 ? '–' : ', ') . WEEK_DAYS[$r[1]] : ''), $runs));
    $t = static fn(string $hm): string => date('g:i A', strtotime("2000-01-01 $hm"));
    return $days . ' · ' . $t($shift['start']) . ' – ' . $t($shift['end']);
}

/** The minutes of the week a shift covers, as [from, to) ranges in 0..WEEK_MINUTES. */
function shift_ranges(array $shift): array {
    [$sh, $sm] = array_map('intval', explode(':', $shift['start']));
    [$eh, $em] = array_map('intval', explode(':', $shift['end']));
    $start = $sh * 60 + $sm;
    $length = ($eh * 60 + $em - $start + 1440) % 1440 ?: 1440;
    $out = [];
    foreach ($shift['days'] as $d) {
        $from = array_search($d, WEEK_DAYS, true) * 1440 + $start;
        $to = $from + $length;
        // Sunday night into Monday morning wraps around the week.
        if ($to > WEEK_MINUTES) {
            $out[] = [$from, WEEK_MINUTES];
            $out[] = [0, $to - WEEK_MINUTES];
        } else {
            $out[] = [$from, $to];
        }
    }
    return $out;
}

function shifts_overlap(array $a, array $b): bool {
    foreach (shift_ranges($a) as [$f1, $t1]) {
        foreach (shift_ranges($b) as [$f2, $t2]) {
            if ($f1 < $t2 && $f2 < $t1) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Why a shift cannot be given, or null. A guard works one place at a time: their shifts at this and every other
 * business (any owner) never overlap. At one business, one guard covers an entrance at a time.
 */
function shift_conflict(int $guardId, int $lotId, string $entrance, array $shift, int $exceptId = 0, string $duty = 'Both'): ?string {
    foreach (db_all("SELECT a.*, l.name AS lot_name FROM guard_assignments a JOIN parking_lots l ON l.id = a.lot_id
            WHERE a.guard_id = ? AND a.id <> ? AND a.status <> 'Removed'", [$guardId, $exceptId]) as $a) {
        if (shifts_overlap($shift, assignment_shift($a))) {
            return (int)$a['lot_id'] === $lotId ? 'This guard already has that time at this business.'
                : "This guard already works at {$a['lot_name']} then (" . shift_label(assignment_shift($a)) . '). Choose another day or time.';
        }
    }
    // One guard per side of a post at a time: an entrance guard and an exit guard can share East Wing.
    foreach (db_all("SELECT a.*, u.full_name FROM guard_assignments a JOIN users u ON u.id = a.guard_id
            WHERE a.lot_id = ? AND a.guard_id <> ? AND a.id <> ? AND a.status <> 'Removed' AND a.entrance = ?", [$lotId, $guardId, $exceptId, $entrance]) as $a) {
        $sameSide = $a['duty'] === 'Both' || $duty === 'Both' || $a['duty'] === $duty;
        if ($sameSide && shifts_overlap($shift, assignment_shift($a))) {
            return "{$a['full_name']} already covers the " . strtolower(GUARD_DUTIES[$a['duty']]) . " at $entrance then (" . shift_label(assignment_shift($a)) . '). Choose another post, duty, day or time.';
        }
    }
    return null;
}

/**
 * Adds a guard to a business by name and contact number. Guards have no email or password: they sign in at the
 * gate by choosing the business and typing their name. A guard already working elsewhere (same name and contact
 * number, for any owner) is the same person and now also works here; otherwise the guard is created.
 * @return array{guard_id:int, existing:bool, name:string}
 */
function assign_guard(int $lotId, array $owner, array $name, string $phone, string $entrance, array $shift, string $pin, string $duty = 'Both'): array {
    if ($why = pin_error($pin)) {
        throw new UserError($why);
    }
    if (!isset(GUARD_DUTIES[$duty])) {
        throw new UserError('Choose what the guard handles: Entrance, Exit, or both.');
    }
    return db_transaction(function () use ($lotId, $owner, $name, $phone, $entrance, $shift, $pin, $duty): array {
        // Serialise adds at this business, so two guards with the same name cannot slip in together.
        $lot = db_one('SELECT id, name FROM parking_lots WHERE id = ? FOR UPDATE', [$lotId]) ?? throw new UserError('Business not found.');
        $wanted = person_key(implode(' ', array_filter($name)));
        $existing = null;
        foreach (db_all("SELECT u.* FROM users u JOIN user_roles r ON r.user_id = u.id AND r.role = 'guard' WHERE u.last_name = ?", [$name['last']]) as $u) {
            if (in_array($wanted, guard_name_keys($u), true) && $u['phone'] !== null && phone_key($u['phone']) === phone_key($phone)) {
                $existing = $u;
                break;
            }
        }
        if ($existing && !in_array($existing['status'], LOGIN_ALLOWED, true)) {
            throw new UserError('This guard is ' . strtolower($existing['status']) . ' by the ParkWise administrator.');
        }
        $guardId = $existing ? (int)$existing['id'] : 0;
        // At one business, every guard's name must be different: the name is how a guard signs in there.
        foreach (lot_guards($lotId) as $g) {
            if ((int)$g['guard_id'] === $guardId) {
                throw new UserError("{$g['full_name']} is already a guard at this business.");
            }
            if (array_intersect([$wanted, person_key($name['first'] . ' ' . $name['last'])], guard_name_keys($g))) {
                throw new UserError("Another guard at this business is named {$g['full_name']}. Add a middle name or initial so each guard can sign in by name.");
            }
        }
        // A new guard (id 0) has no other shifts yet; the post must still be free at that time.
        if ($why = shift_conflict($guardId, $lotId, $entrance, $shift, 0, $duty)) {
            throw new UserError($why, SHIFT_CONFLICT);
        }
        if (!$existing) {
            // An unusable random password: guards added here never sign in with a password.
            $guardId = create_user($name, null, $phone, bin2hex(random_bytes(24)), ['guard']);
        }
        db_run("INSERT INTO guard_assignments (guard_id, lot_id, entrance, duty, shift_days, shift_start, shift_end, gate_pin, assigned_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE entrance = VALUES(entrance), duty = VALUES(duty), shift_days = VALUES(shift_days), shift_start = VALUES(shift_start), shift_end = VALUES(shift_end),
                gate_pin = VALUES(gate_pin), pin_failures = 0, pin_locked_until = NULL, assigned_by = VALUES(assigned_by), status = 'Active', suspended_until = NULL",
            [$guardId, $lotId, $entrance, $duty, implode(',', $shift['days']), $shift['start'], $shift['end'], password_hash($pin, PASSWORD_DEFAULT), $owner['id']]);
        $shift = shift_label($shift);
        $guardName = $existing['full_name'] ?? implode(' ', array_filter($name));
        log_activity('guard', 'Guard assigned', "$guardName · {$lot['name']}", $existing ? 'Already a guard at other businesses' : 'New guard',
            ['user_id' => $guardId, 'lot_id' => $lotId], $owner);
        notify($guardId, 'account', 'New assignment', "You are now a guard at {$lot['name']} ($entrance, $shift).", url('guard/dashboard'));
        return ['guard_id' => $guardId, 'existing' => (bool)$existing, 'name' => $guardName];
    });
}

/**
 * Gate sign-in: the active guard of this business with this name, or null. Throws when two guards there share
 * the name (possible only for guards assigned before names had to be different).
 */
function find_gate_guard(int $lotId, string $typedName): ?array {
    $key = person_key($typedName);
    if ($key === '' || mb_strlen($key) > 185) {
        return null;
    }
    $hits = array_values(array_filter(db_all("SELECT u.* FROM guard_assignments a JOIN users u ON u.id = a.guard_id
            JOIN user_roles r ON r.user_id = u.id AND r.role = 'guard'
            WHERE a.lot_id = ? AND a.status = 'Active' AND u.status IN ('Active','Warned')", [$lotId]),
        static fn(array $u) => in_array($key, guard_name_keys($u), true)));
    if (count($hits) > 1) {
        throw new UserError('Two guards at this business have that name. Ask the owner to add a middle name to one of them.');
    }
    return $hits[0] ?? null;
}

/**
 * Changes one assignment only; the guard's other businesses are never touched. A suspension may end by itself at
 * $until (see release_due_suspensions()); without it, it lasts until the owner reinstates. Removed is "revoked".
 */
function set_assignment_status(int $assignmentId, int $lotId, string $status, array $owner, ?string $until = null): void {
    $a = db_one('SELECT a.*, u.full_name, l.name AS lot_name FROM guard_assignments a JOIN users u ON u.id = a.guard_id JOIN parking_lots l ON l.id = a.lot_id
        WHERE a.id = ? AND a.lot_id = ?', [$assignmentId, $lotId]) ?? throw new UserError('This guard is not assigned to this business.');
    $until = $status === 'Suspended' ? $until : null;
    db_run('UPDATE guard_assignments SET status = ?, suspended_until = ? WHERE id = ?', [$status, $until, $assignmentId]);
    $verb = ['Active' => 'reinstated', 'Suspended' => 'suspended', 'Removed' => 'revoked'][$status];
    $note = $until ? 'Until ' . when($until) : ($status === 'Suspended' ? 'Until reinstated' : '');
    log_activity('guard', "Guard assignment $verb", "{$a['full_name']} · {$a['lot_name']}", $note, ['user_id' => $a['guard_id'], 'lot_id' => $lotId], $owner);
    notify((int)$a['guard_id'], 'account', "Assignment $verb", "Your assignment at {$a['lot_name']} was $verb" . ($until ? ' until ' . when($until) : '') . '.', url('guard/dashboard'));
}

/** Changes a guard's post and shift at one business, refusing a time that overlaps their other shifts or the post's. */
function update_assignment(int $assignmentId, int $lotId, string $entrance, array $shift, array $owner, string $duty = 'Both'): void {
    if (!isset(GUARD_DUTIES[$duty])) {
        throw new UserError('Choose what the guard handles: Entrance, Exit, or both.');
    }
    db_transaction(function () use ($assignmentId, $lotId, $entrance, $shift, $owner, $duty): void {
        db_one('SELECT id FROM parking_lots WHERE id = ? FOR UPDATE', [$lotId]);
        $a = db_one('SELECT a.*, u.full_name, l.name AS lot_name FROM guard_assignments a JOIN users u ON u.id = a.guard_id JOIN parking_lots l ON l.id = a.lot_id
            WHERE a.id = ? AND a.lot_id = ? AND a.status <> \'Removed\'', [$assignmentId, $lotId]) ?? throw new UserError('This guard is not assigned to this business.');
        if ($why = shift_conflict((int)$a['guard_id'], $lotId, $entrance, $shift, $assignmentId, $duty)) {
            throw new UserError($why);
        }
        db_run('UPDATE guard_assignments SET entrance = ?, duty = ?, shift_days = ?, shift_start = ?, shift_end = ? WHERE id = ?',
            [$entrance, $duty, implode(',', $shift['days']), $shift['start'], $shift['end'], $assignmentId]);
        $post = "$entrance (" . GUARD_DUTIES[$duty] . ')';
        log_activity('guard', 'Guard post and shift changed', "{$a['full_name']} · {$a['lot_name']}", "$post · " . shift_label($shift),
            ['user_id' => $a['guard_id'], 'lot_id' => $lotId], $owner);
        notify((int)$a['guard_id'], 'account', 'Shift changed', "{$a['lot_name']}: $post, " . shift_label($shift) . '.', url('guard/dashboard'));
    });
}

/** Suspensions for a set time end by themselves. Runs at the start of every request, like release_due_reservations(). */
function release_due_suspensions(): int {
    $n = 0;
    foreach (db_all("SELECT a.*, u.full_name, l.name AS lot_name FROM guard_assignments a JOIN users u ON u.id = a.guard_id JOIN parking_lots l ON l.id = a.lot_id
            WHERE a.status = 'Suspended' AND a.suspended_until IS NOT NULL AND a.suspended_until <= NOW() LIMIT 100") as $a) {
        if (!db_run("UPDATE guard_assignments SET status = 'Active', suspended_until = NULL WHERE id = ? AND status = 'Suspended' AND suspended_until <= NOW()", [$a['id']])->rowCount()) {
            continue;
        }
        $n++;
        log_activity('guard', 'Guard suspension ended', "{$a['full_name']} · {$a['lot_name']}", '', ['user_id' => $a['guard_id'], 'lot_id' => $a['lot_id']], ['full_name' => 'System', 'id' => null]);
        notify((int)$a['guard_id'], 'account', 'Suspension ended', "You can work at {$a['lot_name']} again.", url('guard/dashboard'));
    }
    return $n;
}

// ---- Reviews ----

/** Optional review scores: key => label. Stored in reviews.rating_<key>. Higher is better for every category. */
const REVIEW_CATEGORIES = ['rates' => 'Rates', 'security' => 'Security', 'space' => 'Space', 'flooding' => 'Flood Safety'];

/** The optional category scores of a submitted review form (rating_<key>): key => 1-5, or null when left empty. */
function review_scores_input(): array {
    $scores = [];
    foreach (REVIEW_CATEGORIES as $key => $_) {
        $scores[$key] = input("rating_$key") === '' ? null : (int)input("rating_$key");
    }
    return $scores;
}
const REVIEW_CATEGORY_HINTS = ['rates' => 'Fair for the time parked', 'security' => 'Guards, CCTV and lighting', 'space' => 'Room to park and turn',
    'flooding' => 'Stays dry in heavy rain'];
const REVIEW_MAX_FAILED = 10;

/** Receipt numbers are typed by hand: ignore spaces and letter case. */
function normalize_receipt(string $receiptNo): string {
    return strtoupper(preg_replace('/\s+/', '', $receiptNo));
}

/** A paid visit matching a receipt number and plate number, or null. */
function find_paid_visit(string $receiptNo, string $plate, ?int $lotId = null): ?array {
    $receiptNo = normalize_receipt($receiptNo);
    $key = plate_key($plate);
    if ($receiptNo === '' || $key === '') {
        return null;
    }
    $visit = find_session_by_receipt($receiptNo);
    return $visit && $visit['plate_key'] === $key && ($lotId === null || (int)$visit['lot_id'] === $lotId) ? $visit : null;
}

/**
 * Drivers review without an account: the receipt number and plate number of a paid visit prove the visit.
 * One review per visit; sending again with the same receipt updates it. Failed matches are rate-limited.
 * @param array $categories key => 1..5, or null when not rated
 */
function save_receipt_review(array $lot, string $receiptNo, string $plate, string $name, int $rating, string $comment, array $categories = []): void {
    if (($user = current_user()) && (int)$user['id'] === $lot['owner_id']) {
        throw new UserError('You cannot review your own business.');
    }
    if (attempts_exceeded('review', REVIEW_MAX_FAILED)) {
        throw new UserError('Too many attempts. Try again in 15 minutes.');
    }
    $visit = find_paid_visit($receiptNo, $plate, $lot['id']);
    if (!$visit) {
        record_attempt('review');
        throw new UserError('No paid visit at this business matches that receipt number and plate number.');
    }
    $name = mb_substr(trim((string)preg_replace('/\s+/', ' ', $name)), 0, 60);
    store_review($lot, $visit, $name !== '' ? $name : 'Verified driver', null, $rating, $comment, $categories);
}

/** A customer reviews a paid visit from their parking history: no receipt to type. */
function save_customer_review(array $lot, array $user, int $sessionId, int $rating, string $comment, array $categories = []): void {
    if ((int)$user['id'] === $lot['owner_id']) {
        throw new UserError('You cannot review your own business.');
    }
    $visit = customer_visit((int)$user['id'], $sessionId);
    if (!$visit || (int)$visit['lot_id'] !== $lot['id'] || $visit['status'] !== 'Completed' || !$visit['is_paid']) {
        throw new UserError('Choose a paid visit at this business from your parking history.');
    }
    store_review($lot, $visit, customer_display_name($user), (int)$user['id'], $rating, $comment, $categories);
}

/**
 * Saves the one review of a paid visit; reviewing the same visit again replaces it.
 * A review linked to a customer account stays linked when the visit is later reviewed again with its receipt.
 */
function store_review(array $lot, array $visit, string $name, ?int $userId, int $rating, string $comment, array $categories): void {
    if ($rating < 1 || $rating > 5) {
        throw new UserError('Choose a rating from 1 to 5.');
    }
    if (mb_strlen($comment) < 5 || mb_strlen($comment) > 1000) {
        throw new UserError('Write a review of 5 to 1000 characters.');
    }
    $scores = [];
    foreach (REVIEW_CATEGORIES as $key => $label) {
        $v = $categories[$key] ?? null;
        if ($v !== null && ($v < 1 || $v > 5)) {
            throw new UserError("Choose a $label score from 1 to 5.");
        }
        $scores[] = $v;
    }
    $isNew = !db_value('SELECT 1 FROM reviews WHERE session_id = ?', [$visit['id']]);
    db_run('INSERT INTO reviews (lot_id, session_id, user_id, reviewer_name, rating, rating_rates, rating_security, rating_space, rating_flooding, comment)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE rating = VALUES(rating), rating_rates = VALUES(rating_rates), rating_security = VALUES(rating_security),
            rating_space = VALUES(rating_space), rating_flooding = VALUES(rating_flooding), comment = VALUES(comment),
            reviewer_name = VALUES(reviewer_name), user_id = COALESCE(VALUES(user_id), user_id), created_at = NOW()',
        [$lot['id'], $visit['id'], $userId, $name, $rating, ...$scores, $comment]);
    log_activity('review', $isNew ? 'Review submitted' : 'Review updated', $lot['name'], "$rating/5 · receipt {$visit['receipt_no']}",
        ['lot_id' => $lot['id']], ['full_name' => $name, 'id' => $userId]);
    if ($isNew) {
        notify($lot['owner_id'], 'review', "New $rating-star review", "$name reviewed {$lot['name']}.", url('owner/business', ['id' => $lot['id'], 'tab' => 'reviews']));
    }
}

function lot_reviews(int $lotId): array {
    return db_all('SELECT * FROM reviews WHERE lot_id = ? ORDER BY created_at DESC LIMIT 100', [$lotId]);
}
