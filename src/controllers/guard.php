<?php
declare(strict_types=1);

/** The guard's lots and the selected one. The selection is checked against active assignments on every request. */
function guard_context(int $requestedLot): array {
    $lots = guard_lots(uid());
    // Signed in at the gate: only the business the guard signed in at.
    if (gate_lot()) {
        $lots = array_values(array_filter($lots, static fn(array $l) => $l['id'] === gate_lot()));
        if (!$lots) {
            end_session();
            flash('Your assignment at this business is no longer active. Ask the owner.', 'warning');
            redirect('login', ['as' => 'guard']);
        }
    }
    // Outside a shift the terminal stays closed, however the guard signed in (gate PIN or email and password).
    $shifts = array_column(db_all("SELECT * FROM guard_assignments WHERE guard_id = ? AND status = 'Active'", [uid()]), null, 'lot_id');
    $onShift = static fn(int $lotId): bool => isset($shifts[$lotId]) && on_shift(assignment_shift($shifts[$lotId]), GATE_EARLY_MINUTES, GATE_LATE_MINUTES);
    if ($requestedLot && isset($shifts[$requestedLot]) && !$onShift($requestedLot)) {
        throw new HttpError(403, 'You are not on shift at this business now. Your shift there is ' . shift_label(assignment_shift($shifts[$requestedLot])) . '.');
    }
    $lots = array_values(array_filter($lots, static fn(array $l) => $onShift($l['id'])));
    $wanted = $requestedLot ?: (int)($_SESSION['guard_lot'] ?? 0);
    $selected = null;
    foreach ($lots as $l) {
        if ($l['id'] === $wanted) {
            $selected = $l;
        }
    }
    if ($requestedLot && !$selected) {
        throw new HttpError(403, 'You are not assigned to this parking business.');
    }
    $selected ??= $lots[0] ?? null;
    if ($selected) {
        $_SESSION['guard_lot'] = $selected['id'];
    }
    return [$lots, $selected];
}

function guard_dashboard(): void {
    [$lots, $lot] = guard_context(query_int('lot'));
    // The tabs follow the guard's duty at this post: an entrance guard records entries and reserved arrivals, an exit guard records exits.
    $duty = $lot ? (string)db_value('SELECT duty FROM guard_assignments WHERE guard_id = ? AND lot_id = ?', [uid(), $lot['id']]) : 'Both';
    $modes = array_values(array_filter(['entry', 'exit', 'reservations'], static fn($m) => duty_covers($duty, $m === 'exit' ? 'Exit' : 'Entrance')));
    $mode = in_array(query('mode'), $modes, true) ? query('mode') : $modes[0];
    $data = ['title' => 'Guard Terminal', 'lots' => $lots, 'lot' => $lot, 'mode' => $mode, 'modes' => $modes,
        'myShifts' => $lot ? [] : db_all("SELECT a.*, l.name AS lot_name FROM guard_assignments a JOIN parking_lots l ON l.id = a.lot_id WHERE a.guard_id = ? AND a.status = 'Active' ORDER BY l.name", [uid()])];
    if ($lot) {
        $upcoming = lot_upcoming_reservations($lot['id']);
        // Arriving within the hold window, or already in their grace period.
        $data['dueCount'] = count(array_filter($upcoming, static fn($r) => strtotime($r['arrival_at']) <= time() + RESERVATION_LEAD_MINUTES * 60));
        if ($mode === 'reservations') {
            $data['q'] = query('q');
            $data['reservations'] = $data['q'] !== '' ? lot_upcoming_reservations($lot['id'], $data['q']) : $upcoming;
            $data['dayStats'] = reservation_stats($lot['id'], date('Y-m-d'), date('Y-m-d'));
        }
        $result = $_SESSION['guard_result'] ?? null;
        unset($_SESSION['guard_result']);
        $session = $result ? find_session((int)$result['id']) : null;
        $active = db_all("SELECT * FROM parking_sessions WHERE lot_id = ? AND status = 'Active' ORDER BY time_in DESC", [$lot['id']]);
        $checkout = null;
        if ($data['mode'] === 'exit' && query_int('session')) {
            $checkout = db_one("SELECT * FROM parking_sessions WHERE id = ? AND lot_id = ? AND status = 'Active'", [query_int('session'), $lot['id']]);
            if ($checkout) {
                $checkout['preview'] = parking_fee($checkout, time() - strtotime($checkout['time_in']));
                $checkout['preview']['amount'] += (float)$checkout['reservation_fee'];
            } else {
                flash('Vehicle is no longer parked at this business.', 'warning');
            }
        }
        $data += ['today' => lot_today($lot['id']), 'active' => $active, 'checkout' => $checkout,
            'result' => $session && (int)$session['lot_id'] === $lot['id'] ? ['type' => $result['type'], 's' => $session] : null,
            'assignment' => db_one('SELECT * FROM guard_assignments WHERE guard_id = ? AND lot_id = ?', [uid(), $lot['id']])];
    }
    render('guard/dashboard', $data);
}

