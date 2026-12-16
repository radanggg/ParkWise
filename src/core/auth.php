<?php
declare(strict_types=1);

/**
 * Drivers never need an account: browsing, saving parking, receipts and reviews all work as a guest.
 * A customer account is optional and keeps saved parking, vehicles and parking history across devices.
 * An applicant registered a business and waits for Super Admin approval; approval turns the account into an owner.
 * A customer can also apply from their account and keeps customer access after approval.
 */
const ROLE_LABELS = ['customer' => 'Customer', 'applicant' => 'Owner Applicant', 'owner' => 'Parking Business Owner', 'guard' => 'Parking Guard', 'superadmin' => 'Super Admin'];
/** Date of the current Terms and Conditions (views/partials/terms_content.php). Sign-up records when they were accepted. */
const TERMS_EFFECTIVE = '2026-12-07';
const TERMS_REQUIRED = 'Agree to the Terms and Conditions and the Data Privacy Notice to create an account.';
const ROLE_HOME = ['customer' => 'customer/dashboard', 'applicant' => 'apply', 'owner' => 'owner/businesses', 'guard' => 'guard/dashboard', 'superadmin' => 'admin/dashboard'];
/**
 * When an account has several roles, the first match opens after login. A customer who was promoted to owner still
 * starts in the customer view; the account menu switches to the owner view.
 */
const ROLE_PRIORITY = ['superadmin', 'customer', 'owner', 'guard', 'applicant'];
const LOGIN_ALLOWED = ['Active', 'Warned'];

/** The signed-in user, re-read from the database on every request so suspensions and role changes apply at once. */
function current_user(): ?array {
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return null;
    }
    $row = db_one('SELECT * FROM users WHERE id = ?', [$id]);
    $now = time();
    $idle = ($_SESSION['role'] ?? '') === 'guard' ? config('guard_idle_timeout') : config('idle_timeout');
    $reason = null;
    if (!$row || (int)$row['session_version'] !== (int)($_SESSION['session_version'] ?? 0)) {
        $reason = 'Your session has ended. Please sign in again.';
    } elseif (!in_array($row['status'], LOGIN_ALLOWED, true)) {
        $reason = 'Your account is ' . strtolower($row['status']) . '. Contact the ParkWise administrator.';
    } elseif ($now - ($_SESSION['last_seen'] ?? 0) > $idle || $now - ($_SESSION['login_at'] ?? 0) > config('absolute_timeout')) {
        $reason = 'Your session has expired. Please sign in again.';
    }
    $roles = $row ? user_roles((int)$row['id']) : [];
    // A guard who signed in at the gate by name holds only the guard terminal, never the person's other accounts.
    if (!empty($_SESSION['gate_lot'])) {
        $roles = array_values(array_intersect($roles, ['guard']));
    }
    if (!$reason && !$roles) {
        $reason = 'This account has no active role.';
    }
    // A gate session lasts while the assignment is active and the shift is on (with a few minutes to finish up).
    // Each page the guard opens marks them as present at the gate, which is what "on duty" counts.
    if (!$reason && !empty($_SESSION['gate_lot'])) {
        $a = db_one("SELECT * FROM guard_assignments WHERE guard_id = ? AND lot_id = ? AND status = 'Active'", [$id, $_SESSION['gate_lot']]);
        if (!$a) {
            $reason = 'Your assignment at this business is not active. Contact the business owner.';
        } elseif (!on_shift(assignment_shift($a), GATE_EARLY_MINUTES, GATE_LATE_MINUTES, $now)) {
            $reason = 'Your shift has ended, so you were signed out of the guard terminal.';
            db_run('UPDATE guard_assignments SET last_active_at = NULL WHERE id = ?', [$a['id']]);
        } elseif (!defined('IS_BACKGROUND_REQUEST') && (!$a['last_active_at'] || strtotime($a['last_active_at']) < $now - 60)) {
            db_run('UPDATE guard_assignments SET last_active_at = NOW() WHERE id = ?', [$a['id']]);
        }
    }
    if ($reason) {
        end_session();
        flash($reason, 'warning');
        return null;
    }
    // Background polling must not keep an unattended session alive.
    if (!defined('IS_BACKGROUND_REQUEST')) {
        $_SESSION['last_seen'] = $now;
    }
    $row['roles'] = $roles;
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        $_SESSION['role'] = default_role($roles);
    }
    return $user = $row;
}

