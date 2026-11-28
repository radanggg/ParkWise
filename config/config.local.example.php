<?php
// Copy this file to config.local.php and fill in what differs on this machine.
return [
    'db_host' => '127.0.0.1',
    'db_name' => 'parkwise',
    'db_user' => 'root',
    'db_pass' => '',
    // See docs/GOOGLE_MAPS.md. Always restrict this key by HTTP referrer and API.
    'google_maps_key' => '',
    'google_maps_map_id' => 'DEMO_MAP_ID',
    // MapTiler key for the Find Parking map. Restrict it to your domains in the MapTiler account.
    'maptiler_key' => '',
    'debug' => false,
];
