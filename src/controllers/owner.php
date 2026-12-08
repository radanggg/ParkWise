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
    $ids = array_column($lots, 'id');
    $in = $ids ? implode(',', array_fill(0, count($ids), '?')) : '0';
    send_security_headers('maptiler');
    render('owner/businesses', maptiler_assets() + ['title' => 'Dashboard', 'lots' => $filtered, 'allCount' => $all, 'totals' => owner_totals(uid()),
        // Per business: active guards and documents still to upload or fix, for the cards.
        'guardCounts' => array_column(db_all("SELECT lot_id, COUNT(*) n FROM guard_assignments WHERE status = 'Active' AND lot_id IN ($in) GROUP BY lot_id", $ids), 'n', 'lot_id'),
        'docState' => array_combine($ids, array_map('lot_document_state', $ids)),
        // Every guard working at the owner's businesses, with those businesses. A guard may also work for other owners.
        'guards' => db_all("SELECT u.id, u.full_name, u.phone, u.status AS account_status, COUNT(*) AS jobs, SUM(a.status = 'Active') AS active,
                GROUP_CONCAT(CONCAT(l.name, IF(a.status = 'Active', '', ' (suspended)')) ORDER BY l.name SEPARATOR '|') AS businesses
            FROM guard_assignments a JOIN users u ON u.id = a.guard_id JOIN parking_lots l ON l.id = a.lot_id
            WHERE l.owner_id = ? AND a.status <> 'Removed' GROUP BY u.id, u.full_name, u.phone, u.status ORDER BY u.full_name", [uid()]),
        'openAdd' => query('add') === '1',
        'mapData' => array_map(static fn($l) => lot_map_data($l, 'owner/business'), $filtered)]);
}

const OWNER_TABS = ['overview' => 'Overview', 'transactions' => 'Transactions', 'reservations' => 'Reservations', 'reports' => 'Reports',
    'guards' => 'Guards', 'documents' => 'Documents', 'reviews' => 'Reviews', 'settings' => 'Settings'];
/** Former tabs, now part of Reports. Old links keep working. */
const OWNER_TAB_ALIASES = ['history' => 'reports', 'revenue' => 'reports'];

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
    $tab = OWNER_TAB_ALIASES[query('tab')] ?? query('tab');
    $tab = isset(OWNER_TABS[$tab]) ? $tab : 'overview';
    $data = ['title' => $lot['name'], 'lot' => $lot, 'tab' => $tab, 'docsToFix' => lot_documents_to_fix($lot['id'])];
    switch ($tab) {
        case 'overview':
            $data += ['today' => lot_today($lot['id']), 'images' => lot_images($lot['id']), 'mapData' => [lot_map_data($lot, 'owner/business')],
                'guards' => lot_guards($lot['id']), 'docs' => lot_documents($lot['id']),
                'upcoming' => count(lot_upcoming_reservations($lot['id'])),
                'recent' => db_all('SELECT * FROM parking_sessions WHERE lot_id = ? ORDER BY COALESCE(time_out, time_in) DESC, id DESC LIMIT 6', [$lot['id']])];
            break;
        case 'transactions':
            [$from, $params, $order] = session_filters($lot['id']);
            $data['list'] = paginate('SELECT s.*', $from, $params, $order);
            break;
        case 'reservations':
            // Arrivals from a week ago to tomorrow by default: bookings reach 24 hours ahead.
            $to = valid_date(query('to')) ?? date('Y-m-d', strtotime('+1 day'));
            $from = valid_date(query('from')) ?? date('Y-m-d', strtotime('-6 days'));
            if ($from > $to) {
                [$from, $to] = [$to, $from];
            }
            $from = max($from, date('Y-m-d', strtotime("$to -366 days")));
            $status = isset(RESERVATION_TONES[query('status')]) ? query('status') : '';
            $where = 'FROM reservations v LEFT JOIN users g ON g.id = v.confirmed_by WHERE v.lot_id = ? AND v.arrival_at >= ? AND v.arrival_at < ? + INTERVAL 1 DAY';
            $params = [$lot['id'], $from, $to];
            if ($status !== '') {
                $where .= ' AND v.status = ?';
                $params[] = $status;
            }
            $data += ['from' => $from, 'to' => $to, 'status' => $status, 'stats' => reservation_stats($lot['id'], $from, $to),
                'list' => paginate('SELECT v.*, g.full_name AS guard_name', $where, $params, 'v.arrival_at DESC, v.id DESC')];
            break;
        case 'reports':
            [$from, $to] = date_range(14);
            $data += ['from' => $from, 'to' => $to, 'days' => daily_activity($lot['id'], $from, $to),
                'types' => type_breakdown($lot['id'], $from, $to),
                'avgSecs' => (float)db_value("SELECT AVG(TIMESTAMPDIFF(SECOND, time_in, time_out)) FROM parking_sessions WHERE lot_id = ? AND status = 'Completed' AND time_out >= ? AND time_out < ? + INTERVAL 1 DAY", [$lot['id'], $from, $to]),
                'peak' => db_one("SELECT HOUR(time_in) h, COUNT(*) n FROM parking_sessions WHERE lot_id = ? AND status <> 'Voided' AND time_in >= ? AND time_in < ? + INTERVAL 1 DAY GROUP BY h ORDER BY n DESC, h LIMIT 1", [$lot['id'], $from, $to]),
                'months' => db_all("SELECT DATE_FORMAT(time_out, '%Y-%m') m, COUNT(*) n, SUM(total_amount) fees, SUM(IF(is_paid, total_amount, 0)) paid FROM parking_sessions
                    WHERE lot_id = ? AND status = 'Completed' AND time_out >= DATE_FORMAT(CURDATE(), '%Y-%m-01') - INTERVAL 11 MONTH GROUP BY m ORDER BY m DESC", [$lot['id']]),
                'logs' => paginate('SELECT *', "FROM activity_logs WHERE lot_id = ? AND category IN ('parking','reservation','guard','business') AND created_at >= ? AND created_at < ? + INTERVAL 1 DAY",
                    [$lot['id'], $from, $to], 'id DESC', 25)];
            break;
        case 'guards':
            $data['guards'] = lot_guards($lot['id']);
            break;
        case 'documents':
            $data['docs'] = lot_documents($lot['id']);
            break;
        case 'reviews':
            $data['reviews'] = lot_reviews($lot['id']);
            break;
        case 'settings':
            $data['images'] = lot_images($lot['id']);
            break;
    }
    // Only the overview (map) and settings (location picker) tabs show a map.
    if (in_array($tab, ['overview', 'settings'], true)) {
        send_security_headers('maptiler');
        $data += maptiler_assets();
    }
    render('owner/business', $data);
}

