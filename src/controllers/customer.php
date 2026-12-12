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
    $lots = find_lots(LOT_PUBLIC, [], '(rating IS NULL), rating DESC, l.name');
    // Open businesses with free space come first; the browser re-sorts by distance once location is shared.
    usort($lots, static fn($a, $b) => [$b['state'] === 'Open' && $b['available'] > 0, $b['rating'] ?? 0] <=> [$a['state'] === 'Open' && $a['available'] > 0, $a['rating'] ?? 0]);
    send_security_headers('maptiler');
    render('customer/dashboard', maptiler_assets() + [
        'title' => 'Dashboard', 'user' => current_user(), 'lots' => $lots,
        'mapData' => array_map(static fn($l) => lot_map_data($l, 'lot'), $lots),
        'parkedNow' => db_all('SELECT s.*, l.name AS lot_name ' . customer_sessions_sql() . " AND s.status = 'Active' ORDER BY s.time_in DESC", [uid()]),
        'vehicles' => customer_vehicles(uid()),
        'visits' => (int)db_value('SELECT COUNT(*) ' . customer_sessions_sql(), [uid()]),
        'savedCount' => count(favorite_ids(uid())),
        'upcoming' => db_all("SELECT v.*, l.name AS lot_name FROM reservations v JOIN parking_lots l ON l.id = v.lot_id
            WHERE v.user_id = ? AND v.status = 'Pending' ORDER BY v.arrival_at", [uid()]),
        'toReview' => customer_unreviewed_visits(uid(), 5),
    ]);
}

function customer_favorites(): void {
    render('customer/favorites', ['title' => 'Saved Parking',
        'lots' => find_lots(LOT_PUBLIC . ' AND l.id IN (SELECT lot_id FROM favorites WHERE user_id = ?)', [uid()])]);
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
    render('customer/vehicles', ['title' => 'My Vehicles', 'vehicles' => customer_vehicles(uid())]);
}

function customer_vehicle_add(): void {
    try {
        $v = add_customer_vehicle(current_user(), input('plate_number'), input('receipt_no'), input('make_model'), input('color'));
    } catch (UserError $ex) {
        back_with_errors(['plate_number' => $ex->getMessage()], 'customer/vehicles');
    }
    log_activity('account', 'Vehicle added', $v['plate_number'], '', ['user_id' => uid()]);
    flash("{$v['plate_number']} added. Its visits from " . when($v['verified_from'], 'M j, Y') . ' on are in your parking history.');
    redirect('customer/vehicles');
}

function customer_vehicle_default(): void {
    $v = own_vehicle(uid(), (int)input('id'));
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

function customer_history(): void {
    render('customer/history', ['title' => 'Parking History',
        'list' => paginate('SELECT s.*, l.name AS lot_name, (SELECT r.id FROM reviews r WHERE r.session_id = s.id) AS review_id',
            customer_sessions_sql(), [uid()], 's.time_in DESC'),
        'spent' => (float)db_value('SELECT COALESCE(SUM(s.total_amount), 0) ' . customer_sessions_sql() . ' AND s.is_paid = 1', [uid()]),
        'hasVehicles' => (bool)db_value('SELECT 1 FROM vehicles WHERE user_id = ?', [uid()])]);
}

function customer_reviews(): void {
    render('customer/reviews', ['title' => 'My Reviews', 'toReview' => customer_unreviewed_visits(uid()),
        'reviews' => db_all('SELECT r.*, l.name AS lot_name FROM reviews r JOIN parking_lots l ON l.id = r.lot_id WHERE r.user_id = ? ORDER BY r.created_at DESC', [uid()])]);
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
        'list' => paginate('SELECT v.*, l.name AS lot_name', "FROM reservations v JOIN parking_lots l ON l.id = v.lot_id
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
    redirect('customer/reservation', ['id' => $id]);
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
