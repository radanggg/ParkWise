<?php
declare(strict_types=1);

function owner_businesses(): void {
    $lots = find_lots('l.owner_id = ?', [uid()]);
    $all = count($lots);
    $q = mb_strtolower(query('q'));
    $status = query('status');
    $filtered = array_values(array_filter($lots, static function (array $l) use ($q, $status): bool {
        if ($q !== '' && !str_contains(mb_strtolower("{$l['name']} {$l['area']} {$l['address']}"), $q)) {
            return false;
        }
        return match ($status) {
            'open' => $l['state'] === 'Open',
            'closed' => in_array($l['state'], ['Temporarily closed', 'Closed now'], true),
            'full' => $l['available'] === 0,
            'pending' => $l['approval_status'] === 'Pending',
            'attention' => in_array($l['approval_status'], ['Rejected', 'Suspended'], true),
            default => true,
        };
    }));
    send_security_headers('google');
    render('owner/businesses', ['title' => 'My Parking Businesses', 'lots' => $filtered, 'allCount' => $all, 'totals' => owner_totals(uid()),
        'mapData' => array_map(static fn($l) => lot_map_data($l, 'owner/business'), $filtered)]);
}

const OWNER_TABS = ['overview' => 'Overview', 'transactions' => 'Transactions', 'history' => 'Activity History', 'revenue' => 'Revenue',
    'guards' => 'Guards', 'reviews' => 'Reviews', 'settings' => 'Settings'];

/** A validated date range from the query string, at most 366 days. */
function date_range(int $defaultDays): array {
    $to = valid_date(query('to')) ?? date('Y-m-d');
    $from = valid_date(query('from')) ?? date('Y-m-d', strtotime("$to -" . ($defaultDays - 1) . ' days'));
    if ($from > $to) {
        [$from, $to] = [$to, $from];
    }
    if ((strtotime($to) - strtotime($from)) / 86400 > 366) {
        $from = date('Y-m-d', strtotime("$to -366 days"));
    }
    return [$from, $to];
}

