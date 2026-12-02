<?php
declare(strict_types=1);
// Creates a Super Admin: php bin/create-admin.php "First Last" email@example.com [password]
// The name is split into first name (first word), last name (last word) and middle name (words between).
// Without a password, a temporary one is generated and must be changed at first login.
if (PHP_SAPI !== 'cli') { exit(1); }
require __DIR__ . '/../src/bootstrap.php';
[$name, $email, $password] = [split_name($argv[1] ?? ''), strtolower($argv[2] ?? ''), $argv[3] ?? ''];
$errors = person_errors($name, $email, '');
if ($password !== '' && ($p = password_problem($password))) { $errors['password'] = $p; }
if ($errors) {
    fwrite(STDERR, "Usage: php bin/create-admin.php \"First Last\" email [password]\n" . implode("\n", $errors) . "\n");
    exit(1);
}
$temp = $password === '' ? temporary_password() : null;
create_user($name, $email, '', $temp ?? $password, ['superadmin'], $temp !== null);
echo "Super Admin created: $email\n" . ($temp ? "Temporary password: $temp\n" : '');
