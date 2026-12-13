<?php
declare(strict_types=1);

/**
 * Owner applications: a customer chooses Become an Owner. No new ID is asked: the valid ID and driver's license from
 * sign-up identify them. After the Super Admin approves, they add parking businesses, each with its own documents,
 * and keep customer access.
 * Applicants (accounts from the retired Register Your Business page) can still follow their application here.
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
        'user' => $user, 'app' => $app, 'isCustomer' => in_array('customer', $user['roles'], true)]);
}

/** Sends a first application (customers) or a corrected one after a rejection. */
function do_apply_submit(): void {
    $user = require_can_apply();
    if ((latest_application()['status'] ?? '') === 'Pending') {
        throw new UserError('An application is already under review.');
    }
    $phone = input('phone');
    $errors = application_errors($phone);
    // The sign-up ID is the owner's ID, so it must at least be on file.
    if (in_array($user['id_status'], ['none', 'rejected'], true)) {
        $errors['identity'] = $user['id_status'] === 'rejected' ? 'Your valid ID was rejected. Upload it again under Settings first.' : 'Add your valid ID and driver\'s license under Settings first.';
    }
    if (!password_verify((string)($_POST['password'] ?? ''), $user['password_hash'])) {
        $errors['password'] = 'The password is incorrect.';
    }
    if ($errors) {
        back_with_errors($errors, 'apply');
    }
    try {
        db_transaction(fn() => save_owner_application($user, $phone));
    } catch (UserError $ex) {
        back_with_errors(['phone' => $ex->getMessage()], 'apply');
    }
    flash('Application submitted for review.');
    redirect('apply');
}
