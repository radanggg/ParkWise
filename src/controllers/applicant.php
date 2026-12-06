<?php
declare(strict_types=1);

/**
 * Owner applications, from two places: applicants (accounts made with Register Your Business) and
 * customers (Become an Owner). Both wait for Super Admin approval; a customer keeps customer access after it.
 */

function latest_application(): ?array {
    return db_one('SELECT * FROM owner_applications WHERE user_id = ? ORDER BY id DESC LIMIT 1', [uid()]);
}

/** Only applicants and customers apply. Owners are sent to their businesses. */
function require_can_apply(): array {
    $user = current_user();
    if (in_array('owner', $user['roles'], true)) {
        flash('Owner access is already active.', 'info');
        redirect('owner/businesses');
    }
    if (!array_intersect(['applicant', 'customer'], $user['roles'])) {
        throw new HttpError(403, 'Your account does not have access to this page.');
    }
    // A customer applying stays in the customer menu.
    if (!in_array(current_role(), ['applicant', 'customer'], true)) {
        $_SESSION['role'] = in_array('customer', $user['roles'], true) ? 'customer' : 'applicant';
    }
    return $user;
}

function page_apply(): void {
    $user = require_can_apply();
    $app = latest_application();
    render('account/application', ['title' => in_array('customer', $user['roles'], true) ? 'Become an Owner' : 'My Application',
        'user' => $user, 'app' => $app, 'isCustomer' => in_array('customer', $user['roles'], true),
        'docs' => $app ? db_all('SELECT * FROM application_documents WHERE application_id = ? ORDER BY id', [$app['id']]) : []]);
}

/** Sends a first application (customers) or a corrected one after a rejection. */
function do_apply_submit(): void {
    $user = require_can_apply();
    if ((latest_application()['status'] ?? '') === 'Pending') {
        throw new UserError('An application is already under review.');
    }
    [$business, $phone] = [input('business_name'), input('phone')];
    $errors = application_errors($business, $phone);
    if (!password_verify((string)($_POST['password'] ?? ''), $user['password_hash'])) {
        $errors['password'] = 'The password is incorrect.';
    }
    if ($errors) {
        back_with_errors($errors, 'apply');
    }
    [$stored, $fileErrors] = store_application_documents();
    if ($fileErrors) {
        back_with_errors($fileErrors, 'apply');
    }
    try {
        db_transaction(fn() => save_owner_application($user, $business, $phone, $stored));
    } catch (Throwable $ex) {
        discard_documents($stored);
        if ($ex instanceof UserError) {
            back_with_errors(['business_name' => $ex->getMessage()], 'apply');
        }
        throw $ex;
    }
    flash('Application submitted for review.');
    redirect('apply');
}
