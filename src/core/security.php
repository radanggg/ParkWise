<?php
declare(strict_types=1);

function is_https(): bool {
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

function start_secure_session(): void {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string)config('absolute_timeout'));
    session_name('parkwise_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Must run before output. $maps ('google' or 'maptiler') adds what that map service needs. */
function send_security_headers(string $maps = ''): void {
    $script = "'self'";
    $style = "'self' 'unsafe-inline' https://fonts.googleapis.com";
    $connect = "'self'";
    $extra = '';
    if ($maps === 'maptiler') {
        $script .= ' https://unpkg.com/leaflet@1.9.4/ https://cdn.maptiler.com';
        $style .= ' https://unpkg.com/leaflet@1.9.4/ https://cdn.maptiler.com';
        $connect .= ' data: blob: https://api.maptiler.com https://cdn.maptiler.com';
        $extra = '; worker-src blob:; child-src blob:';
    } elseif ($maps === 'google') {
        $script .= " 'unsafe-eval' blob: https://*.googleapis.com https://*.gstatic.com";
        $connect .= ' data: blob: https://*.googleapis.com https://*.gstatic.com https://*.google.com';
        $extra = '; frame-src https://*.google.com; worker-src blob:';
    }
    header("Content-Security-Policy: default-src 'self'; script-src $script; style-src $style; "
        . "font-src 'self' https://fonts.gstatic.com; img-src 'self' data: blob: https:; connect-src $connect; "
        . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'$extra");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    // Map key restrictions rely on the referrer, so the origin is kept cross-site.
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(self), camera=(), microphone=()');
    header('Cache-Control: no-store');
    header_remove('X-Powered-By');
}

function csrf_token(): string {
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        throw new HttpError(419, 'Your session expired or the form was too large. Go back, reload the page and try again.');
    }
}

/** @return string|null error message, null when acceptable */
function password_problem(string $password): ?string {
    if (strlen($password) < 8) {
        return 'Use at least 8 characters.';
    }
    if (strlen($password) > 72) {
        return 'Use at most 72 characters.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Include at least one letter and one number.';
    }
    return null;
}

function temporary_password(): string {
    $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ';
    $out = '';
    for ($i = 0; $i < 8; $i++) {
        $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $out . random_int(1000, 9999);
}

/**
 * Validates and stores one upload under a random name.
 * The type is taken from the file content, never from the client.
 * @param array<string,string> $allowed mime => extension
 * @return array{path:string,name:string,size:int}
 */
function store_upload(array $file, string $dir, array $allowed, int $maxBytes): array {
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || ($file['size'] ?? 0) > $maxBytes) {
        throw new UserError('"' . ($file['name'] ?? 'File') . '" is too large. The limit is ' . intdiv($maxBytes, 1048576) . ' MB.');
    }
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new UserError('The file could not be uploaded. Please try again.');
    }
    $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime]) || (str_starts_with($mime, 'image/') && @getimagesize($file['tmp_name']) === false)) {
        throw new UserError('"' . $file['name'] . '" is not an accepted file type. Allowed: ' . strtoupper(implode(', ', array_unique($allowed))) . '.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new UserError('The file could not be saved. Please try again.');
    }
    return ['path' => $name, 'name' => mb_substr(basename((string)$file['name']), 0, 200), 'size' => (int)$file['size']];
}

const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const DOCUMENT_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];

/** Turns a multiple file input into a list of single-file arrays, skipping empty slots. */
function uploaded_files(string $field): array {
    $f = $_FILES[$field] ?? null;
    if (!$f || !is_array($f['name'])) {
        return [];
    }
    $out = [];
    foreach ($f['name'] as $i => $name) {
        if ($f['error'][$i] !== UPLOAD_ERR_NO_FILE) {
            $out[] = ['name' => $name, 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
    }
    return $out;
}
