<?php
declare(strict_types=1);

/**
 * One-time codes sent by email (OTP): to confirm the email of a new account ("verify") and to reset a forgotten
 * password ("reset"). Codes are 6 digits, stored only as a hash, valid for 10 minutes, and allow 5 tries.
 */

const CODE_MINUTES = 10;
const CODE_MAX_TRIES = 5;
const CODE_RESEND_SECONDS = 60;
const CODE_MAX_PER_HOUR = 5;
const CODE_PURPOSES = ['verify' => 'confirm your email', 'reset' => 'reset your password'];

/**
 * Creates and emails a new code (earlier unused codes stop working).
 * @return string|null the code itself when email is not set up yet, so it can be shown on screen for testing
 */
function issue_code(string $email, string $purpose, ?int $userId = null): ?string {
    $email = strtolower(trim($email));
    $last = db_value('SELECT TIMESTAMPDIFF(SECOND, MAX(created_at), NOW()) FROM email_codes WHERE email = ? AND purpose = ?', [$email, $purpose]);
    if ($last !== null && (int)$last < CODE_RESEND_SECONDS) {
        throw new UserError('A code was just sent. Wait a minute before asking for another one.');
    }
    if ((int)db_value('SELECT COUNT(*) FROM email_codes WHERE email = ? AND purpose = ? AND created_at > NOW() - INTERVAL 1 HOUR', [$email, $purpose]) >= CODE_MAX_PER_HOUR) {
        throw new UserError('Too many codes were requested. Try again in an hour.');
    }
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    db_transaction(function () use ($email, $purpose, $userId, $code): void {
        db_run('UPDATE email_codes SET used_at = NOW() WHERE email = ? AND purpose = ? AND used_at IS NULL', [$email, $purpose]);
        db_run('INSERT INTO email_codes (user_id, email, purpose, code_hash, expires_at) VALUES (?, ?, ?, ?, NOW() + INTERVAL ' . CODE_MINUTES . ' MINUTE)',
            [$userId, $email, $purpose, password_hash($code, PASSWORD_DEFAULT)]);
    });
    if (!mail_configured()) {
        return $code;
    }
    $sent = send_mail($email, "ParkWise code: $code", "Your ParkWise code is $code\n\nUse it to " . CODE_PURPOSES[$purpose] . '. It expires in ' . CODE_MINUTES
        . " minutes.\n\nIf you did not ask for this code, you can ignore this email; nothing changes without it.\n\nParkWise · Zamboanga City");
    if (!$sent) {
        throw new UserError('The code could not be emailed right now. Try again in a few minutes.');
    }
    return null;
}

/** Checks a typed code. The latest unused code counts; after 5 wrong tries it stops working. Marks it used on success. */
function check_code(string $email, string $purpose, string $typed): bool {
    $row = db_one('SELECT * FROM email_codes WHERE email = ? AND purpose = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1',
        [strtolower(trim($email)), $purpose]);
    if (!$row) {
        throw new UserError('This code has expired. Ask for a new one.');
    }
    $typed = preg_replace('/\D/', '', $typed);
    if (strlen($typed) === 6 && password_verify($typed, $row['code_hash'])) {
        db_run('UPDATE email_codes SET used_at = NOW() WHERE id = ?', [$row['id']]);
        return true;
    }
    // MySQL applies assignments left to right, so attempts is already the new count here.
    db_run('UPDATE email_codes SET attempts = attempts + 1, used_at = IF(attempts >= ?, NOW(), NULL) WHERE id = ?', [CODE_MAX_TRIES, $row['id']]);
    return false;
}

/** After issue_code(): tells the person where the code went (or shows it, while email is not set up). */
function announce_code(?string $shown, string $email): void {
    flash($shown !== null
        ? "Email is not set up yet, so here is your code for testing: $shown"
        : "We sent a 6-digit code to $email. It expires in " . CODE_MINUTES . ' minutes.', $shown !== null ? 'sticky' : 'success');
}