function user_roles(int $userId): array {
    return array_column(db_all('SELECT role FROM user_roles WHERE user_id = ?', [$userId]), 'role');
}

function default_role(array $roles): string {
    foreach (ROLE_PRIORITY as $r) {
        if (in_array($r, $roles, true)) {
            return $r;
        }
    }
    return $roles[0] ?? 'applicant';
}

function current_role(): ?string {
    return current_user() ? $_SESSION['role'] : null;
}

function uid(): int {
    return (int)(current_user()['id'] ?? 0);
}

function end_session(): void {
    $_SESSION = [];
    session_regenerate_id(true);
}

function begin_session(array $user): void {
    session_regenerate_id(true);
    $_SESSION = [
        'user_id' => (int)$user['id'],
        'session_version' => (int)$user['session_version'],
        'login_at' => time(),
        'last_seen' => time(),
        'role' => default_role(user_roles((int)$user['id'])),
    ];
}

/**
 * Gate sign-in of a guard (the business and the guard's name, see find_gate_guard()). The session opens only the
 * guard terminal of that one business.
 */
function begin_gate_session(array $guard, int $lotId): void {
    begin_session($guard);
    $_SESSION['role'] = 'guard';
    $_SESSION['gate_lot'] = $lotId;
    $_SESSION['guard_lot'] = $lotId;
}

/** The business a gate session is locked to, or 0 for a normal sign-in. */
function gate_lot(): int {
    return (int)($_SESSION['gate_lot'] ?? 0);
}

const GATE_LOGIN_MAX_FAILED = 10;
const LOGIN_MAX_PER_EMAIL = 5;
const LOGIN_MAX_PER_IP = 30;