function owner_business(): void {
    $lot = owned_lot(query_int('id'), uid());
    $tab = isset(OWNER_TABS[query('tab')]) ? query('tab') : 'overview';
    $data = ['title' => $lot['name'], 'lot' => $lot, 'tab' => $tab];
    switch ($tab) {
        case 'overview':
            $data += ['today' => lot_today($lot['id']), 'images' => lot_images($lot['id']), 'mapData' => [lot_map_data($lot, 'owner/business')],
                'guards' => lot_guards($lot['id']),
                'recent' => db_all('SELECT * FROM parking_sessions WHERE lot_id = ? ORDER BY COALESCE(time_out, time_in) DESC, id DESC LIMIT 6', [$lot['id']])];
            break;
        case 'transactions':
            [$from, $params, $order] = session_filters($lot['id']);
            $data['list'] = paginate('SELECT s.*', $from, $params, $order);
            break;
        case 'history':
            [$from, $to] = date_range(7);
            $days = daily_activity($lot['id'], $from, $to);
            $data += ['from' => $from, 'to' => $to, 'days' => $days,
                'logs' => paginate('SELECT *', "FROM activity_logs WHERE lot_id = ? AND category IN ('parking','guard','business') AND created_at >= ? AND created_at < ? + INTERVAL 1 DAY",
                    [$lot['id'], $from, $to], 'id DESC', 25),
                'avgSecs' => (float)db_value("SELECT AVG(TIMESTAMPDIFF(SECOND, time_in, time_out)) FROM parking_sessions WHERE lot_id = ? AND status = 'Completed' AND time_out >= ? AND time_out < ? + INTERVAL 1 DAY", [$lot['id'], $from, $to]),
                'peak' => db_one("SELECT HOUR(time_in) h, COUNT(*) n FROM parking_sessions WHERE lot_id = ? AND status <> 'Voided' AND time_in >= ? AND time_in < ? + INTERVAL 1 DAY GROUP BY h ORDER BY n DESC, h LIMIT 1", [$lot['id'], $from, $to])];
            break;
        case 'revenue':
            [$from, $to] = date_range(14);
            $data += ['from' => $from, 'to' => $to, 'days' => daily_activity($lot['id'], $from, $to),
                'months' => db_all("SELECT DATE_FORMAT(time_out, '%Y-%m') m, COUNT(*) n, SUM(total_amount) fees, SUM(IF(is_paid, total_amount, 0)) paid FROM parking_sessions
                    WHERE lot_id = ? AND status = 'Completed' AND time_out >= DATE_FORMAT(CURDATE(), '%Y-%m-01') - INTERVAL 11 MONTH GROUP BY m ORDER BY m DESC", [$lot['id']]),
                'today' => lot_today($lot['id'])];
            break;
        case 'guards':
            $data['guards'] = lot_guards($lot['id']);
            break;
        case 'reviews':
            $data['reviews'] = lot_reviews($lot['id']);
            break;
        case 'settings':
            $data['images'] = lot_images($lot['id']);
            break;
    }
    send_security_headers('google');
    render('owner/business', $data);
}

function owner_business_new(): void {
    send_security_headers('google');
    render('owner/business_new', ['title' => 'Add Parking Business']);
}

function owner_business_create(): void {
    [$d, $errors] = validate_lot_input();
    $files = uploaded_files('photos');
    if (count($files) > MAX_LOT_IMAGES) {
        $errors['photos'] = 'You can upload up to ' . MAX_LOT_IMAGES . ' photos.';
    }
    if ($errors) {
        back_with_errors($errors, 'owner/business/new');
    }
    $id = create_lot(uid(), $d);
    log_activity('business', 'Business registered', $d['name'], '', ['lot_id' => $id]);
    notify_admins('New business registration', "{$d['name']} is waiting for approval.", url('admin/business', ['id' => $id]));
    try {
        add_lot_images($id, $files);
        flash("{$d['name']} was submitted for approval.");
    } catch (UserError $ex) {
        flash("{$d['name']} was submitted for approval, but a photo was not saved. " . $ex->getMessage(), 'warning');
    }
    redirect('owner/business', ['id' => $id]);
}

function posted_lot(): array {
    return owned_lot((int)input('lot_id'), uid());
}

function owner_business_update(): void {
    $lot = posted_lot();
    $back = ['id' => $lot['id'], 'tab' => 'settings'];
    [$d, $errors] = validate_lot_input();
    if (!$errors) {
        try {
            update_lot($lot['id'], $d);
        } catch (UserError $ex) {
            $errors['total_spaces'] = $ex->getMessage();
        }
    }
    if ($errors) {
        back_with_errors($errors, 'owner/business', $back);
    }
    log_activity('business', 'Business information updated', $d['name'], '', ['lot_id' => $lot['id']]);
    flash('Changes saved. New rates apply to vehicles that enter from now on.');
    redirect('owner/business', $back);
}

function owner_photos_add(): void {
    $lot = posted_lot();
    try {
        $n = add_lot_images($lot['id'], uploaded_files('photos'));
        $n ? flash("$n photo" . ($n > 1 ? 's' : '') . ' added.') : flash('Choose at least one photo.', 'error');
    } catch (UserError $ex) {
        flash($ex->getMessage(), 'error');
    }
    redirect('owner/business', ['id' => $lot['id'], 'tab' => 'settings']);
}

function owner_photo_action(): void {
    $lot = posted_lot();
    $img = db_one('SELECT * FROM lot_images WHERE id = ? AND lot_id = ?', [(int)input('image_id'), $lot['id']]) ?? throw new HttpError(404, 'Photo not found.');
    if (input('do') === 'cover') {
        db_run('UPDATE lot_images SET is_cover = (id = ?) WHERE lot_id = ?', [$img['id'], $lot['id']]);
        flash('Cover photo updated.');
    } else {
        db_run('DELETE FROM lot_images WHERE id = ?', [$img['id']]);
        if (!str_contains($img['path'], '/')) {
            @unlink(PUBLIC_DIR . '/uploads/lots/' . basename($img['path']));
        }
        flash('Photo removed.');
    }
    redirect('owner/business', ['id' => $lot['id'], 'tab' => 'settings']);
}

function owner_business_toggle(): void {
    $lot = posted_lot();
    $closed = input('closed') === '1' ? 1 : 0;
    db_run('UPDATE parking_lots SET is_closed = ? WHERE id = ?', [$closed, $lot['id']]);
    log_activity('business', $closed ? 'Business temporarily closed' : 'Business reopened', $lot['name'], '', ['lot_id' => $lot['id']]);
    flash($closed ? 'Closed. Guards cannot record new entries until you reopen. Exits still work.' : 'Reopened for new entries.');
    redirect('owner/business', ['id' => $lot['id']]);
}

function owner_business_resubmit(): void {
    $lot = posted_lot();
    if ($lot['approval_status'] !== 'Rejected') {
        throw new UserError('Only rejected businesses can be resubmitted.');
    }
    db_run("UPDATE parking_lots SET approval_status = 'Pending' WHERE id = ?", [$lot['id']]);
    log_activity('business', 'Business resubmitted', $lot['name'], '', ['lot_id' => $lot['id']]);
    notify_admins('Business resubmitted', "{$lot['name']} is waiting for approval.", url('admin/business', ['id' => $lot['id']]));
    flash('Resubmitted for approval.');
    redirect('owner/business', ['id' => $lot['id']]);
}

function owner_guard_assign(): void {
    $lot = posted_lot();
    [$name, $email, $phone] = [input('full_name'), strtolower(input('email')), input('phone')];
    $errors = [];
    $exists = (bool)db_value('SELECT 1 FROM users WHERE email = ?', [$email]);
    $personErrors = person_errors($name, $email, $phone);
    if ($exists) {
        // An existing guard keeps their own name and phone, so only the email matters.
        $personErrors = [];
    }
    $errors += $personErrors;
    $entrance = input('entrance') ?: 'Main entrance';
    $shift = input('shift_hours') ?: '8 AM - 4 PM';
    if (mb_strlen($entrance) > 100 || mb_strlen($shift) > 80) {
        $errors['entrance'] = 'Entrance or shift is too long.';
    }
    if (!$errors) {
        try {
            $temp = assign_guard($lot['id'], current_user(), $name, $email, $phone, $entrance, $shift);
        } catch (UserError $ex) {
            $errors['email'] = $ex->getMessage();
        }
    }
    if ($errors) {
        back_with_errors($errors, 'owner/business', ['id' => $lot['id'], 'tab' => 'guards']);
    }
    flash($temp
        ? "Guard account created. Email: $email — temporary password: $temp — share it now, it is shown only once. The guard must change it at first login."
        : 'Existing guard assigned to this business.', $temp ? 'sticky' : 'success');
    redirect('owner/business', ['id' => $lot['id'], 'tab' => 'guards']);
}

function owner_guard_update(): void {
    $lot = posted_lot();
    $status = ['suspend' => 'Suspended', 'reinstate' => 'Active', 'remove' => 'Removed'][input('do')] ?? throw new HttpError(400, 'Unknown action.');
    set_assignment_status((int)input('assignment_id'), $lot['id'], $status, current_user());
    flash('Assignment updated. Other businesses of this guard are not affected.');
    redirect('owner/business', ['id' => $lot['id'], 'tab' => 'guards']);
}

function owner_session_void(): void {
    $lot = posted_lot();
    try {
        void_session((int)input('session_id'), $lot['id'], current_user(), input('reason'));
        flash('Entry voided. Occupancy was updated.');
    } catch (UserError $ex) {
        flash($ex->getMessage(), 'error');
    }
    redirect('owner/business', ['id' => $lot['id'], 'tab' => 'transactions']);
}

/** CSV of the filtered transactions. */
function owner_export(): void {
    $lot = owned_lot(query_int('id'), uid());
    [$from, $params, $order] = session_filters($lot['id']);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="parkwise-' . $lot['id'] . '-transactions.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Plate', 'Time in', 'Time out', 'Billed hours', 'Recorded fee', 'Status', 'Payment confirmed', 'Receipt', 'Entry guard', 'Exit guard'], ',', '"', '');
    // A leading formula character would be executed by spreadsheet programs.
    $safe = static fn(mixed $v): string => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : (string)$v;
    foreach (db_run("SELECT s.* $from ORDER BY $order LIMIT 20000", $params) as $s) {
        fputcsv($out, array_map($safe, [$s['plate_number'], $s['time_in'], $s['time_out'], $s['hours'], $s['total_amount'], $s['status'],
            $s['is_paid'] ? 'Yes' : 'No', $s['receipt_no'], $s['recorded_by'], $s['recorded_out_by']]), ',', '"', '');
    }
    exit;
}