/** Adding a business is a pop-up form on the dashboard; this address opens it. */
function owner_business_new(): void {
    redirect('owner/businesses', ['add' => 1]);
}

/** A new business with its ownership documents, sent for Super Admin approval. */
function owner_business_create(): void {
    [$d, $errors] = validate_lot_input();
    $errors += lot_document_errors();
    $files = uploaded_files('photos');
    if (count($files) > MAX_LOT_IMAGES) {
        $errors['photos'] = 'You can upload up to ' . MAX_LOT_IMAGES . ' photos.';
    }
    if ($errors) {
        back_with_errors($errors, 'owner/businesses', ['add' => 1]);
    }
    [$stored, $fileErrors] = store_lot_documents();
    if ($fileErrors) {
        back_with_errors($fileErrors, 'owner/businesses', ['add' => 1]);
    }
    // The business, its rates, amenities and documents are saved together or not at all.
    try {
        $id = db_transaction(function () use ($d, $stored): int {
            $id = create_lot(uid(), $d);
            save_lot_documents($id, $stored, current_user()['full_name']);
            log_activity('business', 'Business registered', $d['name'], 'Documents: ' . implode(', ', array_keys($stored)), ['lot_id' => $id]);
            notify_admins('New business registration', "{$d['name']} and its documents are waiting for approval.", url('admin/business', ['id' => $id]));
            return $id;
        });
    } catch (Throwable $ex) {
        discard_documents($stored);
        throw $ex;
    }
    try {
        add_lot_images($id, $files);
        flash("{$d['name']} submitted for approval.");
    } catch (UserError $ex) {
        flash("{$d['name']} submitted for approval. A photo was not saved: " . $ex->getMessage(), 'warning');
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
            $errors['vehicles'] = $ex->getMessage();
        }
    }
    if ($errors) {
        back_with_errors($errors, 'owner/business', $back);
    }
    log_activity('business', 'Business information updated', $d['name'], '', ['lot_id' => $lot['id']]);
    flash('Business information updated.');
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
    $cancelled = db_transaction(function () use ($lot, $closed): int {
        db_run('UPDATE parking_lots SET is_closed = ? WHERE id = ?', [$closed, $lot['id']]);
        log_activity('business', $closed ? 'Business temporarily closed' : 'Business reopened', $lot['name'], '', ['lot_id' => $lot['id']]);
        return $closed ? cancel_lot_reservations($lot['id'], CLOSED_RESERVATION_NOTE) : 0;
    });
    flash($closed ? 'Business closed to new entries.' . ($cancelled ? " $cancelled upcoming reservation" . ($cancelled === 1 ? ' was cancelled and the customer' : 's were cancelled and the customers') . ' notified.' : '') : 'Business reopened.');
    redirect('owner/business', ['id' => $lot['id']]);
}

