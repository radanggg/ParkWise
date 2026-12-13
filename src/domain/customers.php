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

// ---- Identity: valid ID and driver's license, given at sign-up and checked by the Super Admin ----

const ID_TYPES = ['Passport', "Driver's License", 'UMID', 'PhilSys National ID', 'SSS ID', 'Postal ID', "Voter's ID", 'PRC ID'];
const IDENTITY_FILES = ['id' => ['id_file', 'valid ID'], 'license' => ['license_file', "driver's license"]];

/** Checks the identity fields of a form; $requireFiles false when only replacing some. @return array field => message */
function identity_errors(bool $requireFiles = true): array {
    $errors = [];
    if (!in_array(input('id_type'), ID_TYPES, true)) {
        $errors['id_type'] = 'Choose the type of your valid ID.';
    }
    if (!preg_match('/^[A-Z0-9-]{8,20}$/', license_input())) {
        $errors['license_no'] = "Enter your driver's license number, for example N01-23-456789.";
    }
    foreach (IDENTITY_FILES as [$field, $label]) {
        if ($requireFiles && ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $errors[$field] = "Attach a clear photo or scan of your $label.";
        }
    }
    return $errors;
}

function license_input(): string {
    return strtoupper((string)preg_replace('/\s+/', '', input('license_no')));
}

/** Saves the identity details and any uploaded files; they wait for the Super Admin's check again. Replaced files are deleted. */
function save_identity(int $userId, array $stored): void {
    $old = db_one('SELECT id_file, license_file FROM users WHERE id = ?', [$userId]);
    db_run('UPDATE users SET id_type = ?, license_no = ?, id_file = COALESCE(?, id_file), license_file = COALESCE(?, license_file), id_status = ?, id_note = NULL WHERE id = ?',
        [input('id_type'), license_input(), $stored['id']['path'] ?? null, $stored['license']['path'] ?? null, 'pending', $userId]);
    foreach (['id' => 'id_file', 'license' => 'license_file'] as $k => $col) {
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
