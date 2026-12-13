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
    [$stored, $fileErrors] = store_documents(array_map(static fn($f) => $f[0], IDENTITY_FILES));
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
    // The businesses this customer parks at most, from their vehicles' visits.
    $regulars = db_all('SELECT s.lot_id, l.name, COUNT(*) AS visits, MAX(s.time_in) AS last_visit ' . customer_sessions_sql()
        . ' GROUP BY s.lot_id, l.name ORDER BY visits DESC, last_visit DESC LIMIT 3', [uid()]);
    $regularIds = array_map('intval', array_column($regulars, 'lot_id'));
    $reviewSql = 'SELECT r.*, l.name AS lot_name, l.address AS lot_address, a.name AS area,
            (SELECT ROUND(AVG(x.rating), 1) FROM reviews x WHERE x.lot_id = l.id) AS lot_rating,
            (SELECT COUNT(*) FROM reviews x WHERE x.lot_id = l.id) AS lot_reviews
        FROM reviews r JOIN parking_lots l ON l.id = r.lot_id JOIN users u ON u.id = l.owner_id JOIN areas a ON a.id = l.area_id WHERE ' . LOT_PUBLIC;
    $in = $regularIds ? implode(',', $regularIds) : '0';
    render('customer/dashboard', [
        'title' => 'Dashboard', 'user' => current_user(),
        // Feed: recent reviews of the places the customer uses, then the latest reviews anywhere else.
        'regulars' => $regulars,
        'myPlaceReviews' => db_all("$reviewSql AND r.lot_id IN ($in) ORDER BY r.created_at DESC LIMIT 6"),
        'recentReviews' => db_all("$reviewSql AND r.lot_id NOT IN ($in) ORDER BY r.created_at DESC LIMIT 6"),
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

function customer_vehicles_page(): void {
    // Recent visits of the verified vehicles, optionally between two dates.
    [$from, $to] = [valid_date(query('from')), valid_date(query('to'))];
    $where = '';
    $params = [uid()];
    if ($from) { $where .= ' AND s.time_in >= ?'; $params[] = "$from 00:00:00"; }
    if ($to) { $where .= ' AND s.time_in <= ?'; $params[] = "$to 23:59:59"; }
    render('customer/vehicles', ['title' => 'My Vehicles', 'vehicles' => customer_vehicles(uid(), false),
        'recent' => db_all('SELECT s.*, l.name AS lot_name, l.address AS lot_address ' . customer_sessions_sql() . $where . ' ORDER BY s.time_in DESC LIMIT 8', $params),
        'from' => $from, 'to' => $to]);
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

function customer_history(): void {
    [$where, $params] = period_filter('s.time_in');
    if (($q = query('q')) !== '') {
        // Business name, address or barangay, or the plate number
        $where .= ' AND (l.name LIKE ? OR l.address LIKE ? OR a.name LIKE ? OR s.plate_key LIKE ?)';
        array_push($params, like($q), like($q), like($q), like(plate_key($q) ?: $q));
    }
    $from = str_replace('JOIN parking_lots l ON l.id = s.lot_id', 'JOIN parking_lots l ON l.id = s.lot_id JOIN areas a ON a.id = l.area_id', customer_sessions_sql()) . $where;
    render('customer/history', ['title' => 'Parking History',
        'list' => paginate('SELECT s.*, l.name AS lot_name, l.address AS lot_address, a.name AS area, (SELECT r.id FROM reviews r WHERE r.session_id = s.id) AS review_id',
            $from, [uid(), ...$params], 's.time_in DESC'),
        'spent' => (float)db_value("SELECT COALESCE(SUM(s.total_amount), 0) $from AND s.is_paid = 1", [uid(), ...$params]),
        'filtered' => $where !== '',
        'years' => db_all('SELECT DISTINCT YEAR(s.time_in) AS y ' . customer_sessions_sql() . ' ORDER BY y DESC', [uid()]),
        'hasVehicles' => (bool)db_value("SELECT 1 FROM vehicles WHERE user_id = ? AND status = 'verified'", [uid()])]);
}

function customer_reviews(): void {
    [$where, $params] = period_filter('r.created_at');
    $reviews = db_all('SELECT r.*, s.plate_number, s.time_in, s.total_amount FROM reviews r LEFT JOIN parking_sessions s ON s.id = r.session_id
        WHERE r.user_id = ?' . $where . ' ORDER BY r.created_at DESC', [uid(), ...$params]);
    // Business details for each card: photo, address, rates and its overall rating.
    $ids = array_values(array_unique(array_map('intval', array_column($reviews, 'lot_id'))));
    $lots = $ids ? array_column(find_lots('l.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids), null, 'id') : [];
    render('customer/reviews', ['title' => 'Reviews and Rates', 'toReview' => customer_unreviewed_visits(uid()),
        'reviews' => $reviews, 'lots' => $lots, 'filtered' => $where !== '',
        'years' => db_all('SELECT DISTINCT YEAR(created_at) AS y FROM reviews WHERE user_id = ? ORDER BY y DESC', [uid()])]);
}

/** Reviews a paid visit from the customer's history; no receipt number needed. */
function customer_review_save(): void {
    $lot = find_public_lot((int)input('lot_id')) ?? throw new HttpError(404, 'This parking business is not available.');
    $categories = [];
    foreach (REVIEW_CATEGORIES as $key => $_) {
        $categories[$key] = input("rating_$key") === '' ? null : (int)input("rating_$key");
    }
    try {
        save_customer_review($lot, current_user(), (int)input('session_id'), (int)input('rating'), input('comment'), $categories);
    } catch (UserError $ex) {
        back_with_errors(['review' => $ex->getMessage()], 'lot', ['id' => $lot['id'], 'visit' => input('session_id')]);
    }
    flash('Review published. Thank you.');
    redirect('lot', ['id' => $lot['id']]);
}

// ---- Reservations ----

/** Booking form. Name and contact come from the account, the plate from the default vehicle (or the last booking). */
function page_reserve(): void {
    $lot = find_public_lot(query_int('lot')) ?? throw new HttpError(404, 'This parking business is not available.');
    $user = current_user();
    $vehicle = customer_vehicles(uid())[0] ?? null;
    $last = db_one('SELECT * FROM reservations WHERE user_id = ? ORDER BY id DESC LIMIT 1', [uid()]);
    $types = reservable_types($lot);
    $type = $vehicle['vehicle_type'] ?? $last['vehicle_type'] ?? '';
    // Earliest arrival, rounded up to the next 5 minutes.
    $min = (int)ceil((time() + RESERVATION_MIN_AHEAD * 60) / 300) * 300;
    render('customer/reserve', ['title' => 'Reserve a Space', 'lot' => $lot, 'types' => $types,
        'prefill' => ['first_name' => $user['first_name'], 'middle_name' => (string)$user['middle_name'], 'last_name' => $user['last_name'],
            'phone' => $user['phone'] ?: ($last['phone'] ?? ''), 'plate' => $vehicle['plate_number'] ?? $last['plate_number'] ?? '',
            'vehicle_type' => isset($types[$type]) ? $type : (string)array_key_first($types), 'arrival' => date('Y-m-d\TH:i', $min + 900)],
        'minArrival' => date('Y-m-d\TH:i', $min), 'maxArrival' => date('Y-m-d\TH:i', time() + RESERVATION_MAX_AHEAD_HOURS * 3600),
        'blockedUntil' => reservation_blocked_until('', uid()),
        'pending' => (int)db_value("SELECT COUNT(*) FROM reservations WHERE user_id = ? AND status = 'Pending'", [uid()]),
        'isOwnLot' => $lot['owner_id'] === uid()]);
}

function do_reserve(): void {
    $lotId = (int)input('lot_id');
    try {
        $r = book_reservation(current_user(), $lotId, ['vehicle_type' => input('vehicle_type'), 'plate' => input('plate'), 'first_name' => input('first_name'),
            'middle_name' => input('middle_name'), 'last_name' => input('last_name'), 'phone' => input('phone'), 'arrival' => input('arrival')]);
    } catch (ReservationError $ex) {
        back_with_errors([$ex->field ?: 'reservation' => $ex->getMessage()], 'reserve', ['lot' => $lotId]);
    }
    flash("Reservation {$r['code']} confirmed. Show the code to the guard when you arrive.");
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
