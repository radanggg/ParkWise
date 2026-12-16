<?php
declare(strict_types=1);

/**
 * Customer accounts: optional for drivers. Everything a guest can do still works without one.
 *
 * A plate joins an account only with the receipt number of a paid visit with that plate, and the account's
 * parking history starts at that visit (vehicles.verified_from). So nobody can follow someone else's car
 * by typing its plate number: they would need that car's receipt.
 */

const SIGNUPS_PER_HOUR = 5;
const MAX_FAVORITES = 100;

/** Whether the signed-in account holds the customer role, whatever role it is using now. */
function is_customer(): bool {
    return in_array('customer', current_user()['roles'] ?? [], true);
}

/** Visits of a customer's vehicles from each plate's proof visit on. Use as "SELECT ... " . customer_sessions_sql() with [$userId]. */
function customer_sessions_sql(): string {
    return "FROM parking_sessions s JOIN vehicles v ON v.plate_key = s.plate_key AND s.time_in >= v.verified_from
            JOIN parking_lots l ON l.id = s.lot_id WHERE v.user_id = ? AND v.status = 'verified' AND s.status <> 'Voided'";
}

/** One visit from the customer's history, or null when it is not theirs. */
function customer_visit(int $userId, int $sessionId): ?array {
    return db_one('SELECT s.*, l.name AS lot_name, l.address AS lot_address ' . customer_sessions_sql() . ' AND s.id = ?', [$userId, $sessionId]);
}

/** @param bool $verifiedOnly false to include vehicles waiting for or failing the OR/CR check */
function customer_vehicles(int $userId, bool $verifiedOnly = true): array {
    return db_all('SELECT * FROM vehicles WHERE user_id = ?' . ($verifiedOnly ? " AND status = 'verified'" : '') . " ORDER BY status = 'verified' DESC, is_default DESC, id", [$userId]);
}

/** Paid visits at one business, newest first, with the id of their review when there is one. */
function customer_paid_visits(int $userId, int $lotId): array {
    return db_all('SELECT s.*, l.name AS lot_name, (SELECT r.id FROM reviews r WHERE r.session_id = s.id) AS review_id ' . customer_sessions_sql()
        . " AND s.lot_id = ? AND s.status = 'Completed' AND s.is_paid = 1 ORDER BY s.time_out DESC LIMIT 50", [$userId, $lotId]);
}

/** Paid visits at public businesses (not the customer's own) that have no review yet. */
function customer_unreviewed_visits(int $userId, int $limit = 20): array {
    return db_all('SELECT s.*, l.name AS lot_name, (SELECT a.name FROM areas a WHERE a.id = l.area_id) AS area ' . customer_sessions_sql() . " AND s.status = 'Completed' AND s.is_paid = 1
            AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.session_id = s.id) AND l.owner_id <> ?
            AND l.approval_status = 'Approved' AND l.owner_id IN (SELECT id FROM users WHERE status IN ('Active','Warned'))
        ORDER BY s.time_out DESC LIMIT $limit", [$userId, $userId]);
}

/** The name shown with a customer's reviews: first name and last initial, e.g. "Maria S." */
function customer_display_name(array $user): string {
    return trim($user['first_name'] . ' ' . mb_strtoupper(mb_substr((string)$user['last_name'], 0, 1)) . '.');
}

/**
 * Adds a vehicle with the receipt number of a paid visit with that plate. The visit sets the vehicle type
 * and where the history starts. A plate already on another account moves only with a newer receipt; that account is told.
 * @return array the new vehicle
 */
