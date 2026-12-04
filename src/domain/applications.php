<?php
declare(strict_types=1);

/** Owner applications: shared by account registration and the Become an Owner page. */

const DOCUMENT_LABELS = ['Land Title', 'Business Permit', 'Valid ID'];

/** Checks business name, contact number and that every document is attached. @return array field => message */
function application_errors(string $businessName, string $phone): array {
    $errors = [];
    if (mb_strlen($businessName) < 3 || mb_strlen($businessName) > 150) {
        $errors['business_name'] = 'Enter the business name (3 to 150 characters).';
    }
    if (!preg_match('/^\+?[0-9 ()-]{7,20}$/', $phone)) {
        $errors['phone'] = 'Enter a valid contact number.';
    }
    foreach (DOCUMENT_LABELS as $i => $label) {
        if (($_FILES["doc_$i"]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $errors["doc_$i"] = "Attach the $label.";
        }
    }
    return $errors;
}

/**
 * Validates and stores the three documents. On a bad file, nothing is kept.
 * @return array{0: array stored files, 1: array field => message}
 */
function store_application_documents(): array {
    $stored = [];
    foreach (DOCUMENT_LABELS as $i => $label) {
        try {
            $stored[$i] = store_upload($_FILES["doc_$i"], DOCUMENT_DIR, DOCUMENT_TYPES, 8 * 1048576);
        } catch (UserError $ex) {
            discard_documents($stored);
            return [[], ["doc_$i" => $ex->getMessage()]];
        }
    }
    return [$stored, []];
}

function discard_documents(array $stored): void {
    foreach ($stored as $s) {
        @unlink(DOCUMENT_DIR . '/' . basename($s['path']));
    }
}

/** Records the application. Must run inside a transaction. @return int application id */
function save_owner_application(array $user, string $businessName, string $phone, array $stored): int {
    // Serialises double submits from the same account.
    db_value('SELECT id FROM users WHERE id = ? FOR UPDATE', [$user['id']]);
    if (db_value("SELECT 1 FROM owner_applications WHERE user_id = ? AND status = 'Pending'", [$user['id']])) {
        throw new UserError('An application is already under review.');
    }
    db_run('INSERT INTO owner_applications (user_id, applicant_name, email, phone, business_name) VALUES (?, ?, ?, ?, ?)',
        [$user['id'], $user['full_name'], $user['email'], $phone, $businessName]);
    $appId = (int)db()->lastInsertId();
    foreach (DOCUMENT_LABELS as $i => $label) {
        $nameOnDoc = mb_substr(input("doc_name_$i"), 0, 120) ?: $user['full_name'];
        db_run('INSERT INTO application_documents (application_id, doc_type, name_on_doc, file_path, file_name, file_size) VALUES (?, ?, ?, ?, ?, ?)',
            [$appId, $label, $nameOnDoc, $stored[$i]['path'], $stored[$i]['name'], $stored[$i]['size']]);
    }
    log_activity('approval', 'Owner application submitted', $businessName, '', ['user_id' => $user['id']], $user);
    notify_admins('New owner application', $user['full_name'] . ' · ' . $businessName, url('admin/application', ['id' => $appId]));
    return $appId;
}
