<?php
declare(strict_types=1);

/** A rule violation that is safe to show to the user. */
class UserError extends RuntimeException {}

/** Stops the request with an HTTP error page. */
class HttpError extends RuntimeException {
    public function __construct(public int $status, string $message = '') {
        parent::__construct($message);
    }
}

function e(mixed $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $route = '', array $params = []): string {
    $query = http_build_query(array_filter(['r' => $route] + $params, static fn($v) => $v !== null && $v !== ''));
    return 'index.php' . ($query !== '' ? '?' . str_replace('%2F', '/', $query) : '');
}

function redirect(string $route = '', array $params = []): never {
    header('Location: ' . url($route, $params), true, 303);
    exit;
}

/** The page being shown, as a link relative to index.php, so a small form can return to it. */
function current_url(): string {
    $query = (string)($_SERVER['QUERY_STRING'] ?? '');
    return 'index.php' . ($query !== '' ? '?' . $query : '');
}

/** Returns to a page sent with a form ("back"), only within ParkWise; otherwise to $fallback. */
function redirect_back(string $fallback): never {
    $back = (string)($_POST['back'] ?? '');
    header('Location: ' . (preg_match('/^index\.php(\?[^\s<>"]*)?$/', $back) ? $back : url($fallback)), true, 303);
    exit;
}

function wants_json(): bool {
    return str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
}

/** Versioned asset URL so browsers pick up new CSS/JS after a deploy. */
function asset(string $path): string {
    $file = PUBLIC_DIR . '/assets/' . $path;
    return 'assets/' . $path . '?v=' . (is_file($file) ? filemtime($file) : 0);
}

function flash(string $message, string $type = 'success'): void {
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function take_flashes(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function input(string $key, string $default = ''): string {
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function query(string $key, string $default = ''): string {
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function query_int(string $key): int {
    return max(0, (int)query($key));
}

/** Keeps submitted values and errors for the next page view, then returns to the form. Passwords are never kept. */
function back_with_errors(array $errors, string $route, array $params = []): never {
    $old = array_filter($_POST, static fn($v, $k) => (is_string($v) || is_array($v)) && !str_contains((string)$k, 'password') && !in_array($k, ['csrf_token', 'gate_pin'], true), ARRAY_FILTER_USE_BOTH);
    $_SESSION['form'] = ['errors' => $errors, 'old' => $old, 'route' => $route];
    // The first problem also pops up, so a failed action is never silent.
    flash((string)reset($errors), 'error');
    redirect($route, $params);
}

function form_state(): array {
    static $state = null;
    if ($state === null) {
        $state = $_SESSION['form'] ?? ['errors' => [], 'old' => []];
        unset($_SESSION['form']);
    }
    return $state;
}

/** A submitted value after a failed validation. Accepts nested names such as "rates[Car][capacity]". */
function old(string $key, mixed $default = ''): mixed {
    $value = form_state()['old'];
    foreach (preg_split('/[\[\]]+/', $key, -1, PREG_SPLIT_NO_EMPTY) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** Error for a field. "open_days[]" finds the error stored under "open_days". */
function form_error(string $key): ?string {
    return form_state()['errors'][preg_replace('/\[\]$/', '', $key)] ?? null;
}

function render(string $template, array $data = [], string $layout = 'app'): void {
    extract($data, EXTR_SKIP);
    ob_start();
    require VIEW_DIR . '/pages/' . $template . '.php';
    $content = ob_get_clean();
    $title = $data['title'] ?? 'ParkWise';
    require VIEW_DIR . '/layouts/' . $layout . '.php';
}

function partial(string $name, array $data = []): string {
    extract($data, EXTR_SKIP);
    ob_start();
    require VIEW_DIR . '/partials/' . $name . '.php';
    return (string)ob_get_clean();
}

function json_response(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

/** JSON that is safe inside a <script type="application/json"> block. */
function json_embed(mixed $data): string {
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

function money(mixed $amount): string {
    return '₱' . number_format((float)$amount, 2);
}

function when(?string $dt, string $format = 'M j, Y g:i A'): string {
    return $dt ? date($format, strtotime($dt)) : '—';
}

/** "just now", "5 min ago", "3 hr ago", "2 days ago", then the date. */
function ago(string $dt): string {
    $secs = time() - strtotime($dt);
    return match (true) {
        $secs < 60 => 'just now',
        $secs < 3600 => intdiv($secs, 60) . ' min ago',
        $secs < 86400 => intdiv($secs, 3600) . ' hr ago',
        $secs < 7 * 86400 => ($d = intdiv($secs, 86400)) . ($d === 1 ? ' day ago' : ' days ago'),
        default => date('M j, Y', strtotime($dt)),
    };
}

function duration_label(string $from, ?string $to = null): string {
    $secs = max(0, ($to ? strtotime($to) : time()) - strtotime($from));
    $days = intdiv($secs, 86400);
    $hours = intdiv($secs % 86400, 3600);
    $mins = intdiv($secs % 3600, 60);
    return ($days ? $days . 'd ' : '') . ($days || $hours ? $hours . 'h ' : '') . $mins . 'm';
}

function initials(string $name): string {
    $out = '';
    foreach (array_slice(preg_split('/\s+/', trim($name)) ?: [], 0, 2) as $p) {
        $out .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $out ?: 'PW';
}

/** Comparison form of a plate: letters and digits only. */
function plate_key(string $plate): string {
    return strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', $plate));
}

/** Display form of a plate, or a UserError when it is not plausible. */
function clean_plate(string $plate): string {
    $plate = strtoupper((string)preg_replace('/\s+/', ' ', trim($plate)));
    if (!preg_match('/^[A-Z0-9][A-Z0-9 -]*$/', $plate) || strlen($plate) > 15 || strlen(plate_key($plate)) < 2 || strlen(plate_key($plate)) > 12) {
        throw new UserError('Enter a valid plate number using letters and numbers (2 to 12 characters).');
    }
    return $plate;
}

function valid_date(string $d): ?string {
    $dt = DateTime::createFromFormat('!Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d ? $d : null;
}

/** Escapes LIKE wildcards in user input. */
function like(string $s): string {
    return '%' . addcslashes($s, '%_\\') . '%';
}

/** @return array{rows: array, total: int, page: int, pages: int} */
function paginate(string $select, string $from, array $params, string $order, int $perPage = 20): array {
    $total = (int)db_value('SELECT COUNT(*) ' . $from, $params);
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, query_int('p')), $pages);
    $rows = db_all("$select $from ORDER BY $order LIMIT $perPage OFFSET " . (($page - 1) * $perPage), $params);
    return compact('rows', 'total', 'page', 'pages');
}
