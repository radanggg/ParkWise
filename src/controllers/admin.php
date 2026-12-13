<?php
declare(strict_types=1);

/**
 * Super Admin pages. They show accounts, approvals and aggregate occupancy.
 * Plate numbers, individual visits and revenue stay private to each business.
 */

function admin_dashboard(): void {
    $roles = array_column(db_all('SELECT role, COUNT(*) n FROM user_roles GROUP BY role'), 'n', 'role');
    $status = array_column(db_all('SELECT status, COUNT(*) n FROM users GROUP BY status'), 'n', 'status');
    $approval = array_column(db_all('SELECT approval_status, COUNT(*) n FROM parking_lots GROUP BY approval_status'), 'n', 'approval_status');
    $days = [];
    for ($i = 13; $i >= 0; $i--) {
        $days[date('Y-m-d', strtotime("-$i days"))] = ['entries' => 0, 'exits' => 0];
    }
    $from = array_key_first($days);
    foreach (db_all("SELECT DATE(time_in) d, COUNT(*) n FROM parking_sessions WHERE status <> 'Voided' AND time_in >= ? GROUP BY d", [$from]) as $r) {
        $days[$r['d']]['entries'] = (int)$r['n'];
    }
    foreach (db_all("SELECT DATE(time_out) d, COUNT(*) n FROM parking_sessions WHERE status = 'Completed' AND time_out >= ? GROUP BY d", [$from]) as $r) {
        $days[$r['d']]['exits'] = (int)$r['n'];
    }
    render('admin/dashboard', ['title' => 'Platform Overview', 'roles' => $roles,
        'visitsToday' => (int)db_value("SELECT COUNT(*) FROM parking_sessions WHERE status <> 'Voided' AND time_in >= CURDATE()"), 'status' => $status, 'approval' => $approval, 'days' => $days,
        'capacity' => (int)db_value("SELECT COALESCE(SUM(r.capacity), 0) FROM lot_rates r JOIN parking_lots l ON l.id = r.lot_id WHERE l.approval_status = 'Approved'"),
        'occupied' => (int)db_value("SELECT COUNT(*) FROM parking_sessions s JOIN parking_lots l ON l.id = s.lot_id WHERE s.status = 'Active' AND l.approval_status = 'Approved'"),
        'pendingApps' => db_all("SELECT * FROM owner_applications WHERE status = 'Pending' ORDER BY id LIMIT 5"),
        'pendingAppCount' => (int)db_value("SELECT COUNT(*) FROM owner_applications WHERE status = 'Pending'"),
        'pendingLots' => find_lots("l.approval_status = 'Pending'", [], 'l.id LIMIT 5'),
        'reservations' => db_one("SELECT SUM(status = 'Pending') pending, SUM(status = 'No-show' AND expires_at >= NOW() - INTERVAL 30 DAY) no_shows,
            SUM(status IN ('Confirmed','Completed','No-show') AND expires_at >= NOW() - INTERVAL 30 DAY) decided FROM reservations"),
        'logs' => db_all("SELECT * FROM activity_logs WHERE category NOT IN ('parking','reservation') ORDER BY id DESC LIMIT 6")]);
}

function admin_accounts(): void {
    $where = 'FROM users u WHERE 1=1';
    $params = [];
    if (($q = query('q')) !== '') {
        $where .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
        array_push($params, like($q), like($q), like($q));
    }
    if (isset(ROLE_LABELS[query('role')])) {
        $where .= ' AND EXISTS (SELECT 1 FROM user_roles r WHERE r.user_id = u.id AND r.role = ?)';
        $params[] = query('role');
    }
    if (in_array(query('status'), ['Active', 'Warned', 'Suspended', 'Revoked'], true)) {
        $where .= ' AND u.status = ?';
        $params[] = query('status');
    }
    // Customers whose valid ID and driver's license wait for a check
    if (query('ids') === 'pending') {
        $where .= " AND u.id_status = 'pending'";
    }
    render('admin/accounts', ['title' => 'Accounts', 'list' => paginate(
        'SELECT u.id, u.full_name, u.email, u.status, u.id_status, u.created_at, u.last_login_at, (SELECT GROUP_CONCAT(role ORDER BY role) FROM user_roles r WHERE r.user_id = u.id) AS roles',
        $where, $params, 'u.id DESC')]);
}

function admin_target_user(int $id): array {
    return db_one('SELECT * FROM users WHERE id = ?', [$id]) ?? throw new HttpError(404, 'Account not found.');
}

function admin_account(): void {
    $u = admin_target_user(query_int('id'));
    render('admin/account', ['title' => $u['full_name'], 'u' => $u, 'roles' => user_roles((int)$u['id']),
        'lots' => find_lots('l.owner_id = ?', [$u['id']]),
        'assignments' => db_all('SELECT a.*, l.name AS lot_name FROM guard_assignments a JOIN parking_lots l ON l.id = a.lot_id WHERE a.guard_id = ? ORDER BY l.name', [$u['id']]),
        'apps' => db_all('SELECT * FROM owner_applications WHERE user_id = ? ORDER BY id DESC', [$u['id']]),
        'logs' => db_all("SELECT * FROM activity_logs WHERE category NOT IN ('parking','reservation') AND (actor_id = ? OR target_user_id = ?) ORDER BY id DESC LIMIT 30", [$u['id'], $u['id']])]);
}

/** Super Admin accounts, including one's own, cannot be restricted from the web. */
function guard_admin_target(array $u): void {
    if (in_array('superadmin', user_roles((int)$u['id']), true)) {
        throw new UserError('Super Admin accounts cannot be changed here.');
    }
}

function admin_account_status(): void {
    $u = admin_target_user((int)input('id'));
    guard_admin_target($u);
    $status = input('status');
    $reason = input('reason');
    $actions = ['Active' => 'Account reactivated', 'Warned' => 'Warning issued', 'Suspended' => 'Account suspended', 'Revoked' => 'Account access revoked'];
    if (!isset($actions[$status])) {
        throw new HttpError(400, 'Unknown status.');
    }
    if (mb_strlen($reason) < 5 || mb_strlen($reason) > 500) {
        back_with_errors(['reason' => 'Give a reason of 5 to 500 characters.'], 'admin/account', ['id' => $u['id']]);
    }
    db_transaction(function () use ($u, $status, $reason, $actions): void {
        // Raising session_version signs the account out everywhere.
        $bump = in_array($status, LOGIN_ALLOWED, true) ? 0 : 1;
        db_run('UPDATE users SET status = ?, status_reason = ?, session_version = session_version + ? WHERE id = ?', [$status, $reason, $bump, $u['id']]);
        log_activity('account', $actions[$status], $u['full_name'], $reason, ['user_id' => $u['id']]);
        notify((int)$u['id'], 'account', $actions[$status], $reason);
        if ($bump) {
            cancel_account_reservations((int)$u['id']);
        }
    });
    flash($actions[$status] . '.');
    redirect('admin/account', ['id' => $u['id']]);
}

function admin_account_password(): void {
    $u = admin_target_user((int)input('id'));
    guard_admin_target($u);
    $temp = temporary_password();
    set_password((int)$u['id'], $temp, true);
    log_activity('account', 'Password reset by administrator', $u['full_name'], '', ['user_id' => $u['id']]);
    flash("Temporary password for {$u['email']}: $temp (displayed once; change required at next sign-in).", 'sticky');
    redirect('admin/account', ['id' => $u['id']]);
}

function admin_applications(): void {
    $status = in_array(query('status'), ['Pending', 'Approved', 'Rejected'], true) ? query('status') : '';
    render('admin/applications', ['title' => 'Owner Applications', 'list' => paginate(
        "SELECT a.*, (SELECT COUNT(*) FROM application_documents d WHERE d.application_id = a.id AND d.status = 'verified') AS verified",
        'FROM owner_applications a' . ($status ? ' WHERE a.status = ?' : ''), $status ? [$status] : [], "FIELD(a.status, 'Pending') DESC, a.id DESC")]);
}

function admin_find_application(int $id): array {
    return db_one('SELECT * FROM owner_applications WHERE id = ?', [$id]) ?? throw new HttpError(404, 'Application not found.');
}

function application_documents(int $appId): array {
    return db_all('SELECT * FROM application_documents WHERE application_id = ? ORDER BY id', [$appId]);
}

function admin_application(): void {
    $app = admin_find_application(query_int('id'));
    render('admin/application', ['title' => 'Application · ' . $app['applicant_name'], 'app' => $app, 'docs' => application_documents((int)$app['id']),
        'history' => db_all("SELECT r.*, u.full_name AS admin_name FROM approval_records r LEFT JOIN users u ON u.id = r.admin_id WHERE subject_type = 'owner_application' AND subject_id = ? ORDER BY r.id DESC", [$app['id']])]);
}

function admin_document_decide(): void {
    $doc = db_one('SELECT * FROM application_documents WHERE id = ?', [(int)input('id')]) ?? throw new HttpError(404, 'Document not found.');
    $app = admin_find_application((int)$doc['application_id']);
    $back = ['id' => $app['id']];
    $verify = input('decision') === 'verify';
    $reason = input('reason');
    $isId = $doc['doc_type'] === 'Valid ID';
    $problem = match (true) {
        $app['status'] !== 'Pending' => 'This application was already decided.',
        $verify && !$doc['file_path'] => 'There is no file to verify.',
        $verify && $isId && input('name_match') !== '1' => 'Confirm that the name on the ID matches the applicant.',
        !$verify && mb_strlen($reason) < 5 => 'Give a reason of at least 5 characters to reject a document.',
        default => null,
    };
    if ($problem) {
        flash($problem, 'error');
        redirect('admin/application', $back);
    }
    db_transaction(function () use ($doc, $app, $verify, $reason, $isId): void {
        db_run('UPDATE application_documents SET status = ?, reject_reason = ? WHERE id = ?',
            [$verify ? 'verified' : 'rejected', $verify ? null : $reason, $doc['id']]);
        if ($isId) {
            db_run('UPDATE owner_applications SET name_matches = ? WHERE id = ?', [(int)$verify, $app['id']]);
        }
        log_activity('approval', ($verify ? 'Verified' : 'Rejected') . ' document', "{$app['applicant_name']} · {$doc['doc_type']}", $verify ? '' : $reason, ['user_id' => $app['user_id']]);
    });
    flash($doc['doc_type'] . ($verify ? ' verified.' : ' rejected.'));
    redirect('admin/application', $back);
}

function admin_application_decide(): void {
    $id = (int)input('id');
    $approve = input('decision') === 'approve';
    $reason = input('reason');
    try {
        if (!$approve && mb_strlen($reason) < 5) {
            throw new UserError('Give a reason of at least 5 characters to reject the application.');
        }
        db_transaction(function () use ($id, $approve, $reason): void {
            $app = db_one('SELECT * FROM owner_applications WHERE id = ? FOR UPDATE', [$id]) ?? throw new HttpError(404, 'Application not found.');
            if ($app['status'] !== 'Pending') {
                throw new UserError('This application was already decided.');
            }
            if ($approve) {
                $docs = application_documents($id);
                $verified = count(array_filter($docs, static fn($d) => $d['status'] === 'verified'));
                if (!$docs || $verified < count($docs) || !$app['name_matches']) {
                    throw new UserError('The valid ID must be verified, with a name matching the applicant, before approval.');
                }
                if (!$app['user_id']) {
                    throw new UserError('The applicant no longer has an account.');
                }
                db_run("INSERT IGNORE INTO user_roles (user_id, role) VALUES (?, 'owner')", [$app['user_id']]);
                db_run("DELETE FROM user_roles WHERE user_id = ? AND role = 'applicant'", [$app['user_id']]);
            }
            $status = $approve ? 'Approved' : 'Rejected';
            db_run('UPDATE owner_applications SET status = ?, rejection_reason = ? WHERE id = ?', [$status, $approve ? null : $reason, $id]);
            db_run("INSERT INTO approval_records (subject_type, subject_id, subject_name, decision, reason, admin_id) VALUES ('owner_application', ?, ?, ?, ?, ?)",
                [$id, mb_substr($app['applicant_name'] . ($app['business_name'] ? " · {$app['business_name']}" : ''), 0, 160), $status, $reason ?: null, uid()]);
            log_activity('approval', "Owner application " . strtolower($status), "{$app['applicant_name']} · {$app['business_name']}", $reason, ['user_id' => $app['user_id']]);
            if ($app['user_id']) {
                notify((int)$app['user_id'], 'approval', 'Owner application ' . strtolower($status),
                    $approve ? 'Owner access granted.' : $reason,
                    url($approve ? 'owner/businesses' : 'apply'));
            }
        });
        flash($approve ? 'Application approved. Owner access granted.' : 'Application rejected.');
    } catch (UserError $ex) {
        flash($ex->getMessage(), 'error');
    }
    redirect('admin/application', ['id' => $id]);
}

function admin_businesses(): void {
    $where = '1=1';
    $params = [];
    if (($q = query('q')) !== '') {
        $where .= ' AND (l.name LIKE ? OR a.name LIKE ? OR l.address LIKE ? OR u.full_name LIKE ?)';
        array_push($params, like($q), like($q), like($q), like($q));
    }
    if (in_array(query('status'), ['Pending', 'Approved', 'Rejected', 'Suspended'], true)) {
        $where .= ' AND l.approval_status = ?';
        $params[] = query('status');
    }
    $lots = find_lots($where, $params, "FIELD(l.approval_status, 'Pending') DESC, l.name LIMIT 300");
    send_security_headers('maptiler');
    render('admin/businesses', maptiler_assets() + ['title' => 'Businesses', 'lots' => $lots,
        'mapData' => array_map(static fn($l) => lot_map_data($l, 'admin/business'), $lots)]);
}

function admin_business(): void {
    $lot = find_lot(query_int('id')) ?? throw new HttpError(404, 'Business not found.');
    send_security_headers('maptiler');
    render('admin/business', maptiler_assets() + ['title' => $lot['name'], 'lot' => $lot, 'images' => lot_images($lot['id']), 'mapData' => [lot_map_data($lot, 'admin/business')],
        'docs' => lot_documents($lot['id']), 'docsReady' => lot_documents_ready($lot['id']),
        'guardCount' => (int)db_value("SELECT COUNT(*) FROM guard_assignments WHERE lot_id = ? AND status = 'Active'", [$lot['id']]),
        'history' => db_all("SELECT r.*, u.full_name AS admin_name FROM approval_records r LEFT JOIN users u ON u.id = r.admin_id WHERE subject_type = 'business' AND subject_id = ? ORDER BY r.id DESC", [$lot['id']])]);
}

/** Allowed moves: current status => [action => new status]. */
const BUSINESS_DECISIONS = [
    'Pending' => ['approve' => 'Approved', 'reject' => 'Rejected'],
    'Approved' => ['suspend' => 'Suspended'],
    'Rejected' => ['approve' => 'Approved'],
    'Suspended' => ['reinstate' => 'Approved'],
];

function admin_business_decide(): void {
    $id = (int)input('id');
    $action = input('decision');
    $reason = input('reason');
    try {
        db_transaction(function () use ($id, $action, $reason): void {
            $lot = db_one('SELECT * FROM parking_lots WHERE id = ? FOR UPDATE', [$id]) ?? throw new HttpError(404, 'Business not found.');
            $new = BUSINESS_DECISIONS[$lot['approval_status']][$action] ?? throw new UserError('This decision is not available for the current status.');
            if (in_array($action, ['reject', 'suspend'], true) && mb_strlen($reason) < 5) {
                throw new UserError('Give a reason of at least 5 characters.');
            }
            if ($action === 'approve' && !lot_documents_ready($id)) {
                throw new UserError('Verify the land title and business permit of this business before approving it.');
            }
            db_run('UPDATE parking_lots SET approval_status = ?, approval_note = ? WHERE id = ?', [$new, $reason ?: null, $id]);
            $label = $action === 'reinstate' ? 'Reinstated' : $new;
            db_run("INSERT INTO approval_records (subject_type, subject_id, subject_name, decision, reason, admin_id) VALUES ('business', ?, ?, ?, ?, ?)",
                [$id, $lot['name'], $label, $reason ?: null, uid()]);
            log_activity('approval', 'Business ' . strtolower($label), $lot['name'], $reason, ['lot_id' => $id, 'user_id' => $lot['owner_id']]);
            if ($new !== 'Approved') {
                cancel_lot_reservations($id, UNAVAILABLE_RESERVATION_NOTE);
            }
            notify((int)$lot['owner_id'], 'approval', "{$lot['name']}: " . strtolower($label), $reason, url('owner/business', ['id' => $id]));
        });
        flash('Decision recorded.');
    } catch (UserError $ex) {
        flash($ex->getMessage(), 'error');
    }
    redirect('admin/business', ['id' => $id]);
}

/**
 * Verifies or rejects one document of a business. Verifying the land title also confirms that the name on it
 * matches the owner. A rejection tells the owner what to upload again.
 */
function admin_lot_document_decide(): void {
    $doc = db_one('SELECT d.*, l.name AS lot_name, l.owner_id, u.full_name AS owner_name FROM lot_documents d
        JOIN parking_lots l ON l.id = d.lot_id JOIN users u ON u.id = l.owner_id WHERE d.id = ?', [(int)input('id')]) ?? throw new HttpError(404, 'Document not found.');
    $verify = input('decision') === 'verify';
    $reason = input('reason');
    $problem = match (true) {
        $verify && $doc['doc_type'] === 'Land Title' && input('name_match') !== '1' => "Confirm that the name on the land title matches the owner, {$doc['owner_name']}.",
        !$verify && mb_strlen($reason) < 5 => 'Give a reason of at least 5 characters to reject a document.',
        default => null,
    };
    if ($problem) {
        flash($problem, 'error');
        redirect('admin/business', ['id' => $doc['lot_id']]);
    }
    db_transaction(function () use ($doc, $verify, $reason): void {
        db_run('UPDATE lot_documents SET status = ?, reject_reason = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?',
            [$verify ? 'verified' : 'rejected', $verify ? null : $reason, uid(), $doc['id']]);
        log_activity('approval', ($verify ? 'Verified' : 'Rejected') . ' business document', "{$doc['lot_name']} · {$doc['doc_type']}", $verify ? '' : $reason,
            ['lot_id' => $doc['lot_id'], 'user_id' => $doc['owner_id']]);
        if (!$verify) {
            notify((int)$doc['owner_id'], 'approval', "{$doc['lot_name']}: {$doc['doc_type']} rejected", "$reason Upload a new file under Documents.",
                url('owner/business', ['id' => $doc['lot_id'], 'tab' => 'documents']));
        }
    });
    flash($doc['doc_type'] . ($verify ? ' verified.' : ' rejected. The owner was notified.'));
    redirect('admin/business', ['id' => $doc['lot_id']]);
}

/** Verifies or rejects a customer's valid ID and driver's license. A rejection tells the customer what to upload again. */
function admin_identity_decide(): void {
    $u = db_one('SELECT * FROM users WHERE id = ?', [(int)input('id')]) ?? throw new HttpError(404, 'Account not found.');
    $verify = input('decision') === 'verify';
    $reason = input('reason');
    if (!$u['id_file'] || !$u['license_file']) {
        flash('This account has no ID to check.', 'error');
        redirect('admin/account', ['id' => $u['id']]);
    }
    if (!$verify && mb_strlen($reason) < 5) {
        back_with_errors(['reason' => 'Give a reason of at least 5 characters, so the customer knows what to fix.'], 'admin/account', ['id' => $u['id']]);
    }
    db_run('UPDATE users SET id_status = ?, id_note = ? WHERE id = ?', [$verify ? 'verified' : 'rejected', $verify ? null : $reason, $u['id']]);
    log_activity('account', $verify ? 'Identity verified' : 'Identity rejected', $u['full_name'], $verify ? '' : $reason, ['user_id' => $u['id']]);
    notify((int)$u['id'], 'account', $verify ? 'Your ID is verified' : 'Please upload your ID again',
        $verify ? 'Your valid ID and driver\'s license were checked.' : "$reason Upload a new photo under Settings.", url('profile'));
    flash($verify ? 'Identity verified.' : 'Identity rejected. The customer was notified.');
    redirect('admin/account', ['id' => $u['id']]);
}

function admin_monitoring(): void {
    $tab = in_array(query('tab'), ['parking', 'approvals'], true) ? query('tab') : 'logs';
    $data = ['title' => 'Monitoring', 'tab' => $tab];
    if ($tab === 'logs') {
        // Vehicle and reservation logs contain plate numbers, so they are never listed here.
        $where = "FROM activity_logs WHERE category NOT IN ('parking','reservation')";
        $params = [];
        if (in_array(query('category'), ['account', 'approval', 'business', 'guard', 'review'], true)) {
            $where .= ' AND category = ?';
            $params[] = query('category');
        }
        if (($q = query('q')) !== '') {
            $where .= ' AND (actor LIKE ? OR action LIKE ? OR target LIKE ?)';
            array_push($params, like($q), like($q), like($q));
        }
        if ($d = valid_date(query('from'))) {
            $where .= ' AND created_at >= ?';
            $params[] = $d;
        }
        if ($d = valid_date(query('to'))) {
            $where .= ' AND created_at < ? + INTERVAL 1 DAY';
            $params[] = $d;
        }
        $data['list'] = paginate('SELECT *', $where, $params, 'id DESC', 30);
    } elseif ($tab === 'approvals') {
        $data['list'] = paginate('SELECT r.*, u.full_name AS admin_name', 'FROM approval_records r LEFT JOIN users u ON u.id = r.admin_id', [], 'r.id DESC', 30);
    } else {
        $data['rows'] = db_all("SELECT l.id, l.name, (SELECT COALESCE(SUM(r.capacity), 0) FROM lot_rates r WHERE r.lot_id = l.id) AS total_spaces,
                (SELECT COUNT(*) FROM parking_sessions s WHERE s.lot_id = l.id AND s.status = 'Active') AS occupied,
                (SELECT COUNT(*) FROM parking_sessions s WHERE s.lot_id = l.id AND s.status <> 'Voided' AND s.time_in >= CURDATE()) AS entries,
                (SELECT COUNT(*) FROM parking_sessions s WHERE s.lot_id = l.id AND s.status = 'Completed' AND s.time_out >= CURDATE()) AS exits,
                (SELECT COUNT(*) FROM parking_sessions s WHERE s.lot_id = l.id AND s.status <> 'Voided' AND s.time_in >= CURDATE() - INTERVAL 6 DAY) AS entries7
            FROM parking_lots l WHERE l.approval_status IN ('Approved','Suspended') ORDER BY entries7 DESC, l.name");
    }
    render('admin/monitoring', $data);
}

/** Corrections anyone reported about a business's details. */
function admin_reports(): void {
    $status = in_array(query('status'), ['Open', 'Resolved', 'all'], true) ? query('status') : 'Open';
    render('admin/reports', ['title' => 'Information Reports', 'status' => $status, 'list' => paginate(
        'SELECT r.*, l.name AS lot_name, u.full_name AS admin_name',
        'FROM lot_reports r JOIN parking_lots l ON l.id = r.lot_id LEFT JOIN users u ON u.id = r.resolved_by' . ($status !== 'all' ? ' WHERE r.status = ?' : ''),
        $status !== 'all' ? [$status] : [], 'r.id DESC')]);
}

function admin_report_resolve(): void {
    $id = (int)input('id');
    $note = mb_substr(input('note'), 0, 500);
    $report = db_one('SELECT r.*, l.name AS lot_name FROM lot_reports r JOIN parking_lots l ON l.id = r.lot_id WHERE r.id = ?', [$id])
        ?? throw new HttpError(404, 'Report not found.');
    if ($report['status'] === 'Open') {
        db_run("UPDATE lot_reports SET status = 'Resolved', resolution_note = ?, resolved_by = ?, resolved_at = NOW() WHERE id = ? AND status = 'Open'", [$note ?: null, uid(), $id]);
        log_activity('business', 'Information report resolved', $report['lot_name'], $note, ['lot_id' => $report['lot_id']]);
        flash('Report resolved.');
    }
    redirect('admin/reports');
}

/** Vehicles registered with their OR/CR: the ones waiting first, then (tab=all) every OR/CR registration. */
function admin_vehicles(): void {
    $all = query('tab') === 'all';
    $where = "FROM vehicles v JOIN users u ON u.id = v.user_id WHERE v.proof = 'orcr'" . ($all ? '' : " AND v.status = 'pending'");
    $params = [];
    if (($q = query('q')) !== '') {
        $where .= ' AND (v.plate_number LIKE ? OR u.full_name LIKE ?)';
        array_push($params, like($q), like($q));
    }
    render('admin/vehicles', ['title' => 'Vehicles', 'all' => $all,
        'list' => paginate('SELECT v.*, u.full_name, u.email, u.id_status', $where, $params, "v.status = 'pending' DESC, v.created_at DESC")]);
}

function admin_vehicle_decide(): void {
    $verify = input('decision') === 'verify';
    try {
        $v = decide_vehicle(current_user(), (int)input('id'), $verify, input('reason'));
    } catch (UserError $ex) {
        back_with_errors(['reason' => $ex->getMessage()], 'admin/vehicles');
    }
    flash($v['plate_number'] . ($verify ? ' verified. Its visits now show in the customer\'s history.' : ' rejected. The customer was notified.'));
    redirect('admin/vehicles');
}