/** @throws UserError with a message that does not reveal whether the email exists */
function attempt_login(string $email, string $password, string $ip): array {
    db_run('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
    $recent = 'attempted_at > NOW() - INTERVAL 15 MINUTE';
    $byEmail = (int)db_value("SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip_address = ? AND $recent", [$email, $ip]);
    $byIp = (int)db_value("SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND email NOT LIKE '#%' AND $recent", [$ip]);
    if ($byEmail >= LOGIN_MAX_PER_EMAIL || $byIp >= LOGIN_MAX_PER_IP) {
        throw new UserError('Too many failed attempts. Try again in 15 minutes.');
    }
    $user = db_one('SELECT * FROM users WHERE email = ?', [$email]);
    // Always verify against some hash so response time does not reveal unknown emails.
    $hash = $user['password_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuJ6ZbqEbkk0vVeYDFpZ6jX6Z1xVw8Yd2';
    if (!password_verify($password, $hash) || !$user) {
        db_run('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)', [mb_substr($email, 0, 160), $ip]);
        throw new UserError('The email or password is incorrect.');
    }
    if ($user['status'] === 'Deactivated') {
        // The person deactivated the account themselves (Settings); signing in again turns it back on.
        $user['status'] = $user['reactivate_as'] ?? 'Active';
        db_run('UPDATE users SET status = ?, reactivate_as = NULL WHERE id = ?', [$user['status'], $user['id']]);
        $user['reactivated'] = true;
    }
    if (!in_array($user['status'], LOGIN_ALLOWED, true)) {
        throw new UserError('Your account is ' . strtolower($user['status']) . '. Contact the ParkWise administrator.');
    }
    db_run('DELETE FROM login_attempts WHERE email = ? AND ip_address = ?', [$email, $ip]);
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        db_run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    db_run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
    return $user;
}

/**
 * The person's own deactivation (Settings): signed out everywhere, upcoming reservations cancelled (also those at their
 * businesses), and the account hidden like a suspended one until attempt_login() turns it back on.
 * @return int reservations cancelled
 */
function deactivate_account(int $userId): int {
    // reactivate_as takes the old status first (MySQL assigns left to right), so a warning comes back with the account.
    if (!db_run("UPDATE users SET reactivate_as = status, status = 'Deactivated', session_version = session_version + 1 WHERE id = ? AND status IN ('Active','Warned')", [$userId])->rowCount()) {
        throw new UserError('This account cannot be deactivated.');
    }
    return cancel_account_reservations($userId);
}

/** Sets a new password and ends every other session of that user. */
function set_password(int $userId, string $password, bool $mustChange = false): void {
    db_run('UPDATE users SET password_hash = ?, must_change_password = ?, session_version = session_version + 1 WHERE id = ?',
        [password_hash($password, PASSWORD_DEFAULT), (int)$mustChange, $userId]);
    if ($userId === (int)($_SESSION['user_id'] ?? 0)) {
        $_SESSION['session_version'] = (int)db_value('SELECT session_version FROM users WHERE id = ?', [$userId]);
        session_regenerate_id(true);
    }
}

/** @param array{first:string,middle:string,last:string} $name */
/** $acceptedTerms: the person agreed to the Terms and Conditions when signing up (accounts made by others have not). */
/** $emailVerified false: a sign-up account, which must confirm its email with a code before signing in. */
function create_user(array $name, ?string $email, string $phone, string $password, array $roles, bool $mustChange = false, bool $acceptedTerms = false, bool $emailVerified = true): int {
    return db_transaction(function () use ($name, $email, $phone, $password, $roles, $mustChange, $acceptedTerms, $emailVerified): int {
        db_run('INSERT INTO users (first_name, middle_name, last_name, email, phone, password_hash, must_change_password, terms_accepted_at, email_verified_at) VALUES (?, ?, ?, ?, ?, ?, ?, ' . ($acceptedTerms ? 'NOW()' : 'NULL') . ', ' . ($emailVerified ? 'NOW()' : 'NULL') . ')',
            [$name['first'], $name['middle'] ?: null, $name['last'], $email, $phone ?: null, password_hash($password, PASSWORD_DEFAULT), (int)$mustChange]);
        $id = (int)db()->lastInsertId();
        foreach ($roles as $role) {
            db_run('INSERT INTO user_roles (user_id, role) VALUES (?, ?)', [$id, $role]);
        }
        return $id;
    });
}

/** First, middle and last name from the submitted form. @return array{first:string,middle:string,last:string} */
function name_input(): array {
    $clean = static fn(string $k): string => (string)preg_replace('/\s+/u', ' ', input($k));
    return ['first' => $clean('first_name'), 'middle' => $clean('middle_name'), 'last' => $clean('last_name')];
}

/** Splits a single name string (command line, imports): first word, last word, and the words between. */
function split_name(string $full): array {
    $parts = preg_split('/\s+/u', trim($full)) ?: [];
    $first = array_shift($parts) ?? '';
    $last = array_pop($parts) ?? '';
    return ['first' => $first, 'middle' => implode(' ', $parts), 'last' => $last];
}

/** @return array field => message */
function name_errors(array $name): array {
    $errors = [];
    $valid = static fn(string $v): bool => (bool)preg_match("/^\p{L}[\p{L}\p{M} .'-]*$/u", $v) && mb_strlen($v) <= 60;
    if ($name['first'] === '' || !$valid($name['first'])) {
        $errors['first_name'] = 'Enter a valid first name.';
    }
    if ($name['middle'] !== '' && !$valid($name['middle'])) {
        $errors['middle_name'] = 'Enter a valid middle name.';
    }
    if ($name['last'] === '' || !$valid($name['last'])) {
        $errors['last_name'] = 'Enter a valid last name.';
    }
    return $errors;
}

/** Shared checks for name, email and phone. @return array field => message */
function person_errors(array $name, string $email, string $phone, bool $phoneRequired = false, int $exceptUserId = 0): array {
    $errors = name_errors($name);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 160) {
        $errors['email'] = 'Enter a valid email address.';
    } elseif (db_value('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $exceptUserId])) {
        $errors['email'] = 'An account with this email already exists.';
    }
    if (($phoneRequired || $phone !== '') && !preg_match('/^\+?[0-9 ()-]{7,20}$/', $phone)) {
        $errors['phone'] = 'Enter a valid contact number.';
    }
    return $errors;
}
