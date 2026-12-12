<?php
declare(strict_types=1);

/**
 * Application settings. Do not put secrets here: create config.local.php (git-ignored)
 * that returns an array of only the keys you want to override. See README.md, step 3.
 */
function config(string $key, mixed $default = null): mixed {
    static $config = null;
    if ($config === null) {
        $config = [
            'debug' => false,
            'timezone' => 'Asia/Manila',
            'db_timezone' => '+08:00',
            'db_host' => '127.0.0.1',
            'db_name' => 'parkwise',
            'db_user' => 'root',
            'db_pass' => '',
            // MapTiler key for every map (Find Parking, dashboards, business pages, the location picker).
            // Empty key = maps show a short notice and the pages still work.
            'maptiler_key' => '',
            'map_center' => ['lat' => 6.9214, 'lng' => 122.0790], // Zamboanga City
            // Session lifetimes in seconds.
            'idle_timeout' => 1800,
            'guard_idle_timeout' => 28800,
            'absolute_timeout' => 43200,
            // Email for sign-up and password codes: a Gmail address and its 16-character app password (in config.local.php).
            // While these are empty, codes are shown on screen instead, for testing.
            'smtp_host' => 'smtp.gmail.com',
            'smtp_port' => 465,
            'smtp_user' => '',
            'smtp_pass' => '',
            'mail_from_name' => 'ParkWise',
        ];
        $local = __DIR__ . '/config.local.php';
        if (is_file($local)) {
            $config = array_replace($config, (array)require $local);
        }
        foreach (['db_host' => 'PARKWISE_DB_HOST', 'db_name' => 'PARKWISE_DB_NAME', 'db_user' => 'PARKWISE_DB_USER',
                  'db_pass' => 'PARKWISE_DB_PASS', 'maptiler_key' => 'PARKWISE_MAPTILER_KEY'] as $k => $env) {
            $v = getenv($env);
            if ($v !== false && $v !== '') {
                $config[$k] = $v;
            }
        }
    }
    return $config[$key] ?? $default;
}
