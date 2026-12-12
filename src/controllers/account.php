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
        $guard = find_gate_guard($lotId, $name);
    } catch (UserError $ex) {
        $fail($ex->getMessage());
    }
    if (!$guard) {
        record_attempt('gate');
        $fail("No guard named \"" . mb_substr(trim($name), 0, 60) . "\" works at {$lot['name']}. Type your name as the owner entered it, or ask the owner to add you.");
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
    $returnTo = $_SESSION['return_to'] ?? null;
    begin_session($user);
    flash('Welcome back, ' . $user['first_name'] . '. You are signed in.');
    log_activity('account', 'Signed in', $user['full_name'], '', ['user_id' => $user['id']], $user);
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
    flash('To list a parking business, create a driver account first, then choose Become an Owner.', 'sticky');
    redirect('signup');
}

function do_logout(): void {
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
    redirect(ROLE_HOME[$role]);
}

/** Categories each role can receive and switch off. */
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

function page_profile(): void {
    $user = current_user();
    render('account/profile', [
        'title' => 'My Profile', 'user' => $user,
        'categories' => notification_categories($user['roles']),
        'optOuts' => array_column(db_all('SELECT category FROM notification_opt_outs WHERE user_id = ?', [uid()]), 'category'),
    ]);
}

function do_profile_save(): void {
    $user = current_user();
    [$name, $email, $phone] = [name_input(), strtolower(input('email')), input('phone')];
    $errors = person_errors($name, $email, $phone, false, uid());
    if ($email !== $user['email'] && !password_verify((string)($_POST['email_password'] ?? ''), $user['password_hash'])) {
        $errors['email_password'] = 'Current password is required to change your email address.';
    }
    if ($errors) {
        back_with_errors($errors, 'profile');
    }
    db_run('UPDATE users SET first_name = ?, middle_name = ?, last_name = ?, email = ?, phone = ? WHERE id = ?',
        [$name['first'], $name['middle'] ?: null, $name['last'], $email, $phone ?: null, uid()]);
    log_activity('account', 'Profile updated', implode(' ', array_filter($name)), '', ['user_id' => uid()]);
    flash('Profile updated.');
    redirect('profile');
}

function page_password_change(): void {
    render('account/password', ['title' => 'Update Password'], 'public');
}

function do_password(): void {
    $user = current_user();
    $back = $user['must_change_password'] ? 'password/change' : 'profile';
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
        back_with_errors($errors, $back);
    }
    set_password(uid(), $new);
    log_activity('account', 'Password changed', $user['full_name'], '', ['user_id' => uid()]);
    flash('Password updated. Other sessions were signed out.');
    redirect($user['must_change_password'] ? ROLE_HOME[current_role()] : 'profile');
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
    redirect('profile');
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
    $d = query('kind') === 'business'
        ? db_one('SELECT d.*, l.owner_id AS user_id FROM lot_documents d JOIN parking_lots l ON l.id = d.lot_id WHERE d.id = ?', [query_int('id')])
        : db_one('SELECT d.*, a.user_id FROM application_documents d JOIN owner_applications a ON a.id = d.application_id WHERE d.id = ?', [query_int('id')]);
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
