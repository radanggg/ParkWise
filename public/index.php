<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$routes = require ROOT_DIR . '/src/routes.php';
$route = isset($_GET['r']) && is_string($_GET['r']) ? trim($_GET['r'], '/') : '';
if ($route === 'api/occupancy' || $route === 'notifications/poll') {
    define('IS_BACKGROUND_REQUEST', true);
}
define('CURRENT_ROUTE', $route);

start_secure_session();
send_security_headers();

foreach (['account', 'public', 'customer', 'applicant', 'owner', 'guard', 'admin'] as $controller) {
    require_once ROOT_DIR . "/src/controllers/$controller.php";
}

try {
    [$method, $access, $handler] = $routes[$route] ?? throw new HttpError(404, 'This page does not exist.');
    if ($_SERVER['REQUEST_METHOD'] !== $method && !($method === 'GET' && $_SERVER['REQUEST_METHOD'] === 'HEAD')) {
        header("Allow: $method");
        throw new HttpError(405, 'This action is not available that way.');
    }
    // Expired reservations become no-shows, and guard suspensions for a set time end, before any page counts spaces. Availability does not depend on this
    // (it is computed from the times); it keeps statuses, logs and reminders current without a scheduled task.
    release_due_reservations();
    release_due_suspensions();
    $user = current_user();

    if ($access === 'guest' && $user) {
        redirect(ROLE_HOME[current_role()]);
    }
    if ($access !== 'public' && $access !== 'guest') {
        if (!$user) {
            if ($method === 'GET') {
                $_SESSION['return_to'] = array_filter($_GET, 'is_string');
            }
            flash('Please sign in to continue.', 'warning');
            redirect('login');
        }
        if (isset(ROLE_LABELS[$access])) {
            if (!in_array($access, $user['roles'], true)) {
                throw new HttpError(403, 'Your account does not have access to this page.');
            }
            // An account holding several roles follows the page it opened, and says so: the mode is never changed silently.
            if (($_SESSION['role'] ?? '') !== $access) {
                $_SESSION['role'] = $access;
                if ($method === 'GET') {
                    flash('You are now in ' . ROLE_LABELS[$access] . ' mode.');
                }
            }
        }
    }
    if ($method === 'POST') {
        verify_csrf();
    }
    // A guard signed in at the gate by name uses the guard terminal only: no profile, password or other pages.
    if ($user && gate_lot() && !in_array($access, ['public', 'guest'], true) && !str_starts_with($route, 'guard/')
        && !in_array($route, ['logout', 'notifications/open', 'notifications/read', 'notifications/poll', 'receipt', 'photo'], true)) {
        redirect('guard/dashboard');
    }
    // A guard works only after taking a profile picture with the camera, so owners and drivers can see who is on duty.
    if ($user && current_role() === 'guard' && !$user['photo'] && !in_array($route, ['guard/photo', 'guard/photo/save', 'logout', 'photo', 'notifications/poll'], true)
        && !in_array($access, ['public', 'guest'], true)) {
        redirect('guard/photo');
    }
    $passwordRoutes = ['password/change', 'profile/password', 'logout'];
    if ($user && !gate_lot() && $user['must_change_password'] && !in_array($route, $passwordRoutes, true) && $route !== 'api/occupancy') {
        redirect('password/change');
    }
    $handler();
} catch (HttpError $ex) {
    render_error($ex->status, $ex->getMessage());
} catch (UserError $ex) {
    // Business rules that a handler did not place next to a form field.
    flash($ex->getMessage(), 'error');
    redirect(current_user() ? ROLE_HOME[current_role()] : '');
} catch (Throwable $ex) {
    error_log((string)$ex);
    if ($ex instanceof PDOException && in_array($ex->getCode(), [2002, 1045, 1049], true)) {
        render_error(503, 'The database is not available. Start MySQL in XAMPP and check the settings in config/config.local.php.', true);
    } else {
        render_error(500, config('debug') ? (string)$ex : 'Something went wrong on our side. Please try again.', true);
    }
}

function render_error(int $status, string $message, bool $standalone = false): void {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    if (str_starts_with(CURRENT_ROUTE, 'api/')) {
        json_response(['error' => $message], $status);
    }
    $titles = [403 => 'Access denied', 404 => 'Page not found', 405 => 'Not allowed', 419 => 'Session expired', 500 => 'Server error', 503 => 'Service unavailable'];
    require VIEW_DIR . '/layouts/error.php';
}
