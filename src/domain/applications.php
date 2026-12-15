<?php
declare(strict_types=1);

/**
 * Documents. A customer becomes an owner through Become an Owner: no new ID is asked, because the valid ID and
 * driver's license from sign-up (users.id_status) already identify them. Each parking business then proves with its
 * own documents that it is registered, taxed, zoned, cleared and fire-safe. The Super Admin verifies the customer's ID
 * before granting owner access, and every business document before a business appears to drivers.
 */

/** Documents every parking business needs: type => what it is. */
const LOT_DOCUMENTS = [
    'Business Name Registration' => 'DTI certificate (sole proprietor) or SEC registration (corporation or partnership) of the business name.',
    'Tax Declaration' => "Tax declaration of the lot from the City Assessor's Office.",
    'Locational or Zoning Clearance' => 'From the City Planning and Development Office: the lot may be used for parking.',
    "Barangay Clearance or Mayor's Permit" => "The barangay business clearance, or the Mayor's permit to operate.",
    'Fire Safety Inspection Certificate' => 'FSIC from the Bureau of Fire Protection.',
];
const LOT_DOCUMENT_ICONS = ['Business Name Registration' => 'file', 'Tax Declaration' => 'money', 'Locational or Zoning Clearance' => 'map',
    "Barangay Clearance or Mayor's Permit" => 'building', 'Fire Safety Inspection Certificate' => 'shield'];
const DOCUMENT_MAX_BYTES = 8 * 1048576;

/** Checks the contact number. @return array field => message */
function application_errors(string $phone): array {
    return preg_match('/^\+?[0-9 ()-]{7,20}$/', $phone) ? [] : ['phone' => 'Enter a valid contact number.'];
}

/** Why an account cannot be approved as an owner yet, or null. The customer's ID from sign-up stands in for an owner ID. */
function owner_identity_problem(array $user): ?string {
    return match ($user['id_status'] ?? 'none') {
        'verified' => null,
        'pending' => "The applicant's valid ID and driver's license are waiting for your check.",
        'rejected' => "The applicant's valid ID was rejected. They must upload it again under Settings.",
        default => 'The applicant has not added a valid ID yet. They add it under Settings.',
    };
}

/**
 * Validates and stores the uploaded files of the given form fields. On a bad file, nothing is kept.
 * @param array<int|string,string> $fields key => form field name
 * @return array{0: array stored files by key, 1: array field => message}
 */
function store_documents(array $fields, array $types = DOCUMENT_TYPES): array {
    $stored = [];
    foreach ($fields as $key => $field) {
        try {
            $stored[$key] = store_upload($_FILES[$field], DOCUMENT_DIR, $types, DOCUMENT_MAX_BYTES);
        } catch (UserError $ex) {
            discard_documents($stored);
            return [[], [$field => $ex->getMessage()]];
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
function save_owner_application(array $user, string $phone): int {
    // Serialises double submits from the same account.
    db_value('SELECT id FROM users WHERE id = ? FOR UPDATE', [$user['id']]);
    if (db_value("SELECT 1 FROM owner_applications WHERE user_id = ? AND status = 'Pending'", [$user['id']])) {
        throw new UserError('An application is already under review.');
    }
    db_run('INSERT INTO owner_applications (user_id, applicant_name, email, phone) VALUES (?, ?, ?, ?)',
        [$user['id'], $user['full_name'], (string)$user['email'], $phone]);
    $appId = (int)db()->lastInsertId();

    log_activity('approval', 'Owner application submitted', $user['full_name'], '', ['user_id' => $user['id']], $user);
    notify_admins('New owner application', $user['full_name'] . ' wants to list parking businesses.', url('admin/application', ['id' => $appId]));
    return $appId;
}

// ---- Business documents ----

/** Form field of a business document. */
function lot_document_field(string $type): string {
    return 'lotdoc_' . trim((string)preg_replace('/\W+/', '_', strtolower($type)), '_');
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
function save_lot_documents(int $lotId, array $stored): void {
    foreach ($stored as $type => $file) {
        $old = db_value('SELECT file_path FROM lot_documents WHERE lot_id = ? AND doc_type = ?', [$lotId, $type]);
        db_run("INSERT INTO lot_documents (lot_id, doc_type, file_path, file_name, file_size) VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE file_path = VALUES(file_path), file_name = VALUES(file_name),
                file_size = VALUES(file_size), status = 'pending', reject_reason = NULL, reviewed_by = NULL, reviewed_at = NULL, uploaded_at = NOW()",
            [$lotId, $type, $file['path'], $file['name'], $file['size']]);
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
