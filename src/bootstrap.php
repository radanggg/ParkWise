<?php
declare(strict_types=1);

define('ROOT_DIR', dirname(__DIR__));
define('PUBLIC_DIR', ROOT_DIR . '/public');
define('VIEW_DIR', ROOT_DIR . '/views');
define('DOCUMENT_DIR', ROOT_DIR . '/storage/documents');

require_once ROOT_DIR . '/config/database.php';

error_reporting(E_ALL);
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set(config('timezone'));

foreach (['core/helpers', 'core/security', 'core/auth', 'core/components', 'domain/lots', 'domain/sessions', 'domain/people', 'domain/customers', 'domain/reservations', 'domain/applications', 'core/mail', 'domain/codes'] as $file) {
    require_once ROOT_DIR . '/src/' . $file . '.php';
}
