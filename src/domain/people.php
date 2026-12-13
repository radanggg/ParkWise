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

function require_active_assignment(int $guardId, int $lotId): void {
    if (!db_value("SELECT 1 FROM guard_assignments a JOIN users u ON u.id = a.guard_id
            JOIN user_roles r ON r.user_id = u.id AND r.role = 'guard'
            WHERE a.guard_id = ? AND a.lot_id = ? AND a.status = 'Active' AND u.status IN ('Active','Warned')", [$guardId, $lotId])) {
        throw new UserError('You are not assigned to this parking business.');
    }
}

/** Lots a guard may work at now. */
function guard_lots(int $guardId): array {
    return find_lots("l.id IN (SELECT lot_id FROM guard_assignments WHERE guard_id = ? AND status = 'Active')", [$guardId]);
}

function lot_guards(int $lotId): array {
    return db_all("SELECT a.*, u.full_name, u.first_name, u.last_name, u.email, u.phone, u.status AS account_status,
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
    return str_starts_with($digits, '63') && strlen($digits) === 12 ? '0' . substr($digits, 2) : $digits;
}

/** The ways a guard's name can be typed at the gate: full name, or first and last name. */
function guard_name_keys(array $user): array {
    return array_unique([person_key((string)$user['full_name']), person_key($user['first_name'] . ' ' . $user['last_name'])]);
}

/**
 * Adds a guard to a business by name and contact number. Guards have no email or password: they sign in at the
 * gate by choosing the business and typing their name. A guard already working elsewhere (same name and contact
 * number, for any owner) is the same person and now also works here; otherwise the guard is created.
 * @return array{guard_id:int, existing:bool, name:string}
 */
function assign_guard(int $lotId, array $owner, array $name, string $phone, string $entrance, string $shift): array {
    return db_transaction(function () use ($lotId, $owner, $name, $phone, $entrance, $shift): array {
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
        if (!$existing) {
            // An unusable random password: guards added here never sign in with a password.
            $guardId = create_user($name, null, $phone, bin2hex(random_bytes(24)), ['guard']);
        }
        db_run("INSERT INTO guard_assignments (guard_id, lot_id, entrance, shift_hours, assigned_by) VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE entrance = VALUES(entrance), shift_hours = VALUES(shift_hours), assigned_by = VALUES(assigned_by), status = 'Active'",
            [$guardId, $lotId, $entrance, $shift, $owner['id']]);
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

/** Changes one assignment only. The guard's other businesses are never touched. */
function set_assignment_status(int $assignmentId, int $lotId, string $status, array $owner): void {
    $a = db_one('SELECT a.*, u.full_name, l.name AS lot_name FROM guard_assignments a JOIN users u ON u.id = a.guard_id JOIN parking_lots l ON l.id = a.lot_id
        WHERE a.id = ? AND a.lot_id = ?', [$assignmentId, $lotId]) ?? throw new UserError('This guard is not assigned to this business.');
    db_run('UPDATE guard_assignments SET status = ? WHERE id = ?', [$status, $assignmentId]);
    $verb = ['Active' => 'reinstated', 'Suspended' => 'suspended', 'Removed' => 'removed'][$status];
    log_activity('guard', "Guard assignment $verb", "{$a['full_name']} · {$a['lot_name']}", '', ['user_id' => $a['guard_id'], 'lot_id' => $lotId], $owner);
    notify((int)$a['guard_id'], 'account', "Assignment $verb", "Your assignment at {$a['lot_name']} was $verb.", url('guard/dashboard'));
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
