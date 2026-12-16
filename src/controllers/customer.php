<?php
declare(strict_types=1);

/** Customer accounts: optional for drivers. See src/domain/customers.php. */

function page_signup(): void {
    render('auth/signup', ['title' => 'Create Account'], 'public');
}

/**
 * Sign-up: name, email, contact number, password, a valid ID and the driver's license. The account cannot be used
 * until the email is confirmed with a code; the Super Admin checks the ID and license.
 */
function do_signup(): void {
    [$name, $email, $phone] = [name_input(), strtolower(input('email')), input('phone')];
    $password = (string)($_POST['password'] ?? '');
    $errors = person_errors($name, $email, $phone, true) + identity_errors();
    if ($p = password_problem($password)) {
        $errors['password'] = $p;
    } elseif ($password !== ($_POST['password_confirm'] ?? '')) {
        $errors['password_confirm'] = 'The passwords do not match.';
    }
    if (input('terms') !== '1') {
        $errors['terms'] = TERMS_REQUIRED;
    }
    if (!$errors && attempts_exceeded('signup', SIGNUPS_PER_HOUR, 60)) {
        $errors['email'] = 'Too many accounts were created from this network. Try again in an hour.';
    }
    if ($errors) {
        back_with_errors($errors, 'signup');
    }
    [$stored, $fileErrors] = store_documents(array_map(static fn($f) => $f[0], IDENTITY_FILES), IDENTITY_TYPES);
    if ($fileErrors) {
        back_with_errors($fileErrors, 'signup');
    }
    try {
        $id = db_transaction(function () use ($name, $email, $phone, $password, $stored): int {
            $id = create_user($name, $email, $phone, $password, ['customer'], false, true, false);
            save_identity($id, $stored);
            return $id;
        });
    } catch (Throwable $ex) {
        discard_documents($stored);
        if ($ex instanceof PDOException && ($ex->errorInfo[1] ?? 0) === 1062) {
            back_with_errors(['email' => 'An account with this email already exists.'], 'signup');
        }
        throw $ex;
    }
    record_attempt('signup');
    $user = db_one('SELECT * FROM users WHERE id = ?', [$id]);
    log_activity('account', 'Customer account created', $user['full_name'], 'Waiting for email confirmation', ['user_id' => $id], $user);
    start_email_verification($user);
}

