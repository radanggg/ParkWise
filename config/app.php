<?php
declare(strict_types=1);

/**
 * Application settings. Do not put secrets here: copy config.local.example.php
 * to config.local.php (git-ignored) and override values there.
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
            // Google Maps JavaScript API. Empty key = maps show a setup notice and a location list.
            'google_maps_key' => '',
            'google_maps_map_id' => 'DEMO_MAP_ID',
            // MapTiler key for the Find Parking map.
            'maptiler_key' => '',
            'map_center' => ['lat' => 6.9214, 'lng' => 122.0790], // Zamboanga City
            // Session lifetimes in seconds.
            'idle_timeout' => 1800,
            'guard_idle_timeout' => 28800,
            'absolute_timeout' => 43200,
        ];
        $local = __DIR__ . '/config.local.php';
        if (is_file($local)) {
            $config = array_replace($config, (array)require $local);
        }
        foreach (['db_host' => 'PARKWISE_DB_HOST', 'db_name' => 'PARKWISE_DB_NAME', 'db_user' => 'PARKWISE_DB_USER',
                  'db_pass' => 'PARKWISE_DB_PASS', 'google_maps_key' => 'PARKWISE_MAPS_KEY'] as $k => $env) {
            $v = getenv($env);
            if ($v !== false && $v !== '') {
                $config[$k] = $v;
            }
        }
    }
    return $config[$key] ?? $default;
}