function owner_business_resubmit(): void {
    $lot = posted_lot();
    if ($lot['approval_status'] !== 'Rejected') {
        throw new UserError('Only rejected businesses can be resubmitted.');
    }
    if (lot_documents_to_fix($lot['id'])) {
        flash('Upload the missing or rejected documents first, under Documents.', 'error');
        redirect('owner/business', ['id' => $lot['id'], 'tab' => 'documents']);
    }
    db_run("UPDATE parking_lots SET approval_status = 'Pending' WHERE id = ?", [$lot['id']]);
    log_activity('business', 'Business resubmitted', $lot['name'], '', ['lot_id' => $lot['id']]);
    notify_admins('Business resubmitted', "{$lot['name']} is waiting for approval.", url('admin/business', ['id' => $lot['id']]));
    flash('Submitted for approval.');
    redirect('owner/business', ['id' => $lot['id']]);
}

/** Adds a guard by name and contact number. No email or password: the guard signs in at the gate by name. */
function owner_guard_assign(): void {
    $lot = posted_lot();
    [$name, $phone] = [name_input(), input('phone')];
    $errors = name_errors($name);
    if (!preg_match('/^\+?[0-9 ()-]{7,20}$/', $phone)) {
        $errors['phone'] = 'Enter the guard\'s contact number. It tells guards with the same name apart.';
    }
    $entrance = input('entrance') ?: 'Main entrance';
    $shift = input('shift_hours') ?: '8 AM - 4 PM';
    if (mb_strlen($entrance) > 100 || mb_strlen($shift) > 80) {
        $errors['entrance'] = 'Entrance or shift is too long.';
    }
    if (!$errors) {
        try {
            $added = assign_guard($lot['id'], current_user(), $name, $phone, $entrance, $shift);
        } catch (UserError $ex) {
            $errors['first_name'] = $ex->getMessage();
        }
    }
    if ($errors) {
        back_with_errors($errors, 'owner/business', ['id' => $lot['id'], 'tab' => 'guards']);
    }
    flash($added['existing']
        ? "{$added['name']} already works as a guard at other businesses and is now a guard here too."
        : "{$added['name']} was added. They sign in at the gate by choosing {$lot['name']} and typing their name.");
    redirect('owner/business', ['id' => $lot['id'], 'tab' => 'guards']);
}

/** Uploads or replaces one document of a business. It goes back to pending review by the Super Admin. */
function owner_document_upload(): void {
    $lot = posted_lot();
    $type = input('doc_type');
    if (!isset(LOT_DOCUMENTS[$type])) {
        throw new HttpError(400, 'Unknown document.');
    }
    $field = lot_document_field($type);
    $back = ['id' => $lot['id'], 'tab' => 'documents'];
    if (($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        back_with_errors([$field => "Choose the $type file."], 'owner/business', $back);
    }
    [$stored, $errors] = store_documents([$type => $field]);
    if ($errors) {
        back_with_errors($errors, 'owner/business', $back);
    }
    db_transaction(function () use ($lot, $stored, $type): void {
        save_lot_documents($lot['id'], $stored, current_user()['full_name']);
        log_activity('business', 'Document uploaded', "{$lot['name']} · $type", '', ['lot_id' => $lot['id']]);
        notify_admins('Business document uploaded', "{$lot['name']}: a new $type is waiting for verification.", url('admin/business', ['id' => $lot['id']]));
    });
    flash("$type uploaded. The administrator will verify it" . ($lot['approval_status'] === 'Rejected' ? '; resubmit the business when every document is uploaded.' : '.'));
    redirect('owner/business', $back);
}

function owner_guard_update(): void {
    $lot = posted_lot();
    $status = ['suspend' => 'Suspended', 'reinstate' => 'Active', 'remove' => 'Removed'][input('do')] ?? throw new HttpError(400, 'Unknown action.');
    set_assignment_status((int)input('assignment_id'), $lot['id'], $status, current_user());
    flash('Guard assignment updated.');
    redirect('owner/business', ['id' => $lot['id'], 'tab' => 'guards']);
}

function owner_session_void(): void {
    $lot = posted_lot();
    try {
        void_session((int)input('session_id'), $lot['id'], current_user(), input('reason'));
        flash('Entry voided.');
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
    fputcsv($out, ['Plate', 'Vehicle type', 'Time in', 'Time out', 'Billed hours', 'Recorded fee', 'Status', 'Payment confirmed', 'Receipt', 'Entry guard', 'Exit guard'], ',', '"', '');
    // A leading formula character would be executed by spreadsheet programs.
    $safe = static fn(mixed $v): string => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : (string)$v;
    foreach (db_run("SELECT s.* $from ORDER BY $order LIMIT 20000", $params) as $s) {
        fputcsv($out, array_map($safe, [$s['plate_number'], $s['vehicle_type'], $s['time_in'], $s['time_out'], $s['hours'], $s['total_amount'], $s['status'],
            $s['is_paid'] ? 'Yes' : 'No', $s['receipt_no'], $s['recorded_by'], $s['recorded_out_by']]), ',', '"', '');
    }
    exit;
}