function guard_entry(): void {
    $lotId = (int)input('lot_id');
    guard_context($lotId);
    try {
        $s = record_entry($lotId, current_user(), input('plate'), input('vehicle_type', 'Car'));
        $_SESSION['guard_result'] = ['type' => 'entry', 'id' => $s['id']];
        redirect('guard/dashboard', ['lot' => $lotId]);
    } catch (UserError $ex) {
        back_with_errors(['plate' => $ex->getMessage()], 'guard/dashboard', ['lot' => $lotId]);
    }
}

/** The guard confirms a reserved vehicle at the gate; this records its entry. */
function guard_reservation_confirm(): void {
    $lotId = (int)input('lot_id');
    guard_context($lotId);
    try {
        $s = confirm_reservation((int)input('reservation_id'), $lotId, current_user());
        $_SESSION['guard_result'] = ['type' => 'entry', 'id' => $s['id']];
        redirect('guard/dashboard', ['lot' => $lotId]);
    } catch (UserError $ex) {
        flash($ex->getMessage(), 'error');
        redirect('guard/dashboard', ['lot' => $lotId, 'mode' => 'reservations']);
    }
}

function guard_exit(): void {
    $lotId = (int)input('lot_id');
    guard_context($lotId);
    try {
        // Cash (with the amount received) or GCash marks it paid; "Not paid yet" leaves it to confirm later
        $method = input('pay_method');
        $paid = in_array($method, PAYMENT_METHODS, true);
        $s = record_exit((int)input('session_id'), $lotId, current_user(), $paid, $paid ? ['method' => $method, 'received' => input('amount_received')] : []);
        $_SESSION['guard_result'] = ['type' => 'exit', 'id' => $s['id']];
    } catch (UserError $ex) {
        flash($ex->getMessage(), 'error');
    }
    redirect('guard/dashboard', ['lot' => $lotId, 'mode' => 'exit']);
}

function guard_payment(): void {
    $lotId = (int)input('lot_id');
    guard_context($lotId);
    try {
        $s = confirm_payment((int)input('session_id'), $lotId, current_user(), ['method' => input('pay_method'), 'received' => input('amount_received')]);
        $_SESSION['guard_result'] = ['type' => 'exit', 'id' => $s['id']];
        flash('Payment confirmed. Receipt ' . $s['receipt_no'] . '.');
    } catch (UserError $ex) {
        flash($ex->getMessage(), 'error');
    }
    redirect(input('back') === 'records' ? 'guard/records' : 'guard/dashboard', ['lot' => $lotId] + (input('back') === 'records' ? [] : ['mode' => 'exit']));
}

function guard_records(): void {
    [$lots, $lot] = guard_context(query_int('lot'));
    $data = ['title' => 'Vehicle Records', 'lots' => $lots, 'lot' => $lot];
    if ($lot) {
        [$from, $params, $order] = session_filters($lot['id']);
        $data['list'] = paginate('SELECT s.*', $from, $params, $order);
    }
    render('guard/records', $data);
}

/** The camera step every guard takes once before using the terminal: a live profile picture. */
function guard_photo(): void {
    render('guard/photo', ['title' => 'Profile Picture', 'user' => current_user()]);
}

function guard_photo_save(): void {
    $user = current_user();
    if (($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        back_with_errors(['photo' => 'Take your photo with the camera first.'], 'guard/photo');
    }
    try {
        $stored = store_upload($_FILES['photo'], DOCUMENT_DIR, IDENTITY_TYPES, 5 * 1048576);
    } catch (UserError $ex) {
        back_with_errors(['photo' => $ex->getMessage()], 'guard/photo');
    }
    db_run('UPDATE users SET photo = ? WHERE id = ?', [$stored['path'], $user['id']]);
    if ($user['photo']) {
        @unlink(DOCUMENT_DIR . '/' . basename($user['photo']));
    }
    log_activity('guard', $user['photo'] ? 'Profile picture changed' : 'Profile picture taken', $user['full_name'], '', ['user_id' => $user['id'], 'lot_id' => gate_lot() ?: null]);
    flash('Profile picture saved.');
    redirect('guard/dashboard');
}
