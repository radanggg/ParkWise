<?php
declare(strict_types=1);

/** Reusable HTML pieces. Each returns escaped markup. */

function icon(string $name, int $size = 18): string {
    static $paths = [
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'pin' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'map' => '<path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3Z"/><path d="M9 3v15M15 6v15"/>',
        'car' => '<path d="M5 17h14M5 17a2 2 0 0 1-2-2v-3l2-5a2 2 0 0 1 2-1h10a2 2 0 0 1 2 1l2 5v3a2 2 0 0 1-2 2M3 12h18"/><circle cx="7.5" cy="17" r="2"/><circle cx="16.5" cy="17" r="2"/>',
        'heart' => '<path d="M20.8 5.6a5.5 5.5 0 0 0-7.8 0L12 6.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 22l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8Z"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2-5.5-2.9-5.5 2.9 1-6.2L3 9.6l6.2-.9Z"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 4a4 4 0 0 1 0 8M22 21a7 7 0 0 0-4-6.3"/>',
        'building' => '<path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M16 9h2a2 2 0 0 1 2 2v10M2 21h20M8 7h4M8 11h4M8 15h4"/>',
        'shield' => '<path d="M12 2 4 5v6c0 5 3.4 9.4 8 11 4.6-1.6 8-6 8-11V5Z"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
        'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10 21a2 2 0 0 0 4 0"/>',
        'in' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
        'out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'chart' => '<path d="M3 3v18h18M8 17v-5M13 17V8M18 17v-8"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'back' => '<path d="m15 18-6-6 6-6"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'nav' => '<path d="m3 11 19-9-9 19-2-8Z"/>',
        'check' => '<path d="m5 12 5 5L20 7"/>',
        'print' => '<path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v7H6z"/>',
        'download' => '<path d="M12 3v12M7 10l5 5 5-5M4 21h16"/>',
        'money' => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/>',
        'gauge' => '<path d="M12 14l4-4"/><path d="M3.3 19a10 10 0 1 1 17.4 0"/>',
        'roof' => '<path d="M3 11 12 4l9 7"/><path d="M5 9.5V20h14V9.5M9 20v-5h6v5"/>',
        'cctv' => '<path d="M3 7.5 14.5 4l2 5.5L5 13Z"/><path d="m16.5 9.5 3 1-1 3-2.8-1M8 12.5 9.5 17H4M4 14v6"/>',
        'bulb' => '<path d="M9 18h6M10 21h4"/><path d="M12 3a6 6 0 0 0-3.6 10.8c.7.6 1.1 1.3 1.1 2.2h5c0-.9.4-1.6 1.1-2.2A6 6 0 0 0 12 3Z"/>',
        'accessible' => '<circle cx="13" cy="4" r="2"/><path d="M12 7.5V13h5l2.5 6"/><path d="M9 9.8a5.5 5.5 0 1 0 6.6 7.7"/>',
        'moto' => '<circle cx="5.5" cy="16.5" r="3.5"/><circle cx="18.5" cy="16.5" r="3.5"/><path d="m5.5 16.5 4-6.5h4.5l4.5 6.5M14 10l-2.5-4H9M15.5 6H18"/>',
        'restroom' => '<circle cx="7" cy="4.5" r="1.8"/><circle cx="17" cy="4.5" r="1.8"/><path d="M5 8.5h4v6H8V21H6v-6.5H5ZM12 3v18M15.5 8.5h3l1.5 7h-2V21h-2v-5.5h-2Z"/>',
        'bolt' => '<path d="M13 2 4 14h7l-1 8 9-12h-7Z"/>',
        'verified' => '<path d="m8.5 12 2.5 2.5 4.5-5"/><path d="M12 2.5 14.4 4.4l3.1-.2.8 3 2.6 1.7-1.1 2.9 1.1 2.9-2.6 1.7-.8 3-3.1-.2L12 21.5l-2.4-1.9-3.1.2-.8-3L3.1 15l1.1-2.9-1.1-2.9 2.6-1.7.8-3 3.1.2Z"/>',
        'flag' => '<path d="M5 22V3.5M5 4h12l-2.5 4.5L17 13H5"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'sliders' => '<path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'upload' => '<path d="M12 15V4M7 9l5-5 5 5"/><path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>',
        'camera' => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3z"/><circle cx="12" cy="13" r="3.5"/>',
        'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off' => '<path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.1A10.4 10.4 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.3M6.3 6.3A17.4 17.4 0 0 0 2 12s3.6 7 10 7a9.8 9.8 0 0 0 4.1-.9"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/>',
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/>',
        'alert' => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
        'sidebar' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'idcard' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.6-1.4 1.7-2 3-2s2.4.6 3 2M14.5 10h3.5M14.5 13.5h3.5"/>',
    ];
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

function badge(string $text, string $tone = 'grey', string $attrs = ''): string {
    return '<span class="badge badge-' . e($tone) . '" ' . $attrs . '>' . e($text) . '</span>';
}

function status_badge(string $status): string {
    return badge(ucfirst($status), ['Active' => 'green', 'Approved' => 'green', 'verified' => 'green', 'Completed' => 'green', 'Reinstated' => 'green',
        'Pending' => 'amber', 'pending' => 'amber', 'Warned' => 'amber', 'Suspended' => 'red', 'Revoked' => 'red', 'Deactivated' => 'grey', 'Rejected' => 'red', 'rejected' => 'red',
        'Voided' => 'grey', 'Removed' => 'grey'][$status] ?? 'grey');
}

/** Time left: "12:05" under an hour, otherwise "2h 15m"; "0:00" once passed. app.js keeps data-until elements ticking. */
function countdown_label(int $seconds): string {
    $s = max(0, $seconds);
    return $s >= 3600 ? intdiv($s, 3600) . 'h ' . intdiv($s % 3600, 60) . 'm' : intdiv($s, 60) . ':' . str_pad((string)($s % 60), 2, '0', STR_PAD_LEFT);
}

/** Session status in plain words. */
function session_badge(array $s): string {
    return $s['status'] === 'Active' ? badge('Parked', 'blue') : status_badge($s['status']);
}

function payment_badge(array $s): string {
    if ($s['status'] !== 'Completed') {
        return '';
    }
    return $s['is_paid'] ? badge('Payment confirmed', 'green') : badge('Unpaid', 'amber');
}

/** Marks an element for the occupancy poller in app.js. */
function live(array $lot, string $field): string {
    return 'data-live="' . (int)$lot['id'] . ':' . $field . '"';
}

function state_badge(array $lot): string {
    return badge($lot['state'], $lot['state_tone'], live($lot, 'state'));
}

/**
 * How fresh a business's live counts are: when a vehicle last entered or left, and "Unattended" while no guard is on
 * duty (the counts can then be out of date). Empty for a business that is closed.
 */
function freshness(array $lot): string {
    if ($lot['state'] === 'Closed' || !array_key_exists('attended', $lot)) {
        return '';
    }
    $when = $lot['last_activity_at'] ? 'Updated ' . ago($lot['last_activity_at']) : 'No visits recorded yet';
    return '<span class="freshness">' . icon('clock', 13) . e($when)
        . ($lot['attended'] ? '' : ' ' . badge('Unattended', 'amber', 'title="No guard is on duty, so the free spaces may be out of date"') . '<span class="sr-only">: no guard is on duty, so the free spaces may be out of date</span>') . '</span>';
}

function vacancy_badge(array $lot): string {
    return badge($lot['vacancy'], $lot['vacancy_tone'], live($lot, 'vacancy'));
}

/** Total / occupied / available with a bar. The same block is used for every role. */
function occupancy(array $lot, bool $large = false): string {
    return '<div class="occupancy' . ($large ? ' occupancy-lg' : '') . '">'
        . '<dl><div><dt>Available</dt><dd class="strong" ' . live($lot, 'available') . '>' . $lot['available'] . '</dd></div>'
        . '<div><dt>Occupied</dt><dd ' . live($lot, 'occupied') . '>' . $lot['occupied'] . '</dd></div>'
        . '<div><dt>Total Capacity</dt><dd ' . live($lot, 'total') . '>' . $lot['total_spaces'] . '</dd></div></dl>'
        . '<div class="meter" role="img" aria-label="Occupancy rate"><i class="tone-' . e($lot['vacancy_tone']) . '" ' . live($lot, 'bar') . ' style="width:' . $lot['pct'] . '%"></i></div>'
        . '<p class="meter-label"><span><b ' . live($lot, 'pct') . '>' . $lot['pct'] . '%</b> ' . ($lot['reserve_slots'] > 0 ? 'in use' : 'occupied') . '</span>' . vacancy_badge($lot) . '</p>'
        // Spaces held for customers arriving within the hour are in use but not occupied yet.
        . ($lot['reserve_slots'] > 0 ? '<p class="muted small"><b ' . live($lot, 'reserved') . '>' . $lot['reserved'] . '</b> held for reservations arriving soon</p>' : '')
        . type_split($lot) . '</div>';
}

/** Free spaces per vehicle type, shown when a business accepts more than one type. */
function type_split(array $lot): string {
    if (count($lot['rates'] ?? []) < 2) {
        return '';
    }
    $out = '<ul class="type-split" aria-label="Free spaces by vehicle type">';
    foreach ($lot['rates'] as $type => $r) {
        $out .= '<li>' . icon(VEHICLE_ICONS[$type], 16) . '<span>' . e(VEHICLE_PLURALS[$type]) . '</span><b ' . live($lot, "available@$type") . '>' . $r['available']
            . '</b><small>of ' . $r['capacity'] . ' free</small></li>';
    }
    return $out . '</ul>';
}

/** Price per accepted vehicle type, or for one type only. */
function vehicle_prices(array $lot, ?string $only = null): string {
    $types = $only !== null ? [$only] : $lot['vehicles'];
    if (!$types) {
        return '<span class="biz-price">Rates not set</span>';
    }
    $out = '<span class="vehicle-prices">';
    foreach ($types as $type) {
        $out .= '<span class="biz-price" title="' . e(VEHICLE_PLURALS[$type]) . '">' . icon(VEHICLE_ICONS[$type], 15)
            . '<span class="sr-only">' . e(VEHICLE_PLURALS[$type]) . ': </span>' . e(rate_short($lot['rates'][$type])) . '</span>';
    }
    return $out . '</span>';
}

/** Capacity and pricing rules per vehicle type, for detail lists. */
function rate_summary(array $lot): string {
    if (!$lot['rates']) {
        return '<span class="muted">Rates not set</span>';
    }
    $out = '';
    foreach ($lot['rates'] as $type => $r) {
        $out .= '<div class="rate-summary"><b>' . icon(VEHICLE_ICONS[$type], 15) . e(VEHICLE_PLURALS[$type]) . ' · ' . $r['capacity'] . ' spaces</b>'
            . implode('', array_map(static fn($rule) => '<span>' . e($rule) . '</span>', rate_rules($r))) . '</div>';
    }
    return $out;
}

/** One row of key figures. @param array<int,array{0:string,1:string,2?:string,3?:string}> $items label, value, note, attributes of the value */
/** A person's profile picture, or their initials when they have none. $u needs id, full_name and photo. */
function avatar(array $u, string $class = 'avatar'): string {
    return !empty($u['photo'])
        ? '<span class="' . e($class) . ' has-photo"><img src="' . e(url('photo', ['id' => $u['id'], 'v' => substr(md5((string)$u['photo']), 0, 8)])) . '" alt=""></span>'
        : '<span class="' . e($class) . '">' . e(initials((string)$u['full_name'])) . '</span>';
}

function stats(array $items): string {
    $out = '<dl class="stats' . (count($items) % 4 === 0 ? ' stats-4' : '') . '">';
    foreach ($items as $i) {
        $out .= '<div class="stat"><dt>' . e($i[0]) . '</dt>' . (!empty($i[4]) ? '<span class="stat-icon">' . icon($i[4]) . '</span>' : '')
            . '<dd ' . ($i[3] ?? '') . '>' . e($i[1]) . '</dd>' . (!empty($i[2]) ? '<small>' . e($i[2]) . '</small>' : '') . '</div>';
    }
    return $out . '</dl>';
}

/**
 * The blue title card of a page. On the right a small animated scene shows what the page is about (bars for an
 * overview, a moving car for vehicles...). $scene names it; by default it is picked from words in the title.
 */
function page_header(string $title, string $subtitle = '', string $actions = '', ?string $scene = null): string {
    $scene ??= header_scene_for($title);
    return '<header class="page-header ph-hero ph-' . $scene . '"><div class="ph-text"><h1>' . e($title) . '</h1>' . ($subtitle !== '' ? '<p>' . e($subtitle) . '</p>' : '') . '</div>'
        . '<div class="ph-scene" aria-hidden="true">' . header_scene($scene) . '</div>'
        . ($actions !== '' ? '<div class="actions">' . $actions . '</div>' : '') . '</header>';
}

/** The scene that fits a page title, by its first matching word. */
function header_scene_for(string $title): string {
    foreach (['Overview' => 'overview', 'Dashboard' => 'overview', 'Account' => 'accounts', 'Application' => 'applications', 'Business' => 'businesses',
        'Monitoring' => 'monitoring', 'Name' => 'names', 'Report' => 'reports', 'Vehicle' => 'vehicles', 'History' => 'history',
        'Reservation' => 'reservation', 'Review' => 'reviews', 'Guard' => 'guard', 'Receipt' => 'receipt', 'Terms' => 'terms'] as $word => $scene) {
        if (stripos($title, $word) !== false) {
            return $scene;
        }
    }
    return 'parking';
}

/** Inline SVG of a header scene, drawn in white on the blue card. The motion is in styles.css (.ph-*), and stops for reduced motion. */
function header_scene(string $scene): string {
    $svg = match ($scene) {
        // Bars rising and a trend line drawing over them
        'overview' => '<g class="sc-bars"><rect x="40" y="60" width="22" height="50" rx="4"/><rect x="76" y="40" width="22" height="70" rx="4"/><rect x="112" y="70" width="22" height="40" rx="4"/><rect x="148" y="30" width="22" height="80" rx="4"/><rect x="184" y="50" width="22" height="60" rx="4"/></g>'
            . '<path class="sc-draw" d="M30 80 L70 52 L108 66 L146 28 L196 40 L230 18"/><circle class="sc-ping" cx="230" cy="18" r="5"/>',
        // People taking turns to step forward, one of them verified
        'accounts' => '<g class="sc-people"><g><circle cx="70" cy="52" r="14"/><path d="M44 104c0-16 12-28 26-28s26 12 26 28"/></g><g><circle cx="130" cy="44" r="17"/><path d="M98 108c0-20 14-34 32-34s32 14 32 34"/></g><g><circle cx="190" cy="52" r="14"/><path d="M164 104c0-16 12-28 26-28s26 12 26 28"/></g></g>'
            . '<g class="sc-badge"><circle cx="152" cy="30" r="11"/><path d="m147 30 4 4 7-8"/></g>',
        // A form, and a stamp coming down on it
        'applications' => '<rect class="sc-paper" x="60" y="14" width="120" height="104" rx="8"/><g class="sc-lines"><path d="M78 38h70"/><path d="M78 54h84"/><path d="M78 70h56"/></g>'
            . '<g class="sc-stamp"><rect x="150" y="62" width="58" height="24" rx="5"/><path d="M168 74l7 7 14-14"/><path d="M164 62v-16h30v16"/><rect x="158" y="30" width="42" height="16" rx="6"/></g>',
        // A parking building with its windows lighting up
        'businesses' => '<path class="sc-paper" d="M50 116V40l60-22 60 22v76"/><g class="sc-windows"><rect x="66" y="52" width="16" height="12" rx="2"/><rect x="92" y="52" width="16" height="12" rx="2"/><rect x="118" y="52" width="16" height="12" rx="2"/><rect x="144" y="52" width="16" height="12" rx="2"/><rect x="66" y="76" width="16" height="12" rx="2"/><rect x="92" y="76" width="16" height="12" rx="2"/><rect x="118" y="76" width="16" height="12" rx="2"/><rect x="144" y="76" width="16" height="12" rx="2"/></g>'
            . '<path d="M98 116V98h24v18"/><g class="sc-sign"><rect x="190" y="30" width="36" height="36" rx="8"/><path d="M202 58V38h8a7 7 0 0 1 0 14h-8"/><path d="M208 66v50"/></g>',
        // A pulse line running across, and a radar ring
        'monitoring' => '<path class="sc-pulse" d="M10 70h50l12-30 16 60 14-44 10 14h40l10-20 12 34 10-14h56"/><circle class="sc-ring" cx="214" cy="34" r="10"/><circle cx="214" cy="34" r="4" class="sc-dot"/>',
        // An ID card whose name types itself out
        'names' => '<rect class="sc-paper" x="40" y="22" width="180" height="96" rx="12"/><circle cx="82" cy="62" r="16"/><path d="M60 100c2-12 11-18 22-18s20 6 22 18"/>'
            . '<g class="sc-type"><path d="M124 52h70"/><path d="M124 70h50"/><path d="M124 88h60"/></g><path class="sc-caret" d="M200 44v16"/>',
        // A magnifier looking over a report
        'reports' => '<rect class="sc-paper" x="50" y="16" width="110" height="104" rx="8"/><g class="sc-lines"><path d="M68 40h70"/><path d="M68 56h74"/><path d="M68 72h50"/><path d="M68 88h66"/></g>'
            . '<g class="sc-glass"><circle cx="160" cy="70" r="24"/><path d="m178 88 22 22"/></g><path class="sc-flag" d="M198 20v40M198 22h28l-8 10 8 10h-28"/>',
        // A car driving along the road, the lane marks sliding past
        'vehicles' => '<path d="M0 112h260"/><path class="sc-lane" d="M-40 122h30M20 122h30M80 122h30M140 122h30M200 122h30M260 122h30"/>'
            . '<g class="sc-car"><path d="M70 92V76l14-22h62l20 22h18a8 8 0 0 1 8 8v8"/><path d="M92 58h48l14 18H82z"/><circle cx="98" cy="96" r="11"/><circle cx="168" cy="96" r="11"/></g>'
            . '<g class="sc-wind"><path d="M20 70h30"/><path d="M30 84h22"/></g>',
        // A clock with its hands turning, and a trail of past visits
        'history' => '<circle class="sc-paper" cx="130" cy="64" r="48"/><path d="M130 22v8M130 98v8M88 64h8M164 64h8"/><path class="sc-hour" d="M130 64V40"/><path class="sc-min" d="M130 64h28"/><circle cx="130" cy="64" r="4"/>'
            . '<g class="sc-trail"><circle cx="206" cy="30" r="5"/><circle cx="222" cy="56" r="5"/><circle cx="218" cy="86" r="5"/></g>',
        // A calendar with a day being ticked
        'reservation' => '<rect class="sc-paper" x="60" y="22" width="140" height="96" rx="10"/><path d="M60 46h140M90 14v18M170 14v18"/>'
            . '<g class="sc-days"><rect x="76" y="58" width="18" height="14" rx="3"/><rect x="104" y="58" width="18" height="14" rx="3"/><rect x="132" y="58" width="18" height="14" rx="3"/><rect x="160" y="58" width="18" height="14" rx="3"/><rect x="76" y="86" width="18" height="14" rx="3"/><rect x="104" y="86" width="18" height="14" rx="3"/></g>'
            . '<g class="sc-pick"><rect x="130" y="80" width="26" height="26" rx="6"/><path class="sc-draw" d="m136 93 5 5 10-11"/></g>',
        // Five stars lighting one after another
        'reviews' => '<g class="sc-stars">' . implode('', array_map(static fn($x) => '<g transform="translate(' . $x . ' 46)"><path d="M18 0l5.3 11 12 1.7-8.7 8.5 2 12L18 27.6 7.3 33.3l2-12L.7 12.7l12-1.7z"/></g>', [26, 70, 114, 158, 202])) . '</g>'
            . '<g class="sc-lines"><path d="M80 104h100"/></g>',
        // The gate barrier going up and down
        'guard' => '<rect class="sc-paper" x="40" y="58" width="30" height="58" rx="5"/><circle cx="55" cy="66" r="6" class="sc-dot"/><g class="sc-arm"><rect x="56" y="62" width="170" height="10" rx="5"/><path d="M90 62v10M124 62v10M158 62v10M192 62v10"/></g><path d="M20 116h220"/>',
        // A receipt printing out
        'receipt' => '<rect class="sc-paper" x="70" y="20" width="120" height="26" rx="8"/><g class="sc-slip"><path d="M86 40v70l8-6 8 6 8-6 8 6 8-6 8 6 8-6 8 6 8-6 8 6V40"/><path d="M100 58h60M100 72h44M100 86h52"/></g>',
        // A page with a pen writing on it
        'terms' => '<rect class="sc-paper" x="60" y="14" width="120" height="106" rx="8"/><g class="sc-type"><path d="M78 38h84"/><path d="M78 54h76"/><path d="M78 70h84"/><path d="M78 86h50"/></g><g class="sc-pen"><path d="m168 74 34-34 10 10-34 34-14 4z"/></g>',
        // A parking sign with a soft glow
        default => '<g class="sc-sign"><rect x="96" y="20" width="68" height="68" rx="14"/><path d="M118 74V34h16a13 13 0 0 1 0 26h-16"/><path d="M130 88v30"/></g><circle class="sc-ring" cx="130" cy="54" r="30"/>',
    };
    return '<svg viewBox="0 0 260 130" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">' . $svg . '</svg>';
}

/**
 * Filter tabs over a list (All / Pending / Approved...): a bar of pills with an icon, an optional count and a status dot,
 * and a highlight that slides to the chosen tab. $tabs: list of ['label', 'url', 'active' => bool, 'icon' => ?, 'count' => ?int, 'tone' => ?green|amber|red|grey].
 */
function tab_nav(array $tabs, string $label): string {
    $html = '<nav class="seg-tabs" aria-label="' . e($label) . '" data-seg-tabs><span class="seg-glider" aria-hidden="true"></span>';
    foreach ($tabs as $t) {
        $on = !empty($t['active']);
        $html .= '<a class="seg-tab' . ($on ? ' is-active' : '') . '" href="' . e($t['url']) . '"' . ($on ? ' aria-current="page"' : '') . '>'
            . (!empty($t['tone']) && ($t['count'] ?? 0) > 0 ? '<i class="seg-dot tone-' . e($t['tone']) . '" aria-hidden="true"></i>' : '')
            . (!empty($t['icon']) ? '<span class="seg-ico">' . icon($t['icon'], 16) . '</span>' : '')
            . '<span class="seg-label">' . e($t['label']) . '</span>'
            . (isset($t['count']) ? '<b class="seg-count' . (!empty($t['tone']) && $t['count'] > 0 ? ' tone-' . e($t['tone']) : '') . '">' . (int)$t['count'] . '</b>' : '')
            . '</a>';
    }
    return $html . '</nav>';
}

function empty_state(string $title, string $text = '', string $action = ''): string {
    return '<div class="empty"><b>' . e($title) . '</b>' . ($text !== '' ? '<p>' . e($text) . '</p>' : '') . $action . '</div>';
}

function rating(?float $value, int $count): string {
    return $value === null ? '<span class="muted">No reviews yet</span>'
        : '<span class="rating" title="' . $value . ' of 5">★ ' . number_format($value, 1) . ' <span class="muted">(' . $count . ')</span></span>';
}

function stars(int $n): string {
    return '<span class="stars" role="img" aria-label="' . $n . ' of 5 stars">' . str_repeat('★', $n) . '<i>' . str_repeat('★', 5 - $n) . '</i></span>';
}

/**
 * Labelled form control with its error. $opts: type, required, hint, attrs, options (select), rows (textarea), class,
 * fresh (ignore the answers and errors sent back: they belong to another form on the page with a field of this name).
 */
function field(string $name, string $label, mixed $value = '', array $opts = []): string {
    $fresh = !empty($opts['fresh']);
    $error = $fresh ? null : form_error($name);
    $type = $opts['type'] ?? 'text';
    $isPassword = $type === 'password';
    if (!$isPassword && $type !== 'file' && !$fresh) {
        $value = old($name, $value);
    }
    $id = 'f-' . preg_replace('/\W/', '-', $name) . ($opts['id'] ?? '');
    $req = !empty($opts['required']) ? ' required' : '';
    $described = $error ? ' aria-invalid="true" aria-describedby="' . $id . '-e"' : '';
    $common = 'id="' . $id . '" name="' . e($name) . '"' . $req . $described . ' ' . ($opts['attrs'] ?? '');
    if (isset($opts['options'])) {
        $control = "<select $common>";
        foreach ($opts['options'] as $k => $text) {
            $control .= '<option value="' . e($k) . '"' . ((string)$k === (string)$value ? ' selected' : '') . '>' . e($text) . '</option>';
        }
        $control .= '</select>';
    } elseif ($type === 'textarea') {
        $control = "<textarea $common rows=\"" . ($opts['rows'] ?? 4) . '">' . e($value) . '</textarea>';
    } else {
        $control = '<input type="' . $type . '" ' . $common . ($isPassword || $type === 'file' ? '' : ' value="' . e($value) . '"') . '>';
    }
    return '<div class="field ' . e($opts['class'] ?? '') . ($error ? ' has-error' : '') . '"><label for="' . $id . '">' . e($label)
        . ($req ? '<span class="req" aria-hidden="true">*</span>' : (isset($opts['optional']) ? '<span class="opt">Optional</span>' : '')) . '</label>' . $control
        . ($error ? '<p class="field-error" id="' . $id . '-e">' . e($error) . '</p>' : '')
        . (!empty($opts['hint']) ? '<p class="hint">' . e($opts['hint']) . '</p>' : '') . '</div>';
}

/**
 * Attributes that make a form ask first, in the confirmation modal (see app.js).
 * $c is the message, or: text, title, ok (button label), tone ('danger', the default, or 'primary'), icon,
 * summary (label => '=literal text' or space-separated form field names, shown as a list of what will be sent).
 */
function confirm_attrs(string|array $c): string {
    $c = is_string($c) ? ['text' => $c] : $c;
    $out = ' data-confirm="' . e($c['text'] ?? '') . '"';
    foreach (['title', 'ok', 'tone', 'icon'] as $k) {
        if (!empty($c[$k])) {
            $out .= ' data-confirm-' . $k . '="' . e($c[$k]) . '"';
        }
    }
    return $out . (!empty($c['summary']) ? ' data-confirm-summary="' . e(json_encode($c['summary'], JSON_UNESCAPED_UNICODE)) . '"' : '');
}

/** Sign-out asks first, wherever its button is. */
function logout_form(string $buttonClass, string $label): string {
    return '<form method="post" action="' . e(url('logout')) . '"' . confirm_attrs(['title' => 'Sign out of ParkWise?',
        'text' => 'You will need your email and password to sign in again.', 'ok' => 'Sign Out', 'icon' => 'out']) . '>'
        . csrf_field() . '<button class="' . e($buttonClass) . '" title="Sign out">' . $label . '</button></form>';
}

/** A small POST form with one button, for single-click actions. $confirm: see confirm_attrs(). */
function action_button(string $route, array $fields, string $label, string $class = 'btn btn-sm', string|array $confirm = ''): string {
    $out = '<form method="post" action="' . e(url($route)) . '" class="inline"' . ($confirm !== '' && $confirm !== [] ? confirm_attrs($confirm) : '') . '>' . csrf_field();
    foreach ($fields as $k => $v) {
        $out .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    return $out . '<button class="' . e($class) . '">' . $label . '</button></form>';
}

/** Keeps the current filters while changing the page number. */
function pager(array $list): string {
    $count = number_format($list['total']) . ' record' . ($list['total'] === 1 ? '' : 's');
    if ($list['pages'] <= 1) {
        return '<p class="pager muted">' . $count . '</p>';
    }
    $params = array_filter($_GET, 'is_string');
    unset($params['r'], $params['p']);
    $page = $list['page'];
    $pages = $list['pages'];
    $href = static fn(int $p): string => e(url(CURRENT_ROUTE, $params + ['p' => $p]));
    $step = static fn(int $p, string $text, string $label, bool $on): string => $on
        ? '<a class="pg-btn pg-step" href="' . $href($p) . '" aria-label="' . $label . '">' . $text . '</a>'
        : '<span class="pg-btn pg-step is-disabled" aria-hidden="true">' . $text . '</span>';
    // Page numbers: the first, the last and two either side of the current one; gaps become "…"
    $nums = '';
    $last = 0;
    for ($p = 1; $p <= $pages; $p++) {
        if ($p !== 1 && $p !== $pages && abs($p - $page) > 2) {
            continue;
        }
        if ($last && $p - $last > 1) {
            $nums .= '<span class="pg-gap" aria-hidden="true">…</span>';
        }
        $nums .= $p === $page
            ? '<span class="pg-btn is-on" aria-current="page">' . $p . '</span>'
            : '<a class="pg-btn" href="' . $href($p) . '" aria-label="Page ' . $p . '">' . $p . '</a>';
        $last = $p;
    }
    return '<nav class="pager" aria-label="Pages"><span class="pg-info">Page ' . $page . ' of ' . $pages . ' · ' . $count . '</span>'
        . '<span class="pg-nums">' . $step($page - 1, icon('back', 14), 'Previous page', $page > 1) . $nums
        . $step($page + 1, icon('back', 14), 'Next page', $page < $pages) . '</span></nav>';
}

/**
 * Column chart with hover details. The table next to it carries the exact values.
 * @param array<string,array> $rows label => values
 * @param array<string,array{0:string,1:string}> $series key => [name, css class]
 */
function column_chart(array $rows, array $series, callable $format, string $caption): string {
    $max = 0.0;
    foreach ($rows as $r) {
        foreach ($series as $k => $_) {
            $max = max($max, (float)$r[$k]);
        }
    }
    if ($max <= 0) {
        return empty_state('No data for this period');
    }
    // Round the axis top up to a clean number.
    $mag = 10 ** floor(log10($max));
    $top = $max;
    foreach ([1, 2, 3, 4, 5, 6, 8, 10] as $m) {
        if ($m * $mag >= $max) {
            $top = $m * $mag;
            break;
        }
    }
    if ($top < 10 && (int)$top % 2) {
        $top = (int)$top + 1; // whole number at the middle gridline
    }
    $n = count($rows);
    $step = max(1, (int)ceil($n / 8));
    $legend = '';
    if (count($series) > 1) {
        foreach ($series as [$name, $cls]) {
            $legend .= '<span><i class="' . e($cls) . '"></i>' . e($name) . '</span>';
        }
        $legend = '<div class="chart-legend">' . $legend . '</div>';
    }
    $out = '<figure class="chart">' . $legend . '<div class="chart-plot" role="img" aria-label="' . e($caption) . '">'
        . '<div class="chart-axis"><span>' . e($format($top)) . '</span><span>' . e($format($top / 2)) . '</span><span>' . e($format(0)) . '</span></div><div class="chart-cols">';
    $i = 0;
    foreach ($rows as $label => $r) {
        $bars = '';
        $tips = [];
        foreach ($series as $k => [$name, $cls]) {
            $bars .= '<i class="' . e($cls) . '" style="height:' . round((float)$r[$k] / $top * 100, 2) . '%"></i>';
            $tips[] = $name . ': ' . $format((float)$r[$k]);
        }
        $d = date('M j', strtotime((string)$label));
        $edge = $i < $n / 4 ? ' tip-left' : ($i > $n * 3 / 4 ? ' tip-right' : '');
        $out .= '<div class="chart-col' . $edge . '" tabindex="0" data-tip="' . e("$d\n" . implode("\n", $tips)) . '"><div class="chart-bars">' . $bars . '</div><span>' . ($i % $step === 0 ? e($d) : '') . '</span></div>';
        $i++;
    }
    return $out . '</div></div><figcaption class="sr-only">' . e($caption) . '</figcaption></figure>';
}

function directions_url(array $lot): string {
    $dest = $lot['has_location'] ? $lot['latitude'] . ',' . $lot['longitude'] : $lot['name'] . ', ' . $lot['address'];
    return 'https://www.google.com/maps/dir/?' . http_build_query(['api' => 1, 'destination' => $dest]);
}

/**
 * Sidebar groups for a role: [heading, items]. Each item: route, label, icon, params, badge, active.
 * Counts are small indexed queries, so the menu can show what needs attention.
 */
function navigation(string $role): array {
    $uid = uid();
    $item = static fn(string $route, string $label, string $icon, array $params = [], int $badge = 0): array
        => compact('route', 'label', 'icon', 'params', 'badge');
    $groups = match ($role) {
        'customer' => [
            ['Overview', [$item('customer/dashboard', 'Dashboard', 'grid')]],
            ['Discover', [$item('find', 'Find Parking', 'search'), $item('customer/reservations', 'My Reservations', 'calendar', [],
                (int)db_value("SELECT COUNT(*) FROM reservations WHERE user_id = ? AND status = 'Pending'", [$uid]))]],
            // Parking History is the right side of My Vehicles.
            ['My activity', [$item('customer/vehicles', 'My Vehicles', 'car'), $item('customer/reviews', 'Reviews and Rates', 'star')]],
            // An owner opens My Businesses, which switches the account to owner mode; others can apply.
            ['For owners', [in_array('owner', current_user()['roles'], true) ? $item('owner/enter', 'My Businesses', 'building') : $item('apply', 'Become an Owner', 'building')]],
            ['Account', [$item('settings', 'Settings', 'sliders')]],
        ],
        'applicant' => [
            ['Owner application', [$item('apply', 'My Application', 'file')]],
            ['Account', [$item('settings', 'Settings', 'sliders')]],
        ],
        'owner' => [
            ['Overview', [$item('owner/businesses', 'Dashboard', 'grid')]],
            // Each business opens into its own pages (Overview, Statistics, Transactions...), so its page needs no tab strip.
            ['My businesses', array_map(static fn(array $l) => $item('owner/business', $l['name'], 'building', ['id' => (int)$l['id']]) + ['children' => array_map(
                static fn(string $tab, array $page) => $item('owner/business', $page[0], $page[1], ['id' => (int)$l['id'], 'tab' => $tab]), array_keys(OWNER_TABS), OWNER_TABS)],
                db_all('SELECT id, name FROM parking_lots WHERE owner_id = ? AND removed_at IS NULL ORDER BY name LIMIT 8', [$uid]))],
            ['Account', [$item('settings', 'Settings', 'sliders')]],
        ],
        'guard' => [
            ['Parking terminal', [$item('guard/dashboard', 'Vehicle Entry', 'in'), $item('guard/dashboard', 'Vehicle Exit', 'out', ['mode' => 'exit']),
                $item('guard/records', 'Vehicle Records', 'list')]],
        ],
        'superadmin' => [
            ['Overview', [$item('admin/dashboard', 'Overview', 'grid')]],
            ['Approvals', [
                $item('admin/applications', 'Owner Applications', 'file', [], (int)db_value("SELECT COUNT(*) FROM owner_applications WHERE status = 'Pending'")),
                $item('admin/businesses', 'Businesses', 'building', [], (int)db_value("SELECT COUNT(*) FROM parking_lots WHERE approval_status = 'Pending' AND removed_at IS NULL")),
                $item('admin/names', 'Change Requests', 'sliders', [], (int)db_value("SELECT COUNT(*) FROM name_change_requests WHERE status = 'Pending'")
                    + (int)db_value("SELECT COUNT(*) FROM lot_change_requests WHERE status = 'Pending'")),
                $item('admin/reports', 'Information Reports', 'flag', [], (int)db_value("SELECT COUNT(*) FROM lot_reports WHERE status = 'Open'"))]],
            ['Platform', [$item('admin/accounts', 'Accounts', 'users', [], (int)db_value("SELECT COUNT(*) FROM users WHERE id_status = 'pending'")), $item('admin/vehicles', 'Vehicles', 'car', [], (int)db_value("SELECT COUNT(*) FROM vehicles WHERE status = 'pending'")), $item('admin/monitoring', 'Monitoring', 'chart')]],
            ['Account', [$item('settings', 'Settings', 'sliders')]],
        ],
    };
    // The most specific matching entry is highlighted: route and all its parameters must match.
    $current = CURRENT_ROUTE;
    $best = null;
    $bestScore = -1;
    foreach ($groups as $g => [, $items]) {
        foreach ($items as $i => $it) {
            $route = $it['route'] === $current ? $current : null;
            if ($route === null && nav_parent($current) !== $it['route']) {
                continue;
            }
            $matches = true;
            foreach ($it['params'] as $k => $v) {
                $matches = $matches && (string)($_GET[$k] ?? '') === (string)$v;
            }
            $score = ($route !== null ? 10 : 0) + count($it['params']);
            if ($matches && $score > $bestScore) {
                [$best, $bestScore] = [[$g, $i], $score];
            }
        }
    }
    foreach ($groups as $g => [, $items]) {
        foreach ($items as $i => $it) {
            $groups[$g][1][$i]['active'] = $best === [$g, $i];
            // A business's pages: the one on screen is highlighted and its business stays open.
            if (!empty($it['children'])) {
                $here = $current === 'owner/business' && (string)($_GET['id'] ?? '') === (string)$it['params']['id'];
                $tab = OWNER_TAB_ALIASES[$_GET['tab'] ?? ''] ?? ($_GET['tab'] ?? 'overview');
                $tab = isset(OWNER_TABS[$tab]) ? $tab : 'overview';
                foreach ($it['children'] as $c => $child) {
                    $groups[$g][1][$i]['children'][$c]['active'] = $here && $child['params']['tab'] === $tab;
                }
                $groups[$g][1][$i]['open'] = $here;
            }
        }
    }
    return $groups;
}

/** Which menu entry is highlighted for pages that are not in the menu themselves. */
function nav_parent(string $route): string {
    return ['owner/business' => 'owner/businesses', 'admin/business' => 'admin/businesses', 'admin/account' => 'admin/accounts',
        'admin/application' => 'admin/applications', 'customer/reservation' => 'customer/reservations', 'reserve' => 'customer/reservations',
        'customer/history' => 'customer/vehicles',
        'lot' => 'find'][$route] ?? $route;
}

/** "Verified" mark for businesses approved by the Super Admin. */
function verified_badge(array $lot): string {
    return !empty($lot['verified']) ? '<span class="verified" title="Documents and details checked by ParkWise">' . icon('verified', 15) . 'Verified</span>' : '';
}

/** Small amenity icons for cards; the rest is summarised as "+n". */
function amenity_icons(array $lot, int $max = 4): string {
    if (!$lot['amenities']) {
        return '';
    }
    $names = amenities();
    $out = '<ul class="amenity-icons" aria-label="Amenities">';
    foreach (array_slice($lot['amenities'], 0, $max) as $code) {
        $out .= '<li title="' . e($names[$code] ?? $code) . '">' . icon(amenity_icon($code), 15) . '<span class="sr-only">' . e($names[$code] ?? $code) . '</span></li>';
    }
    $more = count($lot['amenities']) - $max;
    return $out . ($more > 0 ? '<li class="more" title="' . e(implode(', ', array_map(static fn($c) => $names[$c] ?? $c, array_slice($lot['amenities'], $max)))) . '">+' . $more . '</li>' : '') . '</ul>';
}

/** Star rating picker: five radio buttons styled as stars. Works without JavaScript. $idPrefix keeps ids unique when two forms share a page. */
function star_input(string $name, int $value, string $legend = 'Rating', int $size = 28, bool $required = true, string $idPrefix = ''): string {
    $out = '<fieldset class="star-input' . ($size < 28 ? ' star-input-sm' : '') . '"><legend class="sr-only">' . e($legend) . '</legend>';
    foreach ([5, 4, 3, 2, 1] as $n) {
        $out .= '<input type="radio" id="' . e("$idPrefix$name-$n") . '" name="' . e($name) . '" value="' . $n . '"' . ($n === $value ? ' checked' : '') . ($required ? ' required' : '') . '>'
            . '<label for="' . e("$idPrefix$name-$n") . '" title="' . $n . ' of 5">' . icon('star', $size) . '<span class="sr-only">' . $n . ' of 5</span></label>';
    }
    return $out . '</fieldset>';
}

/** A review's category scores, e.g. "Rates 4 · Security 5". Empty when none were given. */
function review_scores(array $review): string {
    $parts = [];
    foreach (REVIEW_CATEGORIES as $key => $label) {
        if (($review["rating_$key"] ?? null) !== null) {
            $parts[] = '<li>' . e($label) . ' <b>' . (int)$review["rating_$key"] . '</b><span class="sr-only"> of 5</span></li>';
        }
    }
    return $parts ? '<ul class="review-scores" aria-label="Scores">' . implode('', $parts) . '</ul>' : '';
}
