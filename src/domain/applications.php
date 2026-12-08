<?php
declare(strict_types=1);

/**
 * Documents. A customer becomes an owner with a valid ID (Become an Owner). Each parking business then proves, with
 * its own documents, that the lot belongs to the owner and that the business may operate. The Super Admin verifies
 * both before granting owner access and before a business appears to drivers.
 */

/** Owner application: the applicant's identity. */
const DOCUMENT_LABELS = ['Valid ID'];

/** Documents every parking business needs: type => what it proves. */
const LOT_DOCUMENTS = [
    'Land Title' => 'Proof that you own the lot: a land title (TCT or OCT) or deed of sale in your name.',
    'Business Permit' => "The Mayor's or business permit to operate this parking business.",
];
const LOT_DOCUMENT_ICONS = ['Land Title' => 'file', 'Business Permit' => 'building'];
const DOCUMENT_MAX_BYTES = 8 * 1048576;

/** Checks the contact number and that the valid ID is attached. @return array field => message */
function application_errors(string $phone): array {
    $errors = [];
    if (!preg_match('/^\+?[0-9 ()-]{7,20}$/', $phone)) {
        $errors['phone'] = 'Enter a valid contact number.';
    }
    foreach (DOCUMENT_LABELS as $i => $label) {
        if (($_FILES["doc_$i"]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $errors["doc_$i"] = "Attach your $label.";
        }
    }
    return $errors;
}

/**
 * Validates and stores the uploaded files of the given form fields. On a bad file, nothing is kept.
 * @param array<int|string,string> $fields key => form field name
 * @return array{0: array stored files by key, 1: array field => message}
 */
function store_documents(array $fields): array {
    $stored = [];
    foreach ($fields as $key => $field) {
        try {
            $stored[$key] = store_upload($_FILES[$field], DOCUMENT_DIR, DOCUMENT_TYPES, DOCUMENT_MAX_BYTES);
        } catch (UserError $ex) {
            discard_documents($stored);
            return [[], [$field => $ex->getMessage()]];
        }
    }
    return [$stored, []];
}

function store_application_documents(): array {
    return store_documents(array_map(static fn(int $i) => "doc_$i", array_keys(DOCUMENT_LABELS)));
}

function discard_documents(array $stored): void {
    foreach ($stored as $s) {
        @unlink(DOCUMENT_DIR . '/' . basename($s['path']));
    }
}

/** Records the application. Must run inside a transaction. @return int application id */
function save_owner_application(array $user, string $phone, array $stored): int {
    // Serialises double submits from the same account.
    db_value('SELECT id FROM users WHERE id = ? FOR UPDATE', [$user['id']]);
    if (db_value("SELECT 1 FROM owner_applications WHERE user_id = ? AND status = 'Pending'", [$user['id']])) {
        throw new UserError('An application is already under review.');
    }
    db_run('INSERT INTO owner_applications (user_id, applicant_name, email, phone) VALUES (?, ?, ?, ?)',
        [$user['id'], $user['full_name'], (string)$user['email'], $phone]);
    $appId = (int)db()->lastInsertId();
    foreach (DOCUMENT_LABELS as $i => $label) {
        $nameOnDoc = mb_substr(input("doc_name_$i"), 0, 120) ?: $user['full_name'];
        db_run('INSERT INTO application_documents (application_id, doc_type, name_on_doc, file_path, file_name, file_size) VALUES (?, ?, ?, ?, ?, ?)',
            [$appId, $label, $nameOnDoc, $stored[$i]['path'], $stored[$i]['name'], $stored[$i]['size']]);
    }
    log_activity('approval', 'Owner application submitted', $user['full_name'], '', ['user_id' => $user['id']], $user);
    notify_admins('New owner application', $user['full_name'] . ' wants to list parking businesses.', url('admin/application', ['id' => $appId]));
    return $appId;
}

// ---- Business documents ----

/** Form field of a business document. */
function lot_document_field(string $type): string {
    return 'lotdoc_' . strtolower(str_replace(' ', '_', $type));
}

/** Every business document must be attached when a business is added. @return array field => message */
function lot_document_errors(): array {
    $errors = [];
    foreach (LOT_DOCUMENTS as $type => $_) {
        $field = lot_document_field($type);
        if (($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $errors[$field] = "Attach the $type of this business.";
        }
    }
    return $errors;
}

function store_lot_documents(): array {
    return store_documents(array_combine(array_keys(LOT_DOCUMENTS), array_map('lot_document_field', array_keys(LOT_DOCUMENTS))));
}

/** Saves (or replaces) business documents; each goes back to pending review. The replaced file is deleted. */
function save_lot_documents(int $lotId, array $stored, string $defaultName): void {
    foreach ($stored as $type => $file) {
        $old = db_value('SELECT file_path FROM lot_documents WHERE lot_id = ? AND doc_type = ?', [$lotId, $type]);
        $name = mb_substr(input(lot_document_field($type) . '_name'), 0, 120) ?: $defaultName;
        db_run("INSERT INTO lot_documents (lot_id, doc_type, name_on_doc, file_path, file_name, file_size) VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE name_on_doc = VALUES(name_on_doc), file_path = VALUES(file_path), file_name = VALUES(file_name),
                file_size = VALUES(file_size), status = 'pending', reject_reason = NULL, reviewed_by = NULL, reviewed_at = NULL, uploaded_at = NOW()",
            [$lotId, $type, $name, $file['path'], $file['name'], $file['size']]);
        if ($old && $old !== $file['path']) {
            @unlink(DOCUMENT_DIR . '/' . basename((string)$old));
        }
    }
}

/** The business's documents keyed by type, in the order of LOT_DOCUMENTS; missing ones are absent. */
function lot_documents(int $lotId): array {
    $rows = array_column(db_all('SELECT * FROM lot_documents WHERE lot_id = ?', [$lotId]), null, 'doc_type');
    return array_intersect_key(array_replace(array_fill_keys(array_keys(LOT_DOCUMENTS), null), $rows), $rows);
}

/** All required documents of a business are verified, so the Super Admin may approve it. */
function lot_documents_ready(int $lotId): bool {
    return (int)db_value("SELECT COUNT(*) FROM lot_documents WHERE lot_id = ? AND status = 'verified' AND doc_type IN ("
        . implode(',', array_fill(0, count(LOT_DOCUMENTS), '?')) . ')', [$lotId, ...array_keys(LOT_DOCUMENTS)]) === count(LOT_DOCUMENTS);
}

/** Documents of a business that are missing or rejected: what the owner must still do. */
function lot_documents_to_fix(int $lotId): int {
    $docs = lot_documents($lotId);
    return count(LOT_DOCUMENTS) - count($docs) + count(array_filter($docs, static fn($d) => $d['status'] === 'rejected'));
}

/** For a business card: documents missing or rejected (fix), waiting for review (pending), and verified. */
function lot_document_state(int $lotId): array {
    $docs = lot_documents($lotId);
    $count = static fn(string $s) => count(array_filter($docs, static fn($d) => $d['status'] === $s));
    return ['fix' => count(LOT_DOCUMENTS) - count($docs) + $count('rejected'), 'pending' => $count('pending'), 'verified' => $count('verified')];
}
