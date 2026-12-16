<?php
declare(strict_types=1);

/** Login, registration, profile, notifications, receipts. */

function page_login(): void {
    render('auth/login', ['title' => 'Sign In', 'asGuard' => query('as') === 'guard' || form_error('guard_name') !== null,
        // Businesses a guard can sign in at: approved, with an owner in good standing.
        'gateLots' => db_all('SELECT l.id, l.name, a.name AS area FROM parking_lots l JOIN users u ON u.id = l.owner_id JOIN areas a ON a.id = l.area_id
            WHERE ' . LOT_PUBLIC . ' ORDER BY l.name')], 'public');
}

/**
 * Guards sign in at the gate without an email or password: they choose the business and type their name, and
 * ParkWise checks that a guard with that name is assigned there by its owner. Failed tries are rate-limited.
 */
function do_guard_login(): void {
    $lotId = (int)input('lot_id');
    $name = input('guard_name');
    $fail = static fn(string $message) => back_with_errors(['guard_name' => $message], 'login', ['as' => 'guard']);
    if (attempts_exceeded('gate', GATE_LOGIN_MAX_FAILED)) {
        $fail('Too many attempts. Try again in 15 minutes.');
    }
    $lot = db_one('SELECT l.id, l.name FROM parking_lots l JOIN users u ON u.id = l.owner_id WHERE l.id = ? AND ' . LOT_PUBLIC, [$lotId]);
    if (!$lot) {
        $fail('Choose the parking business where you work.');
    }
    try {
        $guard = gate_sign_in($lotId, $name, (string)($_POST['gate_pin'] ?? ''));
    } catch (UserError $ex) {
        if ($ex->getCode() === GATE_WRONG) {
            record_attempt('gate');
        }
        $fail($ex->getMessage());
    }
    begin_gate_session($guard, $lotId);
    log_activity('guard', 'Guard signed in at the gate', "{$guard['full_name']} · {$lot['name']}", '', ['user_id' => $guard['id'], 'lot_id' => $lotId], $guard);
    flash("Welcome, {$guard['first_name']}. You are signed in at {$lot['name']}.");
    redirect('guard/dashboard');
}

function do_login(): void {
    $email = strtolower(input('email'));
    try {
        $user = attempt_login($email, (string)($_POST['password'] ?? ''), $_SERVER['REMOTE_ADDR'] ?? '');
    } catch (UserError $ex) {
        back_with_errors(['email' => $ex->getMessage()], 'login');
    }
    // A sign-up account confirms its email first: a code is sent and the account opens after it is typed.
    if ($user['email_verified_at'] === null) {
        start_email_verification($user);
    }
    $returnTo = $_SESSION['return_to'] ?? null;
    begin_session($user);
    flash('Welcome back, ' . $user['first_name'] . (empty($user['reactivated']) ? '. You are signed in.' : '. Your account is active again.'));
    log_activity('account', empty($user['reactivated']) ? 'Signed in' : 'Account reactivated by signing in', $user['full_name'], '', ['user_id' => $user['id']], $user);
    redirect_signed_in($user, $returnTo);
}

/** After sign-in or sign-up: the page that asked for it (e.g. Reserve), when the account may open it; else the role's home. */
function redirect_signed_in(array $user, mixed $returnTo): never {
    if (is_array($returnTo) && is_string($returnTo['r'] ?? null)) {
        $route = $returnTo['r'];
        unset($returnTo['r']);
        $routes = require ROOT_DIR . '/src/routes.php';
        $access = $routes[$route][1] ?? 'none';
        if ($access === 'auth' || in_array($access, user_roles((int)$user['id']), true)) {
            redirect($route, $returnTo);
        }
    }
    redirect(ROLE_HOME[$_SESSION['role']]);
}

/** Owners start as customers and choose Become an Owner, so the old Register Your Business link leads to sign-up. */
function page_register(): void {
    flash('Create your ParkWise account first. To list a parking business, choose Become an Owner after you sign up.', 'sticky');
    redirect('signup');
}

// ---- Email confirmation and forgotten passwords (codes by email, see src/domain/codes.php) ----

/** Sends a code to a sign-up account's email and opens the page where it is typed. */
function start_email_verification(array $user): never {
    $_SESSION['verify_user'] = (int)$user['id'];
    try {
        announce_code(issue_code((string)$user['email'], 'verify', (int)$user['id']), (string)$user['email']);
    } catch (UserError $ex) {
        flash($ex->getMessage(), 'warning');
    }
    redirect('verify');
}

/** The account waiting for its email to be confirmed in this browser. */
function pending_verification(): array {
    $user = db_one('SELECT * FROM users WHERE id = ? AND email_verified_at IS NULL', [(int)($_SESSION['verify_user'] ?? 0)]);
    if (!$user) {
        unset($_SESSION['verify_user']);
        flash('Sign in to continue.', 'info');
        redirect('login');
    }
    return $user;
}

function page_verify(): void {
    $user = pending_verification();
    render('auth/verify', ['title' => 'Confirm Your Email', 'email' => $user['email']], 'public');
}

function do_verify(): void {
    $user = pending_verification();
    if (attempts_exceeded('verify', 20)) {
        back_with_errors(['code' => 'Too many tries. Try again in 15 minutes.'], 'verify');
    }
    try {
        $ok = check_code((string)$user['email'], 'verify', input('code'));
    } catch (UserError $ex) {
        back_with_errors(['code' => $ex->getMessage()], 'verify');
    }
    if (!$ok) {
        record_attempt('verify');
        back_with_errors(['code' => 'That code is not right. Check the latest email from ParkWise and try again.'], 'verify');
    }
    db_run('UPDATE users SET email_verified_at = NOW() WHERE id = ?', [$user['id']]);
    unset($_SESSION['verify_user']);
    $returnTo = $_SESSION['return_to'] ?? null;
    $user = db_one('SELECT * FROM users WHERE id = ?', [$user['id']]);
    begin_session($user);
    log_activity('account', 'Email confirmed', $user['full_name'], '', ['user_id' => $user['id']], $user);
    notify((int)$user['id'], 'account', 'Welcome to ParkWise', 'Your driver\'s license is with the administrator for a quick check.', url('settings', ['tab' => 'identity']));
    flash('Email confirmed. Welcome to ParkWise, ' . $user['first_name'] . '.');
    redirect_signed_in($user, $returnTo);
}

function do_verify_resend(): void {
    $user = pending_verification();
    try {
        announce_code(issue_code((string)$user['email'], 'verify', (int)$user['id']), (string)$user['email']);
    } catch (UserError $ex) {
        flash($ex->getMessage(), 'warning');
    }
    redirect('verify');
}

function page_forgot(): void {
    render('auth/forgot', ['title' => 'Forgot Password'], 'public');
}

/** Sends a reset code. The answer is the same whether or not the email has an account, so emails cannot be probed. */
function do_forgot(): void {
    $email = strtolower(input('email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        back_with_errors(['email' => 'Enter the email address of your account.'], 'password/forgot');
    }
    // A deactivated account may reset its password too: signing in afterwards turns it back on.
    $user = db_one("SELECT * FROM users WHERE email = ? AND status IN ('Active','Warned','Deactivated')", [$email]);
    $_SESSION['reset_email'] = $email;
    $shown = null;
    if ($user) {
        try {
            $shown = issue_code($email, 'reset', (int)$user['id']);
        } catch (UserError $ex) {
            back_with_errors(['email' => $ex->getMessage()], 'password/forgot');
        }
    }
    $shown !== null ? announce_code($shown, $email) : flash("If an account uses $email, a 6-digit code is on its way. It expires in " . CODE_MINUTES . ' minutes.');
    redirect('password/reset');
}

function page_reset(): void {
    if (empty($_SESSION['reset_email'])) {
        redirect('password/forgot');
    }
    render('auth/reset', ['title' => 'Reset Password', 'email' => $_SESSION['reset_email']], 'public');
}

/** A correct code lets the person choose a new password. It also confirms the email and ends every other session. */
function do_reset(): void {
    $email = (string)($_SESSION['reset_email'] ?? '');
    if ($email === '') {
        redirect('password/forgot');
    }
    $new = (string)($_POST['new_password'] ?? '');
    $errors = [];
    if (attempts_exceeded('reset', 20)) {
        $errors['code'] = 'Too many tries. Try again in 15 minutes.';
    } elseif ($p = password_problem($new)) {
        $errors['new_password'] = $p;
    } elseif ($new !== ($_POST['confirm_password'] ?? '')) {
        $errors['confirm_password'] = 'The passwords do not match.';
    }
    if ($errors) {
        back_with_errors($errors, 'password/reset');
    }
    $user = db_one("SELECT * FROM users WHERE email = ? AND status IN ('Active','Warned','Deactivated')", [$email]);
    try {
        $ok = $user && check_code($email, 'reset', input('code'));
    } catch (UserError $ex) {
        back_with_errors(['code' => $ex->getMessage()], 'password/reset');
    }
    if (!$ok) {
        record_attempt('reset');
        back_with_errors(['code' => 'That code is not right. Check the latest email from ParkWise and try again.'], 'password/reset');
    }
    set_password((int)$user['id'], $new);
    db_run('UPDATE users SET email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?', [$user['id']]);
    unset($_SESSION['reset_email']);
    log_activity('account', 'Password reset with an email code', $user['full_name'], '', ['user_id' => $user['id']], $user);
    flash('Password changed. Sign in with your new password.');
    redirect('login');
}

/** Sends a name change to the Super Admin with a supporting document (an ID or a civil registry record). */
function do_name_request(): void {
    $user = current_user();
    if (!is_member_account($user)) {
        throw new HttpError(403, 'This account cannot request a name change here.');
    }
    $name = name_input();
    [$reason, $docType] = [input('name_reason'), input('name_doc_type')];
    $errors = name_request_errors($user, $name, $reason, $docType);
    if (empty($_FILES['name_doc_file']['name'])) {
        $errors['name_doc_file'] = 'Attach a clear photo or scan of the document.';
    }
    if ($errors) {
        back_with_errors($errors, 'settings', ['tab' => 'account']);
    }
    [$stored, $fileErrors] = store_documents(['doc' => 'name_doc_file']);
    if ($fileErrors) {
        back_with_errors($fileErrors, 'settings', ['tab' => 'account']);
    }
    create_name_request($user, $name, $reason, $docType, $stored['doc']['path']);
    flash('Name change sent. The administrator will check your document and let you know.');
    redirect('settings', ['tab' => 'account']);
}

function do_name_request_cancel(): void {
    try {
        cancel_name_request(uid(), (int)input('id'));
    } catch (UserError $ex) {
        flash($ex->getMessage(), 'warning');
        redirect('settings', ['tab' => 'account']);
    }
    flash('Name change request cancelled.');
    redirect('settings', ['tab' => 'account']);
}

/**
 * The person turns their own account off: it is signed out everywhere, its upcoming reservations (and those at its
 * parking businesses) are cancelled, and its businesses leave Find Parking. Signing in again turns it back on.
 * An owner cannot do this while vehicles are still parked at their businesses.
 */
function do_deactivate(): void {
    $user = current_user();
    $fail = static fn(string $m) => back_with_errors(['deactivate_password' => $m], 'settings', ['tab' => 'roles']);
    if (!is_member_account($user)) {
        throw new HttpError(403, 'This account cannot be deactivated here.');
    }
    if (!password_verify((string)($_POST['deactivate_password'] ?? ''), $user['password_hash'])) {
        $fail('The password is incorrect.');
    }
    $parked = (int)db_value("SELECT COUNT(*) FROM parking_sessions s JOIN parking_lots l ON l.id = s.lot_id WHERE l.owner_id = ? AND s.status = 'Active'", [uid()]);
    if ($parked) {
        $fail($parked . ' vehicle' . ($parked === 1 ? ' is' : 's are') . ' still parked at your parking businesses. Deactivate after ' . ($parked === 1 ? 'it leaves' : 'they leave') . '.');
    }
    db_transaction(function () use ($user): void {
        $n = deactivate_account(uid());
        log_activity('account', 'Account deactivated by its owner', $user['full_name'], $n ? "$n upcoming reservation" . ($n === 1 ? '' : 's') . ' cancelled' : '', ['user_id' => uid()]);
    });
    end_session();
    flash('Your account is deactivated. Sign in again any time to turn it back on.');
    redirect('login');
}

function do_logout(): void {
    if ($lotId = gate_lot()) {
        // Signed out of the gate: no longer counted as on duty
        db_run('UPDATE guard_assignments SET last_active_at = NULL WHERE guard_id = ? AND lot_id = ?', [uid(), $lotId]);
    }
    end_session();
    flash('Signed out.');
    redirect('login');
}

function do_switch_role(): void {
    $role = input('role');
    if (!in_array($role, current_user()['roles'], true)) {
        throw new HttpError(403, 'Your account does not have this role.');
    }
    $_SESSION['role'] = $role;
    flash('You are now in ' . ROLE_LABELS[$role] . ' mode.');
    redirect(ROLE_HOME[$role]);
}

/** My Businesses in the customer menu: switches an owner's account to owner mode and opens their businesses. */
function do_enter_owner(): void {
    if (!in_array('owner', current_user()['roles'], true)) {
        redirect('apply');
    }
    if (($_SESSION['role'] ?? '') !== 'owner') {
        $_SESSION['role'] = 'owner';
        flash('You are now in ' . ROLE_LABELS['owner'] . ' mode.');
    }
    redirect(ROLE_HOME['owner']);
}

/** Categories each role can receive and switch off. */
/** One line under each notification switch in Settings. */
const NOTIFICATION_HINTS = ['parking' => 'When a vehicle on your account enters or leaves a parking business.',
    'business' => 'When one of your parking businesses is nearly full or full.', 'review' => 'When a driver rates or reviews one of your parking businesses.'];

function notification_categories(array $roles): array {
    $c = [];
    if (in_array('customer', $roles, true)) {
        $c['parking'] = 'Vehicle entry and exit alerts';
    }
    if (in_array('owner', $roles, true)) {
        $c['business'] = 'Capacity alerts';
        $c['review'] = 'New reviews';
    }
    return $c;
}

/** View Profile, from the account menu: who the user is, read only. Changes are made in Settings. */
function page_profile(): void {
    $user = current_user();
    $isCustomer = in_array('customer', $user['roles'], true);
    $isOwner = in_array('owner', $user['roles'], true);
    render('account/profile', ['title' => 'My Profile', 'user' => $user,
        'figures' => array_filter([
            $isCustomer ? ['Vehicles', (int)db_value("SELECT COUNT(*) FROM vehicles WHERE user_id = ? AND status = 'verified'", [uid()]), 'car'] : null,
            $isCustomer ? ['Parking Visits', (int)db_value('SELECT COUNT(*) ' . customer_sessions_sql(), [uid()]), 'clock'] : null,
            $isCustomer ? ['Reviews', (int)db_value('SELECT COUNT(*) FROM reviews WHERE user_id = ?', [uid()]), 'star'] : null,
            $isOwner ? ['Parking Businesses', (int)db_value('SELECT COUNT(*) FROM parking_lots WHERE owner_id = ? AND removed_at IS NULL', [uid()]), 'building'] : null,
        ]),
    ]);
}

/** Settings sections, in the order of the tabs. Identity is for customers, who keep their ID and license here. */
function settings_tabs(array $user): array {
    return ['account' => 'Account', 'security' => 'Password']
        + (notification_categories($user['roles']) ? ['notifications' => 'Notifications'] : [])
        + (in_array('customer', $user['roles'], true) ? ['identity' => 'Identity'] : [])
        + ['roles' => 'Account & Role'];
}

/** Settings: email and contact number, password, notifications, (customers) the valid ID, and the account roles. ?tab= opens that section. The name cannot be changed. */
function page_settings(): void {
    $user = current_user();
    $tabs = settings_tabs($user);
    $tab = isset($tabs[query('tab')]) ? query('tab') : 'account';
    render('account/settings', ['title' => 'Settings', 'user' => $user, 'tabs' => $tabs, 'tab' => $tab,
        'categories' => notification_categories($user['roles']),
        // The latest name change request, shown while it waits or after it was turned down.
        'nameRequest' => db_one("SELECT * FROM name_change_requests WHERE user_id = ? AND status <> 'Cancelled' ORDER BY id DESC LIMIT 1", [uid()]),
        'optOuts' => array_column(db_all('SELECT category FROM notification_opt_outs WHERE user_id = ?', [uid()]), 'category'),
    ]);
}

/** A customer replaces their valid ID or driver's license (e.g. after a rejection); it waits for the Super Admin's check. */
function do_identity_save(): void {
    if (!in_array('customer', current_user()['roles'], true)) {
        throw new HttpError(403, 'Only customer accounts keep an ID here.');
    }
    $user = current_user();
    $uploads = identity_uploads();
    $errors = identity_errors(false);
    foreach (IDENTITY_FILES as $k => [$field, $label]) {
        if (!$user[$field] && !isset($uploads[$k])) {
            $errors[$field] = "Take or upload a photo of the $label.";
        }
    }
    if ($errors) {
        back_with_errors($errors, 'settings', ['tab' => 'identity']);
    }
    [$stored, $fileErrors] = store_documents($uploads, IDENTITY_TYPES);
    if ($fileErrors) {
        back_with_errors($fileErrors, 'settings', ['tab' => 'identity']);
    }
    save_identity(uid(), $stored);
    log_activity('account', 'Identity details updated', $user['full_name'], '', ['user_id' => uid()]);
    flash('Identity details saved. The administrator will check them.');
    redirect('settings', ['tab' => 'identity']);
}

/** Saves the email and contact number. The name is not taken from the form: it has to match the verified ID. */
function do_profile_save(): void {
    $user = current_user();
    [$email, $phone] = [strtolower(input('email')), input('phone')];
    $name = ['first' => $user['first_name'], 'middle' => (string)$user['middle_name'], 'last' => $user['last_name']];
    // Customers keep a contact number: it is required at sign-up.
    $errors = person_errors($name, $email, $phone, in_array('customer', $user['roles'], true), uid());
    if ($email !== $user['email'] && !password_verify((string)($_POST['email_password'] ?? ''), $user['password_hash'])) {
        $errors['email_password'] = 'Current password is required to change your email address.';
    }
    if ($errors) {
        back_with_errors($errors, 'settings');
    }
    db_run('UPDATE users SET email = ?, phone = ? WHERE id = ?', [$email, $phone ?: null, uid()]);
    log_activity('account', 'Contact details updated', $user['full_name'], '', ['user_id' => uid()]);
    flash('Contact details updated.');
    redirect('settings');
}

function page_password_change(): void {
    render('account/password', ['title' => 'Update Password'], 'public');
}

function do_password(): void {
    $user = current_user();
    $back = $user['must_change_password'] ? 'password/change' : 'settings';
    $new = (string)($_POST['new_password'] ?? '');
    $errors = [];
    if (!password_verify((string)($_POST['current_password'] ?? ''), $user['password_hash'])) {
        $errors['current_password'] = 'The current password is incorrect.';
    }
    if ($p = password_problem($new)) {
        $errors['new_password'] = $p;
    } elseif (password_verify($new, $user['password_hash'])) {
        $errors['new_password'] = 'Choose a password different from the current one.';
    } elseif ($new !== ($_POST['confirm_password'] ?? '')) {
        $errors['confirm_password'] = 'The passwords do not match.';
    }
    if ($errors) {
        back_with_errors($errors, $back, $user['must_change_password'] ? [] : ['tab' => 'security']);
    }
    set_password(uid(), $new);
    log_activity('account', 'Password changed', $user['full_name'], '', ['user_id' => uid()]);
    flash('Password updated. Other sessions were signed out.');
    $user['must_change_password'] ? redirect(ROLE_HOME[current_role()]) : redirect('settings', ['tab' => 'security']);
}

function do_notification_prefs(): void {
    $enabled = array_filter((array)($_POST['enabled'] ?? []), 'is_string');
    db_transaction(function () use ($enabled): void {
        db_run('DELETE FROM notification_opt_outs WHERE user_id = ?', [uid()]);
        foreach (array_keys(notification_categories(current_user()['roles'])) as $cat) {
            if (!in_array($cat, $enabled, true)) {
                db_run('INSERT INTO notification_opt_outs (user_id, category) VALUES (?, ?)', [uid(), $cat]);
            }
        }
    });
    flash('Notification preferences updated.');
    redirect('settings', ['tab' => 'notifications']);
}

// Notifications live in the bell menu of the top bar (views/partials/notification_menu.php); there is no separate page.

/** Opening a notification marks it read and follows its link, or returns to the page it was opened from. */
function do_notification_open(): void {
    $n = db_one('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [(int)input('id'), uid()]) ?? throw new HttpError(404, 'Notification not found.');
    db_run('UPDATE notifications SET is_read = 1 WHERE id = ?', [$n['id']]);
    // Links are written by the system and always relative to index.php.
    if ($n['link'] && str_starts_with($n['link'], 'index.php')) {
        header('Location: ' . $n['link'], true, 303);
        exit;
    }
    redirect_back(ROLE_HOME[current_role()]);
}

/** Marks one notification (id) or all of them read. The bell menu asks for JSON and updates itself in place. */
function do_notifications_read(): void {
    if ($id = (int)input('id')) {
        db_run('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [$id, uid()]);
    } else {
        db_run('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [uid()]);
    }
    if (wants_json()) {
        json_response(['unread' => unread_count(uid())]);
    }
    redirect_back(ROLE_HOME[current_role()]);
}

/**
 * The lot's owner, guards assigned to the lot, the Super Admin, and a customer whose parking history holds the visit.
 * Guests use Find My Receipt.
 */
function page_receipt(): void {
    $s = find_session(query_int('id'));
    $roles = current_user()['roles'];
    $allowed = $s && $s['is_paid'] && (
        db_value('SELECT 1 FROM parking_lots WHERE id = ? AND owner_id = ?', [$s['lot_id'], uid()])
        || db_value("SELECT 1 FROM guard_assignments WHERE lot_id = ? AND guard_id = ? AND status = 'Active'", [$s['lot_id'], uid()])
        || in_array('superadmin', $roles, true)
        || (in_array('customer', $roles, true) && customer_visit(uid(), (int)$s['id']))
    );
    if (!$allowed) {
        throw new HttpError(404, 'This receipt does not exist or is not available to your account.');
    }
    render('account/receipt', ['title' => 'Receipt ' . $s['receipt_no'], 's' => $s]);
}

/** Drivers find their receipt with the receipt number and plate number printed on it. Failed tries are rate-limited. */
function page_receipt_find(): void {
    [$receipt, $plate] = [query('receipt'), query('plate')];
    $visit = null;
    $error = null;
    if ($receipt !== '' || $plate !== '') {
        if (attempts_exceeded('receipt', REVIEW_MAX_FAILED)) {
            $error = 'Too many attempts. Try again in 15 minutes.';
        } elseif (!($visit = find_paid_visit($receipt, $plate))) {
            record_attempt('receipt');
            $error = 'No paid visit matches that receipt number and plate number.';
        }
    }
    render('public/receipt_find', ['title' => 'Find My Receipt', 's' => $visit, 'error' => $error], public_layout());
}

/**
 * Documents live outside the web root and are streamed only to their owner or a Super Admin:
 * an owner application's valid ID, or (kind=business) a parking business's documents.
 */
function download_document(): void {
    $d = match (query('kind')) {
        'business' => db_one('SELECT d.*, l.owner_id AS user_id FROM lot_documents d JOIN parking_lots l ON l.id = d.lot_id WHERE d.id = ?', [query_int('id')]),
        // A customer's valid ID or driver's license, front or back (which = a key of IDENTITY_FILES; id = the user)
        'identity' => (static function (): ?array {
            $col = (IDENTITY_FILES[query('which')] ?? ['id' => ['id_file'], 'id_back' => ['id_file_back']][query('which')] ?? IDENTITY_FILES['license'])[0];
            $u = db_one("SELECT id AS user_id, $col AS file_path FROM users WHERE id = ?", [query_int('id')]);
            return $u ? $u + ['file_name' => basename((string)$u['file_path'])] : null;
        })(),
        // The supporting document of a name change request (id = the request)
        'name' => db_one('SELECT user_id, document_file AS file_path, document_file AS file_name FROM name_change_requests WHERE id = ?', [query_int('id')]),
        // A vehicle's OR/CR or authorization letter (which=orcr|letter; id = the vehicle)
        'vehicle' => (static function (): ?array {
            $col = query('which') === 'letter' ? 'auth_letter_file' : 'orcr_file';
            $v = db_one("SELECT user_id, $col AS file_path FROM vehicles WHERE id = ?", [query_int('id')]);
            return $v ? $v + ['file_name' => basename((string)$v['file_path'])] : null;
        })(),
        default => null,
    };
    if (!$d || !$d['file_path'] || ((int)$d['user_id'] !== uid() && !in_array('superadmin', current_user()['roles'], true))) {
        throw new HttpError(404, 'Document not found.');
    }
    $path = DOCUMENT_DIR . '/' . basename($d['file_path']);
    if (!is_file($path)) {
        throw new HttpError(404, 'The document file is missing.');
    }
    $mime = array_search(strtolower(pathinfo($path, PATHINFO_EXTENSION)), DOCUMENT_TYPES, true) ?: 'application/octet-stream';
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; object-src 'self'; plugin-types application/pdf");
    header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', (string)$d['file_name']) . '"');
    readfile($path);
    exit;
}

/** A profile picture: shown to the person, the Super Admin, and owners of a business where the person is a guard. */
function person_photo(): void {
    $u = db_one('SELECT id, photo FROM users WHERE id = ?', [query_int('id')]);
    $me = current_user();
    $allowed = $u && $u['photo'] && ((int)$u['id'] === uid() || in_array('superadmin', $me['roles'], true)
        || db_value('SELECT 1 FROM guard_assignments a JOIN parking_lots l ON l.id = a.lot_id WHERE a.guard_id = ? AND l.owner_id = ? LIMIT 1', [$u['id'], uid()]));
    $path = $allowed ? DOCUMENT_DIR . '/' . basename($u['photo']) : '';
    if (!$allowed || !is_file($path)) {
        throw new HttpError(404, 'Photo not found.');
    }
    header('Content-Type: image/jpeg');
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=86400');
    readfile($path);
    exit;
}

/**
 * Background check of the bell (app.js, every 15 seconds on the guard terminal): the unread count, the unread
 * notifications of the last 10 minutes for the pop-up, and the refreshed bell menu. It does not keep the session alive.
 */
function notifications_poll(): void {
    $items = db_all("SELECT id, category, title, body, link, created_at FROM notifications
        WHERE user_id = ? AND is_read = 0 AND category = 'reservation' AND created_at >= NOW() - INTERVAL 10 MINUTE ORDER BY id DESC LIMIT 5", [uid()]);
    $unread = unread_count(uid());
    json_response(['unread' => $unread, 'items' => array_map(static fn($n) => ['id' => (int)$n['id'], 'title' => $n['title'], 'body' => (string)$n['body'],
        'link' => $n['link'] && str_starts_with($n['link'], 'index.php') ? $n['link'] : '', 'time' => when($n['created_at'], 'g:i A')], $items),
        'menu' => partial('notification_menu', ['items' => recent_notifications(uid(), 15), 'unread' => $unread])]);
}
