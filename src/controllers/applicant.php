<?php
declare(strict_types=1);

/** Owner applicants: accounts made with Register Your Business, waiting for Super Admin approval. */

function latest_application(): ?array {
    return db_one('SELECT * FROM owner_applications WHERE user_id = ? ORDER BY id DESC LIMIT 1', [uid()]);
}

function page_apply(): void {
    $app = latest_application();
    render('account/application', ['title' => 'My Application', 'user' => current_user(), 'app' => $app,
        'docs' => $app ? db_all('SELECT * FROM application_documents WHERE application_id = ? ORDER BY id', [$app['id']]) : []]);
}

/** After a rejection, the applicant sends corrected details and documents. */
function do_apply_submit(): void {
    $user = current_user();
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