function customer_dashboard(): void {
    // Businesses this customer engaged with lately: parked at with a verified vehicle, or reserved. Newest first.
    $engaged = db_all('SELECT x.lot_id, MAX(x.at) AS last_at, SUM(x.visit) AS visits FROM (
            SELECT s.lot_id, s.time_in AS at, 1 AS visit ' . customer_sessions_sql() . '
            UNION ALL SELECT lot_id, arrival_at, 0 FROM reservations WHERE user_id = ? AND status <> \'Cancelled\'
        ) x GROUP BY x.lot_id ORDER BY last_at DESC LIMIT 12', [uid(), uid()]);
    $engagedAt = array_column($engaged, null, 'lot_id');
    $reviewSql = 'SELECT r.*, l.name AS lot_name, a.name AS area,
            (SELECT ROUND(AVG(x.rating), 1) FROM reviews x WHERE x.lot_id = l.id) AS lot_rating,
            (SELECT COUNT(*) FROM reviews x WHERE x.lot_id = l.id) AS lot_reviews
        FROM reviews r JOIN parking_lots l ON l.id = r.lot_id JOIN users u ON u.id = l.owner_id JOIN areas a ON a.id = l.area_id WHERE ' . LOT_PUBLIC;
    $in = $engaged ? implode(',', array_map('intval', array_keys($engagedAt))) : '';
    render('customer/dashboard', [
        'title' => 'Dashboard', 'user' => current_user(),
        // Feed: the latest reviews of those businesses. Without any yet, the latest reviews in the city.
        'feed' => $in !== '' ? db_all("$reviewSql AND r.lot_id IN ($in) ORDER BY r.created_at DESC LIMIT 20") : [],
        'cityFeed' => $in === '' ? db_all("$reviewSql ORDER BY r.created_at DESC LIMIT 10") : [],
        'engagedAt' => $engagedAt,
        'parkedNow' => db_all('SELECT s.*, l.name AS lot_name ' . customer_sessions_sql() . " AND s.status = 'Active' ORDER BY s.time_in DESC", [uid()]),
        'vehicles' => customer_vehicles(uid()),
        'visits' => (int)db_value('SELECT COUNT(*) ' . customer_sessions_sql(), [uid()]),
        'savedCount' => count(favorite_ids(uid())),
        'upcoming' => db_all("SELECT v.*, l.name AS lot_name FROM reservations v JOIN parking_lots l ON l.id = v.lot_id
            WHERE v.user_id = ? AND v.status = 'Pending' ORDER BY v.arrival_at", [uid()]),
        'toReview' => customer_unreviewed_visits(uid(), 5),
    ]);
}

/** Saved Parking is part of Find Parking: its heart button shows the list. Old links open it there. */
function customer_favorites(): void {
    redirect('find', ['view' => 'saved']);
}

/** Heart buttons of a customer: saves or removes one business. */
function api_saved(): void {
    $user = current_user();
    if (!in_array('customer', $user['roles'], true)) {
        throw new HttpError(403, 'Saved parking on an account needs a customer account.');
    }
    try {
        $on = set_favorite(uid(), (int)input('lot_id'), input('saved') === '1');
    } catch (UserError $ex) {
        json_response(['error' => $ex->getMessage()], 422);
    }
    json_response(['saved' => $on, 'ids' => favorite_ids(uid())]);
}

/** Parking saved in this browser before signing in joins the account once. */
function api_saved_import(): void {
    if (!in_array('customer', current_user()['roles'], true)) {
        throw new HttpError(403, 'Saved parking on an account needs a customer account.');
    }
    json_response(['ids' => import_favorites(uid(), explode(',', input('ids')))]);
}

/** Vehicle list filter of My Vehicles: value => [label, statuses shown]. */
const VEHICLE_SHOW = ['' => ['All Vehicles', ['verified', 'pending', 'rejected']], 'approved' => ['Approved', ['verified']],
    'review' => ['Under Review', ['pending']], 'rejected' => ['Rejected', ['rejected']]];

/**
 * My Vehicles, in two columns: the vehicle cards (filtered by status) on the left, and the parking history of the verified
 * vehicles on the right, with a day/month/year filter, a vehicle filter, and a Rate button on paid visits not yet reviewed.
 */
function customer_vehicles_page(): void {
    $all = customer_vehicles(uid(), false);
    $show = isset(VEHICLE_SHOW[query('show')]) ? query('show') : '';
    [$where, $params] = period_filter('s.time_in');
    $verified = array_values(array_filter($all, static fn($v) => $v['status'] === 'verified'));
    $vehicleId = query_int('vehicle');
    if ($vehicleId && in_array($vehicleId, array_map('intval', array_column($verified, 'id')), true)) {
        $where .= ' AND v.id = ?';
        $params[] = $vehicleId;
    } else {
        $vehicleId = 0;
    }
    $q = mb_substr(trim(query('q')), 0, 80);
    if ($q !== '') { // the search bar looks up the parking business name
        $where .= ' AND l.name LIKE ?';
        $params[] = like($q);
    }
    if (query('unrated') === '1') { // the same visits as customer_unreviewed_visits()
        $where .= " AND s.is_paid = 1 AND s.status = 'Completed' AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.session_id = s.id)
            AND l.owner_id <> ? AND l.approval_status = 'Approved' AND l.owner_id IN (SELECT id FROM users WHERE status IN ('Active','Warned'))";
        $params[] = uid();
    }
    $from = str_replace('JOIN parking_lots l ON l.id = s.lot_id', 'JOIN parking_lots l ON l.id = s.lot_id JOIN areas a ON a.id = l.area_id', customer_sessions_sql()) . $where;
    render('customer/vehicles', ['title' => 'My Vehicles',
        'vehicles' => array_values(array_filter($all, static fn($v) => in_array($v['status'], VEHICLE_SHOW[$show][1], true))),
        'counts' => array_count_values(array_column($all, 'status')) + ['verified' => 0, 'pending' => 0, 'rejected' => 0],
        'total' => count($all), 'show' => $show, 'verified' => $verified, 'vehicleId' => $vehicleId,
        'list' => paginate('SELECT s.*, l.name AS lot_name, l.address AS lot_address, a.name AS area, (SELECT r.id FROM reviews r WHERE r.session_id = s.id) AS review_id',
            $from, [uid(), ...$params], 's.time_in DESC', 10),
        'spent' => (float)db_value("SELECT COALESCE(SUM(s.total_amount), 0) $from AND s.is_paid = 1", [uid(), ...$params]),
        'unratedLots' => count(array_unique(array_column(customer_unreviewed_visits(uid(), 500), 'lot_id'))),
        'unratedOn' => query('unrated') === '1',
        'filtered' => ($where !== '' && query('unrated') !== '1') || $q !== '',
        'years' => db_all('SELECT DISTINCT YEAR(s.time_in) AS y ' . customer_sessions_sql() . ' ORDER BY y DESC', [uid()])]);
}

/** A vehicle the customer registers with its OR/CR and, when not the registered owner, an authorization letter. */
function customer_vehicle_register(): void {
    $fields = [];
    $errors = [];
    foreach (VEHICLE_FILES as $k => [$field, $label, $required]) {
        if (($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $fields[$k] = $field;
        } elseif ($required) {
            $errors[$field] = "Attach a clear photo or scan of the $label.";
        }
    }
    if ($errors) {
        back_with_errors($errors, 'customer/vehicles', ['add' => 'register']);
    }
    [$stored, $fileErrors] = store_documents($fields);
    if ($fileErrors) {
        back_with_errors($fileErrors, 'customer/vehicles', ['add' => 'register']);
    }
    try {
        $v = register_customer_vehicle(current_user(), input('plate_number'), input('vehicle_type'), input('make_model'), input('color'), $stored);
    } catch (UserError $ex) {
        discard_documents($stored);
        back_with_errors([str_contains($ex->getMessage(), 'color') ? 'color' : 'plate_number' => $ex->getMessage()], 'customer/vehicles', ['add' => 'register']);
    }
    log_activity('account', 'Vehicle registered', $v['plate_number'], 'OR/CR sent for checking', ['user_id' => uid()]);
    flash("{$v['plate_number']} sent for checking. The administrator will verify its OR/CR.");
    redirect('customer/vehicles');
}

function customer_vehicle_add(): void {
    try {
        $v = add_customer_vehicle(current_user(), input('plate_number'), input('receipt_no'), input('make_model'), input('color'));
    } catch (UserError $ex) {
        back_with_errors([str_contains($ex->getMessage(), 'color') ? 'color' : 'plate_number' => $ex->getMessage()], 'customer/vehicles', ['add' => 'receipt']);
    }
    log_activity('account', 'Vehicle added', $v['plate_number'], '', ['user_id' => uid()]);
    flash("{$v['plate_number']} added. Its visits from " . when($v['verified_from'], 'M j, Y') . ' on are in your parking history.');
    redirect('customer/vehicles');
}

function customer_vehicle_default(): void {
    $v = own_vehicle(uid(), (int)input('id'));
    if ($v['status'] !== 'verified') {
        flash('Only a verified vehicle can be the default.', 'error');
        redirect('customer/vehicles');
    }
    db_run('UPDATE vehicles SET is_default = (id = ?) WHERE user_id = ?', [$v['id'], uid()]);
    flash($v['plate_number'] . ' is now your default vehicle.');
    redirect('customer/vehicles');
}

function customer_vehicle_delete(): void {
    $v = own_vehicle(uid(), (int)input('id'));
    db_transaction(fn() => remove_vehicle_row($v));
    log_activity('account', 'Vehicle removed', $v['plate_number'], '', ['user_id' => uid()]);
    flash($v['plate_number'] . ' removed. Its visits left your parking history.');
    redirect('customer/vehicles');
}

/**
 * Day (Y-m-d), month (Y-m) or year (Y) chosen in a "period" filter, as an SQL condition on $column.
 * @return array{0:string,1:array} condition (starting with AND, or empty) and its parameters
 */
function period_filter(string $column): array {
    $period = query('period');
    if ($period === 'day' && ($d = valid_date(query('day')))) {
        return [" AND $column >= ? AND $column < ? + INTERVAL 1 DAY", [$d, $d]];
    }
    if ($period === 'month' && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', query('month'))) {
        return [" AND $column >= ? AND $column < ? + INTERVAL 1 MONTH", [query('month') . '-01', query('month') . '-01']];
    }
    if ($period === 'year' && preg_match('/^20\d{2}$/', query('year'))) {
        return [" AND $column >= ? AND $column < ? + INTERVAL 1 YEAR", [query('year') . '-01-01', query('year') . '-01-01']];
    }
    return ['', []];
}

/** Parking History is the right side of My Vehicles now; old links keep their period filter. */
function customer_history(): void {
    redirect('customer/vehicles', array_intersect_key(array_filter($_GET, 'is_string'), array_flip(['period', 'day', 'month', 'year'])));
}

/**
 * Reviews and Rates, two cards one above the other: "Ready to Rate" lists paid visits without a review, and "Your Reviews"
 * is the history with a day/month/year filter. Both write and edit in a pop-up on this page.
 */
function customer_reviews(): void {
    if (query('view') === 'history') {
        customer_activity();
        return;
    }
    [$where, $params] = period_filter('r.created_at');
    $q = mb_substr(trim(query('q')), 0, 80);
    if ($q !== '') { // the search bar looks up the business name or the words of the review
        $where .= ' AND (l.name LIKE ? OR r.comment LIKE ?)';
        array_push($params, like($q), like($q));
    }
    $base = 'FROM reviews r JOIN parking_lots l ON l.id = r.lot_id JOIN areas a ON a.id = l.area_id LEFT JOIN parking_sessions s ON s.id = r.session_id WHERE r.user_id = ?';
    render('customer/reviews', ['title' => 'Reviews and Rates',
        'pending' => customer_unreviewed_visits(uid(), 50),
        'reviews' => db_all("SELECT r.*, l.name AS lot_name, a.name AS area, s.plate_number, s.time_in, s.time_out, s.total_amount, s.receipt_no $base$where ORDER BY r.created_at DESC", [uid(), ...$params]),
        'summary' => db_one("SELECT COUNT(*) AS n, ROUND(AVG(r.rating), 1) AS avg $base", [uid()]),
        'filtered' => $where !== '',
        'years' => db_all('SELECT DISTINCT YEAR(created_at) AS y FROM reviews WHERE user_id = ? ORDER BY y DESC', [uid()])]);
}

/** Reviews a paid visit from the customer's history; no receipt number needed. */
function customer_review_save(): void {
    $lot = find_public_lot((int)input('lot_id')) ?? throw new HttpError(404, 'This parking business is not available.');
    $categories = review_scores_input();
    // From the Reviews and Rates pop-up the customer stays on that page.
    $fromList = input('from') === 'reviews';
    $isEdit = (bool)db_value('SELECT 1 FROM reviews WHERE session_id = ?', [(int)input('session_id')]);
    try {
        save_customer_review($lot, current_user(), (int)input('session_id'), (int)input('rating'), input('comment'), $categories);
    } catch (UserError $ex) {
        $fromList ? back_with_errors(['review' => $ex->getMessage()], 'customer/reviews')
            : back_with_errors(['review' => $ex->getMessage()], 'lot', ['id' => $lot['id'], 'visit' => input('session_id')]);
    }
    flash($isEdit ? "Your review of {$lot['name']} was updated." : "Thank you! Your review of {$lot['name']} was published.");
    $fromList ? redirect('customer/reviews') : redirect('lot', ['id' => $lot['id']]);
}

// ---- Reservations ----

/** Booking form. Name and contact come from the account, the plate from the default vehicle (or the last booking). */
/** Reserving happens in a pop-up on the business page; this address (e.g. after signing in to reserve) opens it there. */
function page_reserve(): void {
    $lot = find_public_lot(query_int('lot')) ?? throw new HttpError(404, 'This parking business is not available.');
    redirect('lot', ['id' => $lot['id'], 'reserve' => 1]);
}

function do_reserve(): void {
    $lotId = (int)input('lot_id');
    try {
        // The driver is the account holder: their name and contact number come from the account, not the form.
        $me = current_user();
        $r = book_reservation($me, $lotId, ['vehicle_type' => input('vehicle_type'), 'plate' => input('plate'), 'first_name' => $me['first_name'],
            'middle_name' => (string)$me['middle_name'], 'last_name' => $me['last_name'], 'phone' => input('phone') ?: (string)$me['phone'], 'arrival' => input('arrival')]);
    } catch (ReservationError $ex) {
        // Back to the page the pop-up was on, which opens it again with the answers.
        input('from') === 'find' ? back_with_errors([$ex->field ?: 'reservation' => $ex->getMessage()], 'find')
            : back_with_errors([$ex->field ?: 'reservation' => $ex->getMessage()], 'lot', ['id' => $lotId]);
    }
    flash("Reservation {$r['code']} is booked: your space is held until " . when($r['expires_at'], 'g:i A') . '. Show the code to the guard when you arrive.');
    redirect('customer/reservation', ['id' => $r['id']]);
}

function customer_reservations(): void {
    render('customer/reservations', ['title' => 'My Reservations',
        'upcoming' => db_all("SELECT v.*, l.name AS lot_name, l.address AS lot_address FROM reservations v JOIN parking_lots l ON l.id = v.lot_id
            WHERE v.user_id = ? AND v.status IN ('Pending','Confirmed') ORDER BY v.arrival_at", [uid()]),
        'list' => paginate('SELECT v.*, l.name AS lot_name, l.address AS lot_address, s.time_in, s.time_out, s.total_amount, s.is_paid, s.receipt_no',
            "FROM reservations v JOIN parking_lots l ON l.id = v.lot_id LEFT JOIN parking_sessions s ON s.id = v.session_id
            WHERE v.user_id = ? AND v.status IN ('Completed','Cancelled','No-show')", [uid()], 'v.arrival_at DESC'),
        'blockedUntil' => reservation_blocked_until('', uid())]);
}

function customer_reservation(): void {
    $r = own_reservation(uid(), query_int('id'));
    render('customer/reservation', ['title' => 'Reservation ' . $r['code'], 'r' => $r, 'lot' => find_lot((int)$r['lot_id']),
        'session' => $r['session_id'] ? find_session((int)$r['session_id']) : null]);
}

function customer_reservation_cancel(): void {
    $id = (int)input('id');
    try {
        $r = cancel_reservation(current_user(), $id);
        flash("Reservation {$r['code']} cancelled. The space is free for others again.");
    } catch (UserError $ex) {
        flash($ex->getMessage(), 'error');
    }
    input('from') === 'list' ? redirect('customer/reservations') : redirect('customer/reservation', ['id' => $id]);
}

function customer_reservation_extend(): void {
    $id = (int)input('id');
    try {
        $r = extend_reservation(current_user(), $id);
        flash('Extended by ' . RESERVATION_EXTENSION . ' minutes. Your space is held until ' . when($r['expires_at'], 'g:i A') . '.');
    } catch (UserError $ex) {
        flash($ex->getMessage(), 'error');
    }
    redirect('customer/reservation', ['id' => $id]);
}

/** Kinds of the activity history, with their label and icon. */
const ACTIVITY_KINDS = ['review' => ['Reviews', 'star'], 'visit' => ['Visits', 'car'], 'reservation' => ['Reservations', 'calendar']];

/**
 * The whole history, like a browser history: every review, parking visit and reservation of the customer, newest first
 * and grouped by day, with the same search and day/month/year filter as the other lists.
 */
function customer_activity(): void {
    $kind = isset(ACTIVITY_KINDS[query('kind')]) ? query('kind') : '';
    $q = mb_substr(trim(query('q')), 0, 80);
    $limit = 300;
    $items = [];
    $search = static function (array $columns) use ($q): array {
        if ($q === '') return ['', []];
        return [' AND (' . implode(' OR ', array_map(static fn($c) => "$c LIKE ?", $columns)) . ')', array_fill(0, count($columns), like($q))];
    };
    if ($kind === '' || $kind === 'review') {
        [$w, $p] = period_filter('r.created_at');
        [$sw, $sp] = $search(['l.name', 'r.comment']);
        foreach (db_all("SELECT r.id, r.lot_id, r.rating, r.comment, r.created_at AS at, l.name AS lot_name FROM reviews r JOIN parking_lots l ON l.id = r.lot_id
                WHERE r.user_id = ?$w$sw ORDER BY r.created_at DESC LIMIT $limit", [uid(), ...$p, ...$sp]) as $r) {
            $items[] = ['kind' => 'review'] + $r;
        }
    }
    if ($kind === '' || $kind === 'visit') {
        [$w, $p] = period_filter('s.time_in');
        [$sw, $sp] = $search(['l.name', 's.plate_number', 's.receipt_no']);
        foreach (db_all('SELECT s.id, s.lot_id, s.plate_number, s.vehicle_type, s.status, s.is_paid, s.total_amount, s.time_out, s.receipt_no, s.time_in AS at, l.name AS lot_name '
                . customer_sessions_sql() . "$w$sw ORDER BY s.time_in DESC LIMIT $limit", [uid(), ...$p, ...$sp]) as $s) {
            $items[] = ['kind' => 'visit'] + $s;
        }
    }
    if ($kind === '' || $kind === 'reservation') {
        [$w, $p] = period_filter('x.created_at');
        [$sw, $sp] = $search(['l.name', 'x.plate_number', 'x.code']);
        foreach (db_all("SELECT x.id, x.lot_id, x.code, x.plate_number, x.vehicle_type, x.status, x.arrival_at, x.created_at AS at, l.name AS lot_name
                FROM reservations x JOIN parking_lots l ON l.id = x.lot_id WHERE x.user_id = ?$w$sw ORDER BY x.created_at DESC LIMIT $limit", [uid(), ...$p, ...$sp]) as $x) {
            $items[] = ['kind' => 'reservation'] + $x;
        }
    }
    usort($items, static fn($a, $b) => strcmp($b['at'], $a['at']));
    $days = [];
    foreach (array_slice($items, 0, $limit) as $item) {
        $days[substr($item['at'], 0, 10)][] = $item;
    }
    [$periodWhere] = period_filter('x');
    render('customer/activity', ['title' => 'History', 'days' => $days, 'kind' => $kind, 'count' => min(count($items), $limit), 'more' => count($items) > $limit,
        'filtered' => $periodWhere !== '' || $q !== '' || $kind !== '',
        'years' => db_all('SELECT y FROM (SELECT YEAR(created_at) AS y FROM reviews WHERE user_id = ? UNION SELECT YEAR(created_at) FROM reservations WHERE user_id = ?
            UNION SELECT YEAR(s.time_in) ' . customer_sessions_sql() . ') t ORDER BY y DESC', [uid(), uid(), uid()])]);
}
