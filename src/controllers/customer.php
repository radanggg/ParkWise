<?php
declare(strict_types=1);

function customer_dashboard(): void {
    $lots = find_lots(LOT_PUBLIC, [], '(rating IS NULL), rating DESC, l.name');
    // Open businesses with free space come first; the browser re-sorts by distance once location is shared.
    usort($lots, static fn($a, $b) => [$b['state'] === 'Open' && $b['available'] > 0, $b['rating'] ?? 0] <=> [$a['state'] === 'Open' && $a['available'] > 0, $a['rating'] ?? 0]);
    send_security_headers('maptiler');
    render('customer/dashboard', maptiler_assets() + [
        'title' => 'Dashboard', 'user' => current_user(), 'lots' => $lots,
        'mapData' => array_map(static fn($l) => lot_map_data($l, 'lot'), $lots),
        'parkedNow' => db_all('SELECT s.*, l.name AS lot_name ' . customer_sessions_sql() . " AND s.status = 'Active' ORDER BY s.time_in DESC", [uid()]),
        'vehicles' => customer_vehicle_list(),
        'visits' => (int)db_value('SELECT COUNT(*) ' . customer_sessions_sql(), [uid()]),
        'notifications' => recent_notifications(uid(), 4),
    ]);
}

function customer_vehicle_list(): array {
    return db_all('SELECT * FROM vehicles WHERE user_id = ? ORDER BY is_default DESC, id', [uid()]);
}

function customer_favorites(): void {
    render('customer/favorites', ['title' => 'Saved Parking', 'favorites' => favorite_ids(),
        'lots' => find_lots(LOT_PUBLIC . ' AND l.id IN (SELECT lot_id FROM favorites WHERE user_id = ?)', [uid()])]);
}

function customer_toggle_favorite(): void {
    $lot = find_public_lot((int)input('lot_id')) ?? throw new HttpError(404, 'This parking business is not available.');
    if (db_run('DELETE FROM favorites WHERE user_id = ? AND lot_id = ?', [uid(), $lot['id']])->rowCount() === 0) {
        db_run('INSERT IGNORE INTO favorites (user_id, lot_id) VALUES (?, ?)', [uid(), $lot['id']]);
        flash($lot['name'] . ' saved.');
    } else {
        flash($lot['name'] . ' removed from saved parking.');
    }
    $back = input('back');
    redirect(in_array($back, ['find', 'lot', 'customer/favorites'], true) ? $back : 'find', $back === 'lot' ? ['id' => $lot['id']] : []);
}

const VEHICLE_TYPES = ['Sedan', 'SUV', 'Hatchback', 'Pickup', 'Van', 'Motorcycle', 'Other'];

function customer_vehicles(): void {
    render('customer/vehicles', ['title' => 'My Vehicles', 'vehicles' => customer_vehicle_list()]);
}

