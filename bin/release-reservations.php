<?php
declare(strict_types=1);
// Releases reservations whose grace period has ended (No-show) and sends arrival reminders.
// Every page request already does this; schedule this script so it also happens when nobody opens a page:
//   Windows Task Scheduler, every minute: C:\xampp\php\php.exe C:\xampp\htdocs\parkwise\bin\release-reservations.php
//   cron: * * * * * php /path/to/parkwise/bin/release-reservations.php
// Availability never depends on it: a reservation stops holding a space the moment its grace period ends.
if (PHP_SAPI !== 'cli') { exit(1); }
require __DIR__ . '/../src/bootstrap.php';
$released = release_due_reservations();
echo date('Y-m-d H:i:s') . " released $released no-show" . ($released === 1 ? '' : 's') . "\n";