function add_customer_vehicle(array $user, string $plateInput, string $receiptNo, string $makeModel = '', string $color = ''): array {
    $plate = clean_plate($plateInput);
    vehicle_detail_check($makeModel, $color);
    if (attempts_exceeded('vehicle', REVIEW_MAX_FAILED)) {
        throw new UserError('Too many attempts. Try again in 15 minutes.');
    }
    $visit = find_paid_visit($receiptNo, $plate);
    if (!$visit) {
        record_attempt('vehicle');
        throw new UserError('No paid visit matches that receipt number and plate number.');
    }
    // Spelled as the guard recorded it, so the vehicle matches its receipts.
    $plate = $visit['plate_number'];
    $userId = (int)$user['id'];
    try {
        $id = db_transaction(function () use ($userId, $plate, $visit, $makeModel, $color): int {
            $current = db_one('SELECT * FROM vehicles WHERE plate_key = ? FOR UPDATE', [$visit['plate_key']]);
            if ($current && (int)$current['user_id'] === $userId) {
                throw new UserError("$plate is already in your vehicles.");
            }
            // A receipt beats an OR/CR registration that is still waiting or was rejected.
            if ($current && $current['status'] === 'verified' && $visit['time_in'] <= $current['verified_from']) {
                throw new UserError("$plate is on another account. If the vehicle is now yours, use the receipt of your latest paid visit.");
            }
            if ($current) {
                remove_vehicle_row($current);
                notify((int)$current['user_id'], 'account', "$plate was moved to another account",
                    "A newer parking receipt for $plate was used on another account, so its visits no longer appear in your history.", url('customer/vehicles'));
            }
            $first = !db_value("SELECT 1 FROM vehicles WHERE user_id = ? AND status = 'verified'", [$userId]);
            db_run('INSERT INTO vehicles (user_id, plate_number, plate_key, vehicle_type, make_model, color, is_default, verified_from) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$userId, $plate, $visit['plate_key'], $visit['vehicle_type'], $makeModel ?: null, $color ?: null, (int)$first, $visit['time_in']]);
            return (int)db()->lastInsertId();
        });
    } catch (PDOException $ex) {
        // Two accounts adding the same plate at the same moment: the unique key lets one through.
        if (($ex->errorInfo[1] ?? 0) === 1062) {
            throw new UserError("$plate was just added to another account. Try again.");
        }
        throw $ex;
    }
    return db_one('SELECT * FROM vehicles WHERE id = ?', [$id]);
}

/** Deletes a vehicle row; when it was the default, the owner's oldest other vehicle becomes the default. */
function remove_vehicle_row(array $v): void {
    db_run('DELETE FROM vehicles WHERE id = ?', [$v['id']]);
    discard_documents(array_map(static fn(string $f) => ['path' => $f], array_filter([$v['orcr_file'] ?? null, $v['auth_letter_file'] ?? null])));
    if ($v['is_default']) {
        db_run("UPDATE vehicles SET is_default = 1 WHERE user_id = ? AND status = 'verified' ORDER BY id LIMIT 1", [$v['user_id']]);
    }
}

function own_vehicle(int $userId, int $vehicleId): array {
    return db_one('SELECT * FROM vehicles WHERE id = ? AND user_id = ?', [$vehicleId, $userId]) ?? throw new HttpError(404, 'Vehicle not found.');
}

/** Entry and exit alerts for the customer whose account holds this plate, for visits inside their history. */
function notify_vehicle_owner(string $plateKey, string $timeIn, string $title, string $body): void {
    $userId = db_value("SELECT user_id FROM vehicles WHERE plate_key = ? AND verified_from <= ? AND status = 'verified'", [$plateKey, $timeIn]);
    if ($userId) {
        notify((int)$userId, 'parking', $title, $body, url('customer/vehicles'));
    }
}

// ---- Saved parking ----

/** @return int[] saved business ids, oldest first */
function favorite_ids(int $userId): array {
    return array_map('intval', array_column(db_all('SELECT lot_id FROM favorites WHERE user_id = ? ORDER BY created_at, lot_id', [$userId]), 'lot_id'));
}

/** Saves or removes one public business. @return bool whether it is saved now */
function set_favorite(int $userId, int $lotId, bool $save): bool {
    if (!$save) {
        db_run('DELETE FROM favorites WHERE user_id = ? AND lot_id = ?', [$userId, $lotId]);
        return false;
    }
    if (!find_public_lot($lotId)) {
        throw new HttpError(404, 'This parking business is not available.');
    }
    if (count(favorite_ids($userId)) >= MAX_FAVORITES) {
        throw new UserError('You can save up to ' . MAX_FAVORITES . ' parking businesses.');
    }
    db_run('INSERT IGNORE INTO favorites (user_id, lot_id) VALUES (?, ?)', [$userId, $lotId]);
    return true;
}

/** Parking saved in the browser before signing in moves into the account. Unknown or hidden businesses are skipped. @return int[] all saved ids */
function import_favorites(int $userId, array $lotIds): array {
    $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', $lotIds)))), 0, MAX_FAVORITES);
    $room = MAX_FAVORITES - count(favorite_ids($userId));
    if ($ids && $room > 0) {
        foreach (array_slice(array_column(find_lots('l.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') AND ' . LOT_PUBLIC, $ids), 'id'), 0, $room) as $id) {
            db_run('INSERT IGNORE INTO favorites (user_id, lot_id) VALUES (?, ?)', [$userId, $id]);
        }
    }
    return favorite_ids($userId);
}

// ---- Identity: the driver's license, given at sign-up and checked by the Super Admin. It is the customer's valid ID. ----

const ID_TYPES = ['Passport', "Driver's License", 'UMID', 'PhilSys National ID', 'SSS ID', 'Postal ID', "Voter's ID", 'PRC ID'];
/** The ID every customer gives. Drivers need a license anyway, so no second ID is asked for. */
const IDENTITY_ID_TYPE = "Driver's License";
/** The two camera photos: key => [column and form field, label]. Keys are also the `which` of the document link.
 *  Older accounts may still hold a separate valid ID in id_file / id_file_back; it is kept but no longer asked for. */
const IDENTITY_FILES = ['license' => ['license_file', "front of your driver's license"], 'license_back' => ['license_file_back', "back of your driver's license"]];

/** The camera saves JPEG photos; identity photos are taken live, so a PDF or a saved PNG is not accepted. */
const IDENTITY_TYPES = ['image/jpeg' => 'jpg'];

/** Checks the identity fields of a form; $requireFiles false when only replacing some. @return array field => message */
function identity_errors(bool $requireFiles = true): array {
    $errors = [];
    if (!preg_match('/^[A-Z0-9-]{8,20}$/', license_input())) {
        $errors['license_no'] = "Enter your driver's license number, for example N01-23-456789.";
    }
    foreach (IDENTITY_FILES as [$field, $label]) {
        if ($requireFiles && ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $errors[$field] = "Take a photo of the $label with the camera.";
        }
    }
    return $errors;
}

function license_input(): string {
    return strtoupper((string)preg_replace('/\s+/', '', input('license_no')));
}

/** Saves the identity details and any uploaded files; they wait for the Super Admin's check again. Replaced files are deleted. */
function save_identity(int $userId, array $stored): void {
    $cols = array_column(IDENTITY_FILES, 0);
    $old = db_one('SELECT ' . implode(', ', $cols) . ' FROM users WHERE id = ?', [$userId]);
    db_run('UPDATE users SET id_type = ?, license_no = ?, ' . implode(', ', array_map(static fn($c) => "$c = COALESCE(?, $c)", $cols)) . ', id_status = ?, id_note = NULL WHERE id = ?',
        [IDENTITY_ID_TYPE, license_input(), ...array_map(static fn($k) => $stored[$k]['path'] ?? null, array_keys(IDENTITY_FILES)), 'pending', $userId]);
    foreach (IDENTITY_FILES as $k => [$col]) {
        if (isset($stored[$k]) && $old[$col]) {
            @unlink(DOCUMENT_DIR . '/' . basename($old[$col]));
        }
    }
}

/** Fields of IDENTITY_FILES that have a file in this request. */
function identity_uploads(): array {
    $fields = [];
    foreach (IDENTITY_FILES as $k => [$field]) {
        if (($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $fields[$k] = $field;
        }
    }
    return $fields;
}

// ---- Vehicles registered with their OR/CR ----

/** Upload fields of a vehicle registration: key => [field, label, required]. */
const VEHICLE_FILES = ['orcr' => ['orcr_file', 'OR/CR', true], 'letter' => ['auth_letter_file', 'authorization letter', false]];

/** Make and model are optional; color is required so the guard can match the car. */
function vehicle_detail_check(string $makeModel, string $color): void {
    if (trim($color) === '') {
        throw new UserError('Enter the color of the vehicle.');
    }
    if (mb_strlen($makeModel) > 100 || mb_strlen($color) > 40) {
        throw new UserError('Make and model can be at most 100 characters, and color at most 40.');
    }
}

/**
 * Registers a vehicle with its OR/CR (and an optional authorization letter when the customer is not the registered owner).
 * It waits for the Super Admin's check; its visits show in the history once verified, from the day it was submitted.
 * A plate verified on another account cannot be registered here: the receipt of a newer paid visit moves it.
 * @param array $stored from store_documents(), keyed orcr / letter
 * @return array the vehicle
 */
function register_customer_vehicle(array $user, string $plateInput, string $type, string $makeModel, string $color, array $stored): array {
    $plate = clean_plate($plateInput);
    vehicle_detail_check($makeModel, $color);
    if (!isset(VEHICLE_ICONS[$type])) {
        throw new UserError('Choose the vehicle type.');
    }
    $userId = (int)$user['id'];
    $key = plate_key($plate);
    try {
        $id = db_transaction(function () use ($userId, $plate, $key, $type, $makeModel, $color, $stored): int {
            $current = db_one('SELECT * FROM vehicles WHERE plate_key = ? FOR UPDATE', [$key]);
            if ($current && (int)$current['user_id'] !== $userId) {
                throw new UserError($current['status'] === 'verified'
                    ? "$plate is on another account. If the vehicle is now yours, add it with the receipt of your latest paid visit."
                    : "$plate is waiting for a check on another account. Add it with the receipt of a paid visit instead.");
            }
            if ($current && $current['status'] !== 'rejected') {
                throw new UserError($current['status'] === 'pending' ? "$plate is already waiting for the administrator's check." : "$plate is already in your vehicles.");
            }
            $values = [$plate, $type, $makeModel ?: null, $color, $stored['orcr']['path'], $stored['letter']['path'] ?? null];
            if ($current) {
                // Sent again after a rejection: the old files go.
                db_run("UPDATE vehicles SET plate_number = ?, vehicle_type = ?, make_model = ?, color = ?, orcr_file = ?, auth_letter_file = ?,
                        status = 'pending', review_note = NULL, reviewed_at = NULL, verified_from = NOW() WHERE id = ?", [...$values, $current['id']]);
                discard_documents(array_map(static fn(string $f) => ['path' => $f], array_filter([$current['orcr_file'], $current['auth_letter_file']])));
                return (int)$current['id'];
            }
            db_run("INSERT INTO vehicles (user_id, plate_number, plate_key, vehicle_type, make_model, color, orcr_file, auth_letter_file, proof, status, verified_from)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'orcr', 'pending', NOW())", [$userId, $plate, $key, $type, $makeModel ?: null, $color, $stored['orcr']['path'], $stored['letter']['path'] ?? null]);
            return (int)db()->lastInsertId();
        });
    } catch (PDOException $ex) {
        if (($ex->errorInfo[1] ?? 0) === 1062) {
            throw new UserError("$plate was just added to another account. Try again.");
        }
        throw $ex;
    }
    notify_admins('Vehicle to check', $user['full_name'] . " registered $plate with its OR/CR.", url('admin/vehicles'));
    return db_one('SELECT * FROM vehicles WHERE id = ?', [$id]);
}

/** The Super Admin verifies or rejects a vehicle's OR/CR. The first verified vehicle becomes the default. */
function decide_vehicle(array $admin, int $vehicleId, bool $verify, string $reason): array {
    return db_transaction(function () use ($admin, $vehicleId, $verify, $reason): array {
        $v = db_one("SELECT * FROM vehicles WHERE id = ? AND status = 'pending' FOR UPDATE", [$vehicleId]) ?? throw new UserError('This vehicle is not waiting for a check.');
        if (!$verify && mb_strlen($reason) < 5) {
            throw new UserError('Give a reason of at least 5 characters, so the customer knows what to fix.');
        }
        $first = $verify && !db_value("SELECT 1 FROM vehicles WHERE user_id = ? AND status = 'verified'", [$v['user_id']]);
        db_run('UPDATE vehicles SET status = ?, review_note = ?, reviewed_at = NOW(), is_default = ? WHERE id = ?',
            [$verify ? 'verified' : 'rejected', $verify ? null : mb_substr($reason, 0, 255), (int)$first, $v['id']]);
        log_activity('account', $verify ? 'Vehicle verified' : 'Vehicle rejected', $v['plate_number'], $verify ? '' : $reason, ['user_id' => $v['user_id']], $admin);
        notify((int)$v['user_id'], 'account', $verify ? "{$v['plate_number']} is verified" : "Please check {$v['plate_number']} again",
            $verify ? 'Its visits now appear in your parking history.' : "$reason Register it again with a clearer OR/CR, or add it with a receipt.", url('customer/vehicles'));
        return $v;
    });
}

// ---- Name change requests ----

/** Documents that can prove a name: any valid ID, or a civil registry record for a changed or corrected name. */
const NAME_PROOF_TYPES = [...ID_TYPES, 'PSA Birth Certificate', 'PSA Marriage Certificate', 'Court Order or Annotated PSA Record'];

/** The person's request still waiting for the Super Admin, if any. */
function pending_name_request(int $userId): ?array {
    return db_one("SELECT * FROM name_change_requests WHERE user_id = ? AND status = 'Pending' ORDER BY id DESC LIMIT 1", [$userId]);
}

/**
 * A member's own account (customer, owner or applicant), never the Super Admin and never a guard. Only these can ask for
 * a name change (the Super Admin approves it) and deactivate their account in Settings.
 */
function is_member_account(array $user): bool {
    return !in_array('superadmin', $user['roles'], true) && (bool)array_intersect(['customer', 'owner', 'applicant'], $user['roles']);
}

/**
 * Checks a request before its file is stored. @param array{first:string,middle:string,last:string} $name
 * @return array field => message
 */
function name_request_errors(array $user, array $name, string $reason, string $docType): array {
    $errors = name_errors($name);
    $same = static fn(string $a, string $b) => mb_strtolower(trim($a)) === mb_strtolower(trim($b));
    if (!$errors && $same($name['first'], $user['first_name']) && $same($name['middle'], (string)$user['middle_name']) && $same($name['last'], $user['last_name'])) {
        $errors['first_name'] = 'This is already the name on your account. Type the name as it appears on your document.';
    }
    if (mb_strlen($reason) < 5 || mb_strlen($reason) > 500) {
        $errors['name_reason'] = 'Explain the change in 5 to 500 characters.';
    }
    if (!in_array($docType, NAME_PROOF_TYPES, true)) {
        $errors['name_doc_type'] = 'Choose the document you are attaching.';
    }
    if (pending_name_request((int)$user['id'])) {
        $errors['first_name'] = 'You already have a name change waiting for the administrator.';
    }
    return $errors;
}

/** Saves a checked request with its stored document. @return int the request id */
function create_name_request(array $user, array $name, string $reason, string $docType, string $file): int {
    db_run('INSERT INTO name_change_requests (user_id, first_name, middle_name, last_name, old_name, reason, document_type, document_file) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$user['id'], $name['first'], $name['middle'] ?: null, $name['last'], $user['full_name'], $reason, $docType, $file]);
    $id = (int)db()->lastInsertId();
    log_activity('account', 'Name change requested', $user['full_name'], 'To ' . trim("{$name['first']} {$name['middle']} {$name['last']}"), ['user_id' => $user['id']]);
    return $id;
}

/** The person withdraws their pending request; its document is deleted. */
function cancel_name_request(int $userId, int $requestId): void {
    $r = db_one("SELECT * FROM name_change_requests WHERE id = ? AND user_id = ? AND status = 'Pending'", [$requestId, $userId])
        ?? throw new UserError('This request is no longer waiting.');
    db_run("UPDATE name_change_requests SET status = 'Cancelled' WHERE id = ?", [$r['id']]);
    @unlink(DOCUMENT_DIR . '/' . basename($r['document_file']));
    log_activity('account', 'Name change request cancelled', $r['old_name'], '', ['user_id' => $userId]);
}

/**
 * The Super Admin approves (the account takes the new name, and a valid ID sent as proof becomes the ID on file) or
 * rejects (with a reason) a pending request.
 * @return array the request
 */
function decide_name_request(array $admin, int $requestId, bool $approve, string $note): array {
    return db_transaction(function () use ($admin, $requestId, $approve, $note): array {
        $r = db_one("SELECT * FROM name_change_requests WHERE id = ? AND status = 'Pending' FOR UPDATE", [$requestId])
            ?? throw new UserError('This request is not waiting for a decision.');
        if (!$approve && mb_strlen($note) < 5) {
            throw new UserError('Give a reason of at least 5 characters, so the person knows what to fix.');
        }
        $new = trim(implode(' ', array_filter([$r['first_name'], $r['middle_name'], $r['last_name']])));
        $idReplaced = false;
        if ($approve) {
            db_run('UPDATE users SET first_name = ?, middle_name = ?, last_name = ? WHERE id = ?', [$r['first_name'], $r['middle_name'], $r['last_name'], $r['user_id']]);
            // A valid ID sent as proof becomes the ID on file, so the name and the ID agree again. The license and the
            // identity status stay as they were. The old file is deleted unless an earlier request still shows it.
            if (in_array($r['document_type'], ID_TYPES, true)) {
                // The proof is a single file, so the back photo of the old ID no longer matches and is cleared.
                $prev = db_one('SELECT id_file, id_file_back FROM users WHERE id = ?', [$r['user_id']]);
                db_run('UPDATE users SET id_type = ?, id_file = ?, id_file_back = NULL WHERE id = ?', [$r['document_type'], $r['document_file'], $r['user_id']]);
                foreach ([(string)$prev['id_file'], (string)$prev['id_file_back']] as $old) {
                    if ($old !== '' && $old !== $r['document_file'] && !db_value('SELECT 1 FROM name_change_requests WHERE document_file = ?', [$old])) {
                        @unlink(DOCUMENT_DIR . '/' . basename($old));
                    }
                }
                $idReplaced = true;
            }
        }
        db_run('UPDATE name_change_requests SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?',
            [$approve ? 'Approved' : 'Rejected', $note !== '' ? mb_substr($note, 0, 255) : null, $admin['id'], $r['id']]);
        log_activity('account', $approve ? 'Name change approved' : 'Name change rejected', $r['old_name'], $approve ? "Now $new" : $note, ['user_id' => $r['user_id']], $admin);
        notify((int)$r['user_id'], 'account', $approve ? 'Your name was changed' : 'Your name change was not approved',
            $approve ? "Your account now shows $new." . ($idReplaced ? " Your {$r['document_type']} is now the ID on file." : '') : "$note You can send a new request with a clearer document.", url('settings'));
        return $r + ['new_name' => $new, 'id_replaced' => $idReplaced];
    });
}