function customer_vehicle_add(): void {
    $errors = [];
    $plate = '';
    try {
        $plate = clean_plate(input('plate_number'));
        if (db_value('SELECT 1 FROM vehicles WHERE plate_key = ?', [plate_key($plate)])) {
            $errors['plate_number'] = 'This plate number is already registered to an account.';
        }
    } catch (UserError $ex) {
        $errors['plate_number'] = $ex->getMessage();
    }
    if (mb_strlen(input('make_model')) < 2 || mb_strlen(input('make_model')) > 100) {
        $errors['make_model'] = 'Enter the make and model.';
    }
    if (!in_array(input('vehicle_type'), VEHICLE_TYPES, true)) {
        $errors['vehicle_type'] = 'Choose a vehicle type.';
    }
    if (mb_strlen(input('color')) > 40) {
        $errors['color'] = 'Color can be at most 40 characters.';
    }
    if ($errors) {
        back_with_errors($errors, 'customer/vehicles');
    }
    $first = !db_value('SELECT 1 FROM vehicles WHERE user_id = ?', [uid()]);
    try {
        db_run('INSERT INTO vehicles (user_id, make_model, plate_number, plate_key, vehicle_type, color, is_default) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [uid(), input('make_model'), $plate, plate_key($plate), input('vehicle_type'), input('color') ?: null, (int)$first]);
    } catch (PDOException $ex) {
        if (($ex->errorInfo[1] ?? 0) !== 1062) {
            throw $ex;
        }
        back_with_errors(['plate_number' => 'This plate number is already registered to an account.'], 'customer/vehicles');
    }
    flash('Vehicle added. New visits with this plate will appear in your history.');
    redirect('customer/vehicles');
}

function own_vehicle(): array {
    return db_one('SELECT * FROM vehicles WHERE id = ? AND user_id = ?', [(int)input('id'), uid()]) ?? throw new HttpError(404, 'Vehicle not found.');
}

function customer_vehicle_default(): void {
    $v = own_vehicle();
    db_run('UPDATE vehicles SET is_default = (id = ?) WHERE user_id = ?', [$v['id'], uid()]);
    flash($v['plate_number'] . ' is now your default vehicle.');
    redirect('customer/vehicles');
}

function customer_vehicle_delete(): void {
    $v = own_vehicle();
    db_transaction(function () use ($v): void {
        db_run('DELETE FROM vehicles WHERE id = ?', [$v['id']]);
        if ($v['is_default']) {
            db_run('UPDATE vehicles SET is_default = 1 WHERE user_id = ? ORDER BY id LIMIT 1', [uid()]);
        }
    });
    flash($v['plate_number'] . ' removed.');
    redirect('customer/vehicles');
}

function customer_history(): void {
    render('customer/history', ['title' => 'Parking History',
        'list' => paginate('SELECT s.*, l.name AS lot_name', customer_sessions_sql(), [uid()], 's.time_in DESC'),
        'spent' => (float)db_value('SELECT COALESCE(SUM(s.total_amount), 0) ' . customer_sessions_sql() . ' AND s.is_paid = 1', [uid()])]);
}

function customer_reviews(): void {
    $reviewable = find_lots(LOT_PUBLIC . " AND l.owner_id <> ? AND l.id NOT IN (SELECT lot_id FROM reviews WHERE user_id = ?)
        AND l.id IN (SELECT s.lot_id " . customer_sessions_sql() . " AND s.status = 'Completed' AND s.is_paid = 1)", [uid(), uid(), uid()]);
    render('customer/reviews', ['title' => 'My Reviews', 'reviewable' => $reviewable,
        'reviews' => db_all('SELECT r.*, l.name AS lot_name FROM reviews r JOIN parking_lots l ON l.id = r.lot_id WHERE r.user_id = ? ORDER BY r.created_at DESC', [uid()])]);
}

function customer_review_save(): void {
    $lot = find_public_lot((int)input('lot_id')) ?? throw new HttpError(404, 'This parking business is not available.');
    try {
        save_review($lot, current_user(), (int)input('rating'), input('comment'));
    } catch (UserError $ex) {
        back_with_errors(['review' => $ex->getMessage()], 'lot', ['id' => $lot['id']]);
    }
    flash('Your review is published.');
    redirect('lot', ['id' => $lot['id']]);
}

const DOCUMENT_LABELS = ['Land Title', 'Business Permit', 'Valid ID'];

function latest_application(): ?array {
    return db_one('SELECT * FROM owner_applications WHERE user_id = ? ORDER BY id DESC LIMIT 1', [uid()]);
}

function customer_apply(): void {
    $app = latest_application();
    render('customer/apply', ['title' => 'Become an Owner', 'user' => current_user(), 'app' => $app,
        'isOwner' => in_array('owner', current_user()['roles'], true),
        'docs' => $app ? db_all('SELECT * FROM application_documents WHERE application_id = ? ORDER BY id', [$app['id']]) : []]);
}

function customer_apply_submit(): void {
    $user = current_user();
    if (in_array('owner', $user['roles'], true)) {
        throw new UserError('Your account is already an owner account.');
    }
    if ((latest_application()['status'] ?? '') === 'Pending') {
        throw new UserError('Your application is already being reviewed.');
    }
    $errors = [];
    if (mb_strlen(input('business_name')) < 3 || mb_strlen(input('business_name')) > 150) {
        $errors['business_name'] = 'Enter the business name (3 to 150 characters).';
    }
    if (!preg_match('/^\+?[0-9 ()-]{7,20}$/', input('phone'))) {
        $errors['phone'] = 'Enter a valid contact number.';
    }
    if (!password_verify((string)($_POST['password'] ?? ''), $user['password_hash'])) {
        $errors['password'] = 'The password is incorrect.';
    }
    foreach (DOCUMENT_LABELS as $i => $label) {
        if (($_FILES["doc_$i"]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $errors["doc_$i"] = "Attach your $label.";
        }
    }
    if ($errors) {
        back_with_errors($errors, 'customer/apply');
    }
    $stored = [];
    try {
        foreach (DOCUMENT_LABELS as $i => $label) {
            try {
                $stored[$i] = store_upload($_FILES["doc_$i"], DOCUMENT_DIR, DOCUMENT_TYPES, 8 * 1048576);
            } catch (UserError $ex) {
                $errors["doc_$i"] = $ex->getMessage();
                throw $ex;
            }
        }
        db_transaction(function () use ($user, $stored): void {
            // Serialises double submits from the same account.
            db_value('SELECT id FROM users WHERE id = ? FOR UPDATE', [$user['id']]);
            if (db_value("SELECT 1 FROM owner_applications WHERE user_id = ? AND status = 'Pending'", [$user['id']])) {
                throw new UserError('Your application is already being reviewed.');
            }
            db_run('INSERT INTO owner_applications (user_id, applicant_name, email, phone, business_name) VALUES (?, ?, ?, ?, ?)',
                [$user['id'], $user['full_name'], $user['email'], input('phone'), input('business_name')]);
            $appId = (int)db()->lastInsertId();
            foreach (DOCUMENT_LABELS as $i => $label) {
                $nameOnDoc = mb_substr(input("doc_name_$i"), 0, 120) ?: $user['full_name'];
                db_run('INSERT INTO application_documents (application_id, doc_type, name_on_doc, file_path, file_name, file_size) VALUES (?, ?, ?, ?, ?, ?)',
                    [$appId, $label, $nameOnDoc, $stored[$i]['path'], $stored[$i]['name'], $stored[$i]['size']]);
            }
            log_activity('approval', 'Owner application submitted', input('business_name'), '', ['user_id' => $user['id']]);
            notify_admins('New owner application', $user['full_name'] . ' applied as an owner.', url('admin/application', ['id' => $appId]));
        });
    } catch (Throwable $ex) {
        foreach ($stored as $s) {
            @unlink(DOCUMENT_DIR . '/' . $s['path']);
        }
        if ($ex instanceof UserError) {
            back_with_errors($errors ?: ['business_name' => $ex->getMessage()], 'customer/apply');
        }
        throw $ex;
    }
    flash('Application submitted. You will be notified after the documents are verified.');
    redirect('customer/apply');
}
