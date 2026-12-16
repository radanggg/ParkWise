<?php
declare(strict_types=1);

/** Parking businesses ("lots" in the database). Occupancy is always derived from active sessions. */

const WEEK_DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const MAX_LOT_IMAGES = 6;
const LOT_TYPES = ['Parking Lot', 'Parking Building', 'Basement', 'Street Parking'];
/** Vehicle types a business can accept, each with its own capacity and rates (table lot_rates). */
const VEHICLE_CLASSES = ['Car', 'Motorcycle'];
const VEHICLE_PLURALS = ['Car' => 'Cars', 'Motorcycle' => 'Motorcycles'];
const VEHICLE_ICONS = ['Car' => 'car', 'Motorcycle' => 'moto'];
/** A business is public when it is approved and its owner's account is in good standing. */
/**
 * The pages of one business for its owner: key => [label, icon]. They are listed under the business in the sidebar
 * (see navigation()), so the business page itself has no tab strip.
 */
const OWNER_TABS = ['overview' => ['Overview', 'grid'], 'statistics' => ['Statistics', 'chart'], 'transactions' => ['Transactions', 'list'],
    'reservations' => ['Reservations', 'calendar'], 'guards' => ['Guards', 'shield'], 'reviews' => ['Reviews', 'star'], 'settings' => ['Settings', 'sliders']];
/** Former page names. Old links keep working; Documents is a section of Settings now. */
const OWNER_TAB_ALIASES = ['history' => 'statistics', 'revenue' => 'statistics', 'reports' => 'statistics', 'documents' => 'settings'];
/** Sections of a business's Settings: key => [label, icon, what it holds]. */
const SETTINGS_SECTIONS = ['general' => ['Business Information', 'building', 'Name, location, entrances, slots, rates, reservations and hours'],
    'contact' => ['Contact and Amenities', 'phone', 'The number drivers call and what the business offers'],
    'photos' => ['Photos', 'eye', 'What drivers see on the map and the business page'],
    'documents' => ['Documents and Privacy', 'lock', 'Business permits, and who can open them']];

const LOT_PUBLIC = "l.approval_status = 'Approved' AND l.removed_at IS NULL AND u.status IN ('Active','Warned')";

/** @return array[] hydrated lots */
function find_lots(string $where = '1=1', array $params = [], string $order = 'l.name'): array {
    $rows = db_all(
        "SELECT l.*, a.name AS area, a.city, u.full_name AS owner_name, u.status AS owner_status,
            (SELECT COUNT(*) FROM parking_sessions s WHERE s.lot_id = l.id AND s.status = 'Active') AS occupied,
            (SELECT COALESCE(SUM(r.capacity), 0) FROM lot_rates r WHERE r.lot_id = l.id) AS total_spaces,
            (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.lot_id = l.id) AS rating,
            (SELECT COUNT(*) FROM reviews r WHERE r.lot_id = l.id) AS review_count,
            (SELECT i.path FROM lot_images i WHERE i.lot_id = l.id ORDER BY i.is_cover DESC, i.id LIMIT 1) AS cover,
            (SELECT GROUP_CONCAT(am.code ORDER BY am.sort_order) FROM lot_amenities la JOIN amenities am ON am.id = la.amenity_id WHERE la.lot_id = l.id) AS amenity_codes,
            (SELECT MAX(GREATEST(s.time_in, COALESCE(s.time_out, s.time_in))) FROM parking_sessions s WHERE s.lot_id = l.id) AS last_activity_at
         FROM parking_lots l JOIN users u ON u.id = l.owner_id JOIN areas a ON a.id = l.area_id
         WHERE $where ORDER BY $order",
        $params
    );
    $ids = array_map('intval', array_column($rows, 'id'));
    $rates = lot_rate_rows($ids);
    // Attended: a guard is on duty there now, so the live counts are being kept up to date
    $attended = array_flip(array_map('intval', array_column(guards_on_duty($ids), 'lot_id')));
    return array_map(static fn(array $l) => hydrate_lot($l, $rates[(int)$l['id']] ?? []) + ['attended' => isset($attended[(int)$l['id']])], $rows);
}

/** Rate rows with their live occupancy and reserved spaces, keyed by lot id, then vehicle type (cars first). */
function lot_rate_rows(array $lotIds): array {
    if (!$lotIds) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($lotIds), '?'));
    $out = [];
    foreach (db_all("SELECT r.*, (SELECT COUNT(*) FROM parking_sessions s WHERE s.lot_id = r.lot_id AND s.status = 'Active' AND s.vehicle_type = r.vehicle_type) AS occupied,
                (SELECT COUNT(*) FROM reservations v WHERE v.lot_id = r.lot_id AND v.vehicle_type = r.vehicle_type AND " . reservation_holds_sql() . ") AS reserved
            FROM lot_rates r WHERE r.lot_id IN ($marks) ORDER BY r.lot_id, r.vehicle_type", $lotIds) as $r) {
        $out[(int)$r['lot_id']][$r['vehicle_type']] = $r;
    }
    return $out;
}

function find_lot(int $id): ?array {
    return find_lots('l.id = ?', [$id])[0] ?? null;
}

function find_public_lot(int $id): ?array {
    return find_lots('l.id = ? AND ' . LOT_PUBLIC, [$id])[0] ?? null;
}

/** The lot if this owner owns it, otherwise 404 (so other owners' IDs are not revealed). */
function owned_lot(int $id, int $ownerId): array {
    return find_lots('l.id = ? AND l.owner_id = ? AND l.removed_at IS NULL', [$id, $ownerId])[0]
        ?? throw new HttpError(404, 'This parking business does not exist or is not part of your account.');
}

function hydrate_lot(array $l, array $rateRows = []): array {
    foreach (['id', 'owner_id', 'area_id', 'total_spaces', 'occupied', 'grace_minutes', 'review_count', 'reservation_grace'] as $k) {
        $l[$k] = (int)$l[$k];
    }
    // Each vehicle type has its own spaces: a full car area never borrows motorcycle spaces.
    // Spaces held for arriving reservations are not available to walk-ins.
    $l['rates'] = [];
    foreach ($rateRows as $type => $r) {
        $cap = (int)$r['capacity'];
        $occ = (int)$r['occupied'];
        $res = min((int)$r['reserved'], max(0, $cap - $occ));
        $rate = ['vehicle_type' => $type, 'capacity' => $cap, 'occupied' => $occ, 'reserved' => $res, 'available' => max(0, $cap - $occ - $res),
            'initial_fee' => $r['initial_fee'], 'initial_hours' => (int)$r['initial_hours'], 'hourly_rate' => $r['hourly_rate'],
            'daily_max' => $r['daily_max'], 'grace_minutes' => $l['grace_minutes'], 'reserve_slots' => min($cap, (int)$r['reserve_slots'])];
        $rate['pct'] = $cap > 0 ? (int)round(min(100, ($occ + $res) / $cap * 100)) : 0;
        [$rate['vacancy'], $rate['vacancy_tone']] = vacancy_of($rate['available'], $cap);
        $l['rates'][$type] = $rate;
    }
    $l['vehicles'] = array_keys($l['rates']);
    $l['entrance_list'] = lot_entrances($l);
    $l['reserve_slots'] = array_sum(array_column($l['rates'], 'reserve_slots'));
    $l['available'] = array_sum(array_column($l['rates'], 'available'));
    $l['reserved'] = array_sum(array_column($l['rates'], 'reserved'));
    $l['pct'] = $l['total_spaces'] > 0 ? (int)round(min(100, ($l['occupied'] + $l['reserved']) / $l['total_spaces'] * 100)) : 0;
    $l['rating'] = $l['rating'] !== null ? (float)$l['rating'] : null;
    $l['has_location'] = $l['latitude'] !== null && $l['longitude'] !== null;
    $l['image'] = lot_image_url($l['cover'] ?? null);
    $l['amenities'] = $l['amenity_codes'] ? explode(',', $l['amenity_codes']) : [];
    // Street parking is open to the sky: an older "Covered Parking" tick is not shown
    if ($l['lot_type'] === 'Street Parking') {
        $l['amenities'] = array_values(array_diff($l['amenities'], ['covered']));
    }
    $l['verified'] = $l['approval_status'] === 'Approved';
    [$l['state'], $l['state_tone']] = lot_state($l);
    [$l['vacancy'], $l['vacancy_tone']] = lot_vacancy($l);
    return $l;
}

function lot_image_url(?string $path): string {
    if (!$path) {
        return 'assets/img/lot-placeholder.svg';
    }
    return preg_match('#^https://#', $path) ? $path : 'uploads/lots/' . rawurlencode($path);
}

/** Operating status: [label, tone]. */
function lot_state(array $l): array {
    if (!empty($l['removed_at'])) {
        return ['Removed', 'red'];
    }
    if ($l['approval_status'] !== 'Approved') {
        return [['Pending' => 'Pending approval', 'Rejected' => 'Rejected', 'Suspended' => 'Suspended'][$l['approval_status']],
            $l['approval_status'] === 'Pending' ? 'amber' : 'red'];
    }
    if (!in_array($l['owner_status'] ?? 'Active', LOGIN_ALLOWED, true)) {
        return ['Unavailable', 'red'];
    }
    if ($l['is_closed']) {
        return ['Temporarily closed', 'grey'];
    }
    return is_open_at($l, time()) ? ['Open', 'green'] : ['Closed now', 'grey'];
}

/** Space availability: [label, tone]. */
function lot_vacancy(array $l): array {
    return vacancy_of($l['available'], $l['total_spaces']);
}

function vacancy_of(int $available, int $total): array {
    if ($available === 0) {
        return ['Full', 'red'];
    }
    $free = $available / max(1, $total);
    return match (true) {
        $free < 0.1 => ['Almost full', 'red'],
        $free < 0.3 => ['Limited', 'amber'],
        default => ['Available', 'green'],
    };
}

/** Handles schedules that run past midnight, e.g. 6:00 PM to 2:00 AM. */
function is_open_at(array $l, int $ts): bool {
    $days = explode(',', $l['open_days']);
    $today = date('D', $ts);
    if ($l['is_24h']) {
        return in_array($today, $days, true);
    }
    if (!$l['opens_at'] || !$l['closes_at']) {
        return false;
    }
    $now = date('H:i:s', $ts);
    if ($l['opens_at'] < $l['closes_at']) {
        return in_array($today, $days, true) && $now >= $l['opens_at'] && $now < $l['closes_at'];
    }
    $yesterday = date('D', strtotime('-1 day', $ts));
    return (in_array($today, $days, true) && $now >= $l['opens_at'])
        || (in_array($yesterday, $days, true) && $now < $l['closes_at']);
}

function hours_label(array $l): string {
    $days = explode(',', $l['open_days']);
    $d = count($days) === 7 ? 'Daily' : (implode(',', $days) === 'Mon,Tue,Wed,Thu,Fri' ? 'Mon–Fri' : implode(', ', $days));
    if ($l['is_24h']) {
        return count($days) === 7 ? 'Open 24/7' : $d . ', 24 hours';
    }
    return $d . ', ' . date('g:i A', strtotime((string)$l['opens_at'])) . ' – ' . date('g:i A', strtotime((string)$l['closes_at']));
}

/**
 * Why a guard shift falls outside the business hours, or null when it fits: days the business is closed, or times
 * before it opens or after it closes (schedules past midnight included). Owners are warned, not stopped.
 */
function shift_hours_warning(array $lot, array $shift): ?string {
    $parts = [];
    if ($closed = array_values(array_diff($shift['days'], explode(',', (string)$lot['open_days'])))) {
        $parts[] = 'the business is closed on ' . implode(', ', $closed);
    }
    if (!$lot['is_24h'] && $lot['opens_at'] && $lot['closes_at']) {
        $min = static fn(string $t): int => (int)substr($t, 0, 2) * 60 + (int)substr($t, 3, 2);
        [$o, $c] = [$min((string)$lot['opens_at']), $min((string)$lot['closes_at'])];
        $c += $c <= $o ? 1440 : 0;
        [$s, $e] = [$min($shift['start']), $min($shift['end'])];
        $e += $e <= $s ? 1440 : 0;
        if (!($s >= $o && $e <= $c) && !($s + 1440 >= $o && $e + 1440 <= $c)) {
            $parts[] = 'part of the shift is outside the opening hours (' . date('g:i A', strtotime((string)$lot['opens_at'])) . ' – ' . date('g:i A', strtotime((string)$lot['closes_at'])) . ')';
        }
    }
    return $parts ? 'Check the shift: ' . implode(', and ', $parts) . '.' : null;
}

/** Barangays: id => name. */
function areas(): array {
    static $areas = null;
    return $areas ??= array_column(db_all('SELECT id, name FROM areas ORDER BY name'), 'name', 'id');
}

/**
 * Where each barangay is (its OpenStreetMap place point, from the landing page's map data), so the location picker
 * can fly to the barangay the owner chooses. @return array area id => [lat, lng]
 */
function area_points(): array {
    static $points = null;
    if ($points === null) {
        $map = require ROOT_DIR . '/src/data/zamboanga_map.php';
        $p = $map['project'];
        $points = [];
        foreach (areas() as $id => $name) {
            if (isset($map['barangays'][$name])) {
                [$x, $y] = $map['barangays'][$name];
                $points[$id] = [round($p['max_lat'] - ($y - $p['pad']) / $p['scale'], 6), round($p['min_lon'] + ($x - $p['pad']) / ($p['k'] * $p['scale']), 6)];
            }
        }
    }
    return $points;
}

/** The area a business pin must fall in: Zamboanga City with some margin. */
const CITY_BOUNDS = ['lat' => [6.80, 7.60], 'lng' => [121.70, 122.40]];

/** Barangays with at least one public business: [id, name, lots], busiest first. */
function public_areas(): array {
    return db_all('SELECT a.id, a.name, COUNT(*) AS lots FROM parking_lots l JOIN users u ON u.id = l.owner_id JOIN areas a ON a.id = l.area_id
        WHERE ' . LOT_PUBLIC . ' GROUP BY a.id, a.name ORDER BY lots DESC, a.name');
}

/** Amenity checklist: code => name, in display order. */
function amenities(): array {
    static $list = null;
    return $list ??= array_column(db_all('SELECT code, name FROM amenities ORDER BY sort_order, name'), 'name', 'code');
}

const AMENITY_ICONS = ['covered' => 'roof', 'cctv' => 'cctv', 'security' => 'shield', 'well_lit' => 'bulb', 'pwd' => 'accessible',
    'restroom' => 'restroom', 'ev' => 'bolt'];

function amenity_icon(string $code): string {
    return AMENITY_ICONS[$code] ?? 'check';
}

/** The rates for one vehicle type, or the business's first type (cars when accepted). */
function lot_rate(array $lot, ?string $type = null): ?array {
    if ($type !== null) {
        return $lot['rates'][$type] ?? null;
    }
    return $lot['rates'] ? reset($lot['rates']) : null;
}

function lot_rate_label(array $lot, ?string $type = null): string {
    $r = lot_rate($lot, $type);
    return $r ? rate_short($r) : 'Rates not set';
}

/** "1 car", "12 motorcycles". */
function vehicle_count(int $n, string $type): string {
    return $n . ' ' . strtolower($n === 1 ? $type : VEHICLE_PLURALS[$type]);
}

/** Saves the accepted vehicle types with their capacity and rates; types not given are removed. */
function set_lot_rates(int $lotId, array $rates): void {
    $types = array_keys($rates);
    $keep = $types ? ' AND vehicle_type NOT IN (' . implode(',', array_fill(0, count($types), '?')) . ')' : '';
    db_run("DELETE FROM lot_rates WHERE lot_id = ?$keep", [$lotId, ...$types]);
    foreach ($rates as $type => $r) {
        db_run('INSERT INTO lot_rates (lot_id, vehicle_type, capacity, initial_fee, initial_hours, hourly_rate, daily_max, reserve_slots) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE capacity = VALUES(capacity), initial_fee = VALUES(initial_fee), initial_hours = VALUES(initial_hours),
                hourly_rate = VALUES(hourly_rate), daily_max = VALUES(daily_max), reserve_slots = VALUES(reserve_slots)',
            [$lotId, $type, $r['capacity'], $r['initial_fee'], $r['initial_hours'], $r['hourly_rate'], $r['daily_max'], min((int)($r['reserve_slots'] ?? 0), (int)$r['capacity'])]);
    }
}

/** The editable values of a business in the shape validate_lot_input() returns. */
function lot_form_data(array $lot): array {
    $rates = [];
    foreach ($lot['rates'] as $type => $r) {
        $rates[$type] = array_intersect_key($r, array_flip(RATE_INPUTS));
    }
    return array_intersect_key($lot, array_flip(LOT_FIELDS)) + ['rates' => $rates, 'amenities' => $lot['amenities']];
}

/** Replaces a business's amenities with the given codes. */
function set_lot_amenities(int $lotId, array $codes): void {
    db_run('DELETE FROM lot_amenities WHERE lot_id = ?', [$lotId]);
    $codes = array_values(array_intersect(array_keys(amenities()), $codes));
    if ($codes) {
        $marks = implode(',', array_fill(0, count($codes), '?'));
        db_run("INSERT INTO lot_amenities (lot_id, amenity_id) SELECT ?, id FROM amenities WHERE code IN ($marks)", [$lotId, ...$codes]);
    }
}

/** The gates of a business, as listed by the owner; a guard's post is one of them. */
/** Gate and wing names an owner can tap when listing a business's entrances; any other name can be typed. */
const ENTRANCE_PRESETS = ['Main Gate', 'East Wing', 'West Wing', 'North Wing', 'South Wing', 'Front Gate', 'Back Gate', 'Basement', 'Ground Floor', 'Upper Floor'];

function lot_entrances(array $l): array {
    return array_values(array_filter(array_map('trim', explode("\n", (string)($l['entrances'] ?? ''))), 'strlen')) ?: ['Main entrance'];
}

/** Opening hours for each weekday: [day, hours, is_today]. */
function week_hours(array $l): array {
    $open = explode(',', $l['open_days']);
    $today = date('D');
    $span = $l['is_24h'] ? 'Open 24 hours'
        : date('g:i A', strtotime((string)$l['opens_at'])) . ' – ' . date('g:i A', strtotime((string)$l['closes_at']));
    $names = ['Mon' => 'Monday', 'Tue' => 'Tuesday', 'Wed' => 'Wednesday', 'Thu' => 'Thursday', 'Fri' => 'Friday', 'Sat' => 'Saturday', 'Sun' => 'Sunday'];
    return array_map(static fn($d) => [$names[$d], in_array($d, $open, true) ? $span : 'Closed', $d === $today], WEEK_DAYS);
}

/** Up to $limit other public businesses: same barangay first, then the closest. */
function nearby_lots(array $lot, int $limit = 3): array {
    $others = find_lots('l.id <> ? AND ' . LOT_PUBLIC, [$lot['id']]);
    foreach ($others as &$o) {
        $o['km'] = $lot['has_location'] && $o['has_location']
            ? distance_km((float)$lot['latitude'], (float)$lot['longitude'], (float)$o['latitude'], (float)$o['longitude']) : INF;
    }
    unset($o);
    $key = static fn(array $o) => [(int)($o['area_id'] !== $lot['area_id']), $o['km']];
    usort($others, static fn($a, $b) => $key($a) <=> $key($b));
    return array_slice($others, 0, $limit);
}

/** Two owners cannot pin their businesses on the same spot: closer than this many meters counts as the same location. */
const LOT_PIN_MIN_METERS = 25;

/**
 * Why this pin cannot be used, or null. Another owner's business (not removed, not rejected) already sits within
 * LOT_PIN_MIN_METERS. The owner's own businesses never block each other. $exceptId is the business being edited.
 */
function lot_location_error(mixed $lat, mixed $lng, int $ownerId, int $exceptId = 0): ?string {
    if (!is_numeric($lat) || !is_numeric($lng)) {
        return null;
    }
    // A box of about 100 m narrows the search; the exact distance decides.
    $box = 0.001;
    foreach (db_all("SELECT id, name, approval_status, latitude, longitude FROM parking_lots
            WHERE owner_id <> ? AND id <> ? AND removed_at IS NULL AND approval_status <> 'Rejected'
              AND latitude BETWEEN ? AND ? AND longitude BETWEEN ? AND ?",
            [$ownerId, $exceptId, $lat - $box, $lat + $box, $lng - $box, $lng + $box]) as $o) {
        if (distance_km((float)$lat, (float)$lng, (float)$o['latitude'], (float)$o['longitude']) * 1000 < LOT_PIN_MIN_METERS) {
            // A business still under review is not public, so its name is not shown.
            $who = $o['approval_status'] === 'Approved' ? $o['name'] : 'another business';
            return "This spot is already registered to $who. Move the pin to the entrance of your own business. If you run this place, report the listing to the administrator.";
        }
    }
    return null;
}

function distance_km(float $lat1, float $lng1, float $lat2, float $lng2): float {
    [$a1, $b1, $a2, $b2] = array_map('deg2rad', [$lat1, $lng1, $lat2, $lng2]);
    return 12742 * asin(sqrt(sin(($a2 - $a1) / 2) ** 2 + cos($a1) * cos($a2) * sin(($b2 - $b1) / 2) ** 2));
}

/** Rating summary: average, count and how many reviews gave each star. */
function rating_breakdown(array $reviews): array {
    $counts = array_fill_keys([5, 4, 3, 2, 1], 0);
    foreach ($reviews as $r) {
        $counts[(int)$r['rating']]++;
    }
    $n = count($reviews);
    $categories = [];
    foreach (REVIEW_CATEGORIES as $key => $label) {
        $scores = array_map('intval', array_filter(array_column($reviews, "rating_$key"), static fn($v) => $v !== null));
        $categories[$key] = ['label' => $label, 'count' => count($scores), 'average' => $scores ? round(array_sum($scores) / count($scores), 1) : null];
    }
    return ['count' => $n, 'average' => $n ? round(array_sum(array_column($reviews, 'rating')) / $n, 1) : null, 'stars' => $counts, 'categories' => $categories];
}

function lot_images(int $lotId): array {
    return db_all('SELECT * FROM lot_images WHERE lot_id = ? ORDER BY is_cover DESC, id', [$lotId]);
}

/** Public fields for map markers and live updates. */
function lot_map_data(array $l, string $detailsRoute, array $extra = []): array {
    $base = [
        'id' => $l['id'], 'name' => $l['name'], 'address' => $l['address'],
        'lat' => $l['has_location'] ? (float)$l['latitude'] : null,
        'lng' => $l['has_location'] ? (float)$l['longitude'] : null,
        'total' => $l['total_spaces'], 'occupied' => $l['occupied'], 'available' => $l['available'],
        'state' => $l['state'], 'stateTone' => $l['state_tone'],
        'vacancy' => $l['vacancy'], 'tone' => $l['state'] === 'Open' ? $l['vacancy_tone'] : $l['state_tone'],
        'rate' => lot_rate_label($l), 'url' => url($detailsRoute, ['id' => $l['id']]),
        'rating' => $l['rating'], 'reviews' => (int)$l['review_count'],
    ];
    return array_replace($base, $extra);
}

/** Validates the business form. @return array{0: array data, 1: array errors} */
function validate_lot_input(): array {
    $d = [
        'name' => input('name'), 'area_id' => (int)input('area_id'), 'lot_type' => input('lot_type'), 'address' => input('address'),
        'description' => input('description'), 'contact_phone' => input('contact_phone'),
        'amenities' => array_values(array_intersect(array_keys(amenities()), array_filter((array)($_POST['amenities'] ?? []), 'is_string'))),
        'latitude' => input('latitude'), 'longitude' => input('longitude'),
        'grace_minutes' => input('grace_minutes', '0'),
        'reservation_grace' => input('reservation_grace', '10'), 'reservation_fee' => input('reservation_fee', '0'),
        // Tapped names (East Wing, West Wing...) plus any typed under Other, separated by commas
        'entrances' => implode("\n", array_values(array_unique(array_filter(array_map('trim', isset($_POST['entrance_pick']) || isset($_POST['entrance_other'])
            ? [...array_filter((array)($_POST['entrance_pick'] ?? []), 'is_string'), ...explode(',', input('entrance_other'))]
            : explode(',', input('entrances', 'Main entrance'))), 'strlen')))),
        'is_24h' => input('is_24h') === '1' ? 1 : 0, 'opens_at' => input('opens_at'), 'closes_at' => input('closes_at'),
        'is_closed' => input('is_closed') === '1' ? 1 : 0,
        'open_days' => implode(',', array_values(array_intersect(WEEK_DAYS, array_filter((array)($_POST['open_days'] ?? []), 'is_string')))),
    ];
    $err = [];
    $len = static function (string $k, int $min, int $max, string $label) use (&$err, $d): void {
        $n = mb_strlen($d[$k]);
        if ($n < $min || $n > $max) {
            $err[$k] = $min > 0 ? "$label must be $min to $max characters." : "$label can be at most $max characters.";
        }
    };
    $len('name', 3, 150, 'Business name');
    if (!isset(areas()[$d['area_id']])) {
        $err['area_id'] = 'Select the barangay.';
    }
    if (!in_array($d['lot_type'], LOT_TYPES, true)) {
        $err['lot_type'] = 'Select the parking type.';
    }
    $len('address', 3, 255, 'Street');
    $len('description', 0, 2000, 'Description');
    // Drivers call this number; a verified business always has one
    if (!valid_contact_number($d['contact_phone'])) {
        $err['contact_phone'] = $d['contact_phone'] === '' ? 'Enter a contact number drivers can call.' : 'Enter a mobile number (0917 123 4567) or a landline with its area code (062 991 0000).';
    }
    if ($d['lot_type'] === 'Street Parking' && in_array('covered', $d['amenities'], true)) {
        $err['amenities'] = 'Street parking is not covered. Untick Covered Parking or choose another parking type.';
    }
    $int = static function (string $k, int $min, int $max, string $label) use (&$err, &$d): void {
        $v = filter_var($d[$k], FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        if ($v === false) {
            $err[$k] = "$label must be a whole number from $min to " . number_format($max) . '.';
        } else {
            $d[$k] = $v;
        }
    };
    $int('grace_minutes', 0, 120, 'No pay until');
    $int('reservation_grace', 5, 15, 'Hold after arrival');
    if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $d['reservation_fee'])) {
        $err['reservation_fee'] = 'Reservation fee must be an amount from 0 to 999,999.99.';
    }
    $gates = $d['entrances'] === '' ? [] : explode("\n", $d['entrances']);
    if (!$gates || count($gates) > 10 || mb_strlen($d['entrances']) > 255 || max(array_map('mb_strlen', $gates)) > 60) {
        $err['entrances'] = 'Choose or type 1 to 10 entrances, each up to 60 characters.';
    }
    [$d['rates'], $rateErrors] = validate_rate_input();
    $err += $rateErrors;
    // The pin on the map sets the coordinates; there are no coordinate fields to type in.
    if (!is_numeric($d['latitude']) || !is_numeric($d['longitude'])) {
        $err['latitude'] = 'Move the map so the pin sits on the entrance of the business.';
    } elseif ((float)$d['latitude'] < CITY_BOUNDS['lat'][0] || (float)$d['latitude'] > CITY_BOUNDS['lat'][1]
        || (float)$d['longitude'] < CITY_BOUNDS['lng'][0] || (float)$d['longitude'] > CITY_BOUNDS['lng'][1]) {
        $err['latitude'] = 'The pin is outside Zamboanga City. Move the map to the business.';
    }
    if ($d['open_days'] === '') {
        $err['open_days'] = 'Select at least one operating day.';
    }
    if ($d['is_24h']) {
        $d['opens_at'] = $d['closes_at'] = null;
    } else {
        $time = '/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/';
        if (!preg_match($time, $d['opens_at']) || !preg_match($time, $d['closes_at'])) {
            $err['opens_at'] = 'Enter opening and closing times.';
        } elseif (substr($d['opens_at'], 0, 5) === substr($d['closes_at'], 0, 5)) {
            $err['opens_at'] = 'Opening and closing times must differ. Use "Open 24 hours" instead.';
        }
    }
    foreach (['description', 'contact_phone'] as $k) {
        $d[$k] = $d[$k] === '' ? null : $d[$k];
    }
    return [$d, $err];
}

/**
 * Accepted vehicle types (checkboxes "vehicles[]") and their rates ("rates[Car][capacity]" and so on).
 * Error keys use the field names, so each message appears under its own field.
 * @return array{0: array type => rates, 1: array errors}
 */
function validate_rate_input(): array {
    $accepted = array_values(array_intersect(VEHICLE_CLASSES, array_filter((array)($_POST['vehicles'] ?? []), 'is_string')));
    $err = $accepted ? [] : ['vehicles' => 'Accept at least one vehicle type.'];
    $rates = [];
    foreach ($accepted as $type) {
        $in = is_array($_POST['rates'][$type] ?? null) ? $_POST['rates'][$type] : [];
        $val = static fn(string $k): string => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
        $r = [];
        foreach (['capacity' => [1, 10000, 'Capacity'], 'initial_hours' => [1, 24, 'Initial hours'], 'reserve_slots' => [0, 10000, 'Reservable slots']] as $k => [$min, $max, $label]) {
            $v = filter_var($val($k), FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
            if ($v === false) {
                $err["rates[$type][$k]"] = "$label must be a whole number from $min to " . number_format($max) . '.';
            } else {
                $r[$k] = $v;
            }
        }
        foreach (['initial_fee' => 'Initial fee', 'hourly_rate' => 'Hourly rate', 'daily_max' => 'Daily maximum'] as $k => $label) {
            $v = $val($k);
            if ($k === 'daily_max' && $v === '') {
                $r[$k] = null;
            } elseif (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $v)) {
                $err["rates[$type][$k]"] = "$label must be an amount from 0 to 999,999.99.";
            } else {
                $r[$k] = $v;
            }
        }
        if (isset($r['reserve_slots'], $r['capacity']) && $r['reserve_slots'] > $r['capacity']) {
            $err["rates[$type][reserve_slots]"] = 'Reservable slots cannot be more than the slots.';
        }
        if (isset($r['daily_max'], $r['initial_fee']) && (float)$r['daily_max'] < (float)$r['initial_fee']) {
            $err["rates[$type][daily_max]"] = 'The daily maximum cannot be lower than the initial fee.';
        }
        $rates[$type] = $r;
    }
    return [$rates, $err];
}

const RATE_INPUTS = ['capacity', 'initial_fee', 'initial_hours', 'hourly_rate', 'daily_max', 'reserve_slots'];
const LOT_FIELDS = ['name', 'area_id', 'lot_type', 'address', 'description', 'contact_phone', 'latitude', 'longitude',
    'grace_minutes', 'reservation_grace', 'reservation_fee', 'entrances', 'is_24h', 'opens_at', 'closes_at', 'open_days', 'is_closed'];

function create_lot(int $ownerId, array $d): int {
    $cols = implode(', ', LOT_FIELDS);
    $marks = implode(', ', array_fill(0, count(LOT_FIELDS), '?'));
    db_run("INSERT INTO parking_lots (owner_id, $cols) VALUES (?, $marks)",
        [$ownerId, ...array_map(static fn($f) => $d[$f], LOT_FIELDS)]);
    $id = (int)db()->lastInsertId();
    set_lot_rates($id, $d['rates']);
    set_lot_amenities($id, $d['amenities'] ?? []);
    return $id;
}

/**
 * Refuses a capacity below the vehicles of that type currently inside, and removing a type that has parked vehicles.
 * Locks the lot so no entry can slip in between.
 */
function update_lot(int $lotId, array $d): void {
    db_transaction(function () use ($lotId, $d): void {
        $wasClosed = (int)db_value('SELECT is_closed FROM parking_lots WHERE id = ? FOR UPDATE', [$lotId]);
        foreach (VEHICLE_CLASSES as $type) {
            $parked = active_count($lotId, $type);
            $plural = strtolower(VEHICLE_PLURALS[$type]);
            if ($parked > 0 && !isset($d['rates'][$type])) {
                throw new UserError(ucfirst(vehicle_count($parked, $type)) . " still parked. Record their exit before removing $plural.");
            }
            $booked = (int)db_value("SELECT COUNT(*) FROM reservations WHERE lot_id = ? AND vehicle_type = ? AND status = 'Pending'", [$lotId, $type]);
            if ($booked > 0 && !isset($d['rates'][$type])) {
                throw new UserError(ucfirst(vehicle_count($booked, $type)) . " reserved. Wait until those reservations are used or expire before removing $plural.");
            }
            if ($parked > (int)($d['rates'][$type]['capacity'] ?? PHP_INT_MAX)) {
                throw new UserError("$type capacity cannot be lower than the " . vehicle_count($parked, $type) . ' currently parked.');
            }
        }
        $set = implode(', ', array_map(static fn($f) => "$f = ?", LOT_FIELDS));
        db_run("UPDATE parking_lots SET $set WHERE id = ?", [...array_map(static fn($f) => $d[$f], LOT_FIELDS), $lotId]);
        set_lot_rates($lotId, $d['rates']);
        if (isset($d['amenities'])) {
            set_lot_amenities($lotId, $d['amenities']);
        }
        if ($d['is_closed'] && !$wasClosed) {
            cancel_lot_reservations($lotId, CLOSED_RESERVATION_NOTE);
        }
    });
}

/** Stores submitted photos. @return int number added */
function add_lot_images(int $lotId, array $files): int {
    $existing = (int)db_value('SELECT COUNT(*) FROM lot_images WHERE lot_id = ?', [$lotId]);
    if ($existing + count($files) > MAX_LOT_IMAGES) {
        throw new UserError('A business can have up to ' . MAX_LOT_IMAGES . ' photos.');
    }
    foreach ($files as $i => $file) {
        $stored = store_upload($file, PUBLIC_DIR . '/uploads/lots', IMAGE_TYPES, 5 * 1048576);
        db_run('INSERT INTO lot_images (lot_id, path, is_cover) VALUES (?, ?, ?)', [$lotId, $stored['path'], (int)($existing === 0 && $i === 0)]);
    }
    return count($files);
}

/** Combined figures for one owner. Every figure is its own query over one table, so nothing is double-counted. */
function owner_totals(int $ownerId): array {
    $mine = 'SELECT id FROM parking_lots WHERE owner_id = ? AND removed_at IS NULL';
    $one = static fn(string $sql) => db_value($sql, [$ownerId]);
    $capacity = (int)$one("SELECT COALESCE(SUM(r.capacity), 0) FROM lot_rates r WHERE r.lot_id IN ($mine)");
    $occupied = (int)$one("SELECT COUNT(*) FROM parking_sessions WHERE status = 'Active' AND lot_id IN ($mine)");
    $byType = array_column(db_all("SELECT vehicle_type, SUM(capacity) n FROM lot_rates WHERE lot_id IN ($mine) GROUP BY vehicle_type", [$ownerId]), 'n', 'vehicle_type');
    $docs = db_one("SELECT COUNT(*) AS uploaded, COALESCE(SUM(d.status = 'rejected'), 0) AS rejected, COALESCE(SUM(d.status = 'pending'), 0) AS pending
        FROM lot_documents d WHERE d.lot_id IN ($mine)", [$ownerId]);
    $businesses = (int)$one('SELECT COUNT(*) FROM parking_lots WHERE owner_id = ? AND removed_at IS NULL');
    return [
        'businesses' => $businesses,
        'approved' => (int)$one("SELECT COUNT(*) FROM parking_lots WHERE owner_id = ? AND removed_at IS NULL AND approval_status = 'Approved'"),
        'pending' => (int)$one("SELECT COUNT(*) FROM parking_lots WHERE owner_id = ? AND removed_at IS NULL AND approval_status = 'Pending'"),
        'capacity_by_type' => array_map('intval', $byType),
        // On duty now: signed in at the gate and inside the shift (guards_on_duty()). A guard counts once.
        'guards' => count(array_unique(array_column(guards_on_duty(array_column(db_all($mine, [$ownerId]), 'id')), 'guard_id'))),
        'guard_jobs' => (int)$one("SELECT COUNT(*) FROM guard_assignments WHERE status = 'Active' AND lot_id IN ($mine)"),
        'docs_to_fix' => $businesses * count(LOT_DOCUMENTS) - (int)$docs['uploaded'] + (int)$docs['rejected'],
        'docs_pending' => (int)$docs['pending'],
        'capacity' => $capacity,
        'occupied' => $occupied,
        'available' => max(0, $capacity - $occupied),
        'entries_today' => (int)$one("SELECT COUNT(*) FROM parking_sessions WHERE status <> 'Voided' AND time_in >= CURDATE() AND lot_id IN ($mine)"),
        'exits_today' => (int)$one("SELECT COUNT(*) FROM parking_sessions WHERE status = 'Completed' AND time_out >= CURDATE() AND lot_id IN ($mine)"),
        'fees_today' => (float)$one("SELECT COALESCE(SUM(total_amount), 0) FROM parking_sessions WHERE status = 'Completed' AND time_out >= CURDATE() AND lot_id IN ($mine)"),
        'fees_month' => (float)$one("SELECT COALESCE(SUM(total_amount), 0) FROM parking_sessions WHERE status = 'Completed' AND time_out >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND lot_id IN ($mine)"),
        'paid_month' => (float)$one("SELECT COALESCE(SUM(total_amount), 0) FROM parking_sessions WHERE status = 'Completed' AND is_paid = 1 AND time_out >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND lot_id IN ($mine)"),
    ];
}

/** Periods of the owner's performance ranking: key => [label, start of the current period, start of the one before]. */
const PERFORMANCE_PERIODS = ['week' => ['This Week', 'monday this week', 'monday last week'], 'month' => ['This Month', 'first day of this month', 'first day of last month'],
    'year' => ['This Year', 'first day of january this year', 'first day of january last year']];

/**
 * How each of the owner's businesses did this week, month or year so far, ranked by recorded fees, against the same
 * stretch of the period before (e.g. Monday to Wednesday of last week). @return array{label, from, prevFrom, prevTo, rows}
 */
function owner_performance(int $ownerId, string $period): array {
    [$label, $start, $prevStart] = PERFORMANCE_PERIODS[$period] ?? PERFORMANCE_PERIODS['week'];
    $from = date('Y-m-d', strtotime($start));
    $prevFrom = date('Y-m-d', strtotime($prevStart));
    $prevTo = date('Y-m-d H:i:s', strtotime($prevFrom) + (time() - strtotime($from)));
    $sum = static fn(string $a, string $b): array => array_column(db_all("SELECT l.id,
            (SELECT COALESCE(SUM(s.total_amount), 0) FROM parking_sessions s WHERE s.lot_id = l.id AND s.status = 'Completed' AND s.time_out >= ? AND s.time_out < ?) AS fees,
            (SELECT COUNT(*) FROM parking_sessions s WHERE s.lot_id = l.id AND s.status <> 'Voided' AND s.time_in >= ? AND s.time_in < ?) AS entries
        FROM parking_lots l WHERE l.owner_id = ?", [$a, $b, $a, $b, $ownerId]), null, 'id');
    $now = $sum($from, date('Y-m-d H:i:s', time() + 1));
    $before = $sum($prevFrom, $prevTo);
    $rows = [];
    foreach (db_all('SELECT id, name FROM parking_lots WHERE owner_id = ? AND removed_at IS NULL AND approval_status = ?', [$ownerId, 'Approved']) as $l) {
        $fees = (float)$now[$l['id']]['fees'];
        $prev = (float)$before[$l['id']]['fees'];
        $rows[] = ['id' => (int)$l['id'], 'name' => $l['name'], 'fees' => $fees, 'entries' => (int)$now[$l['id']]['entries'],
            'prev_fees' => $prev, 'change' => $prev > 0 ? (int)round(($fees - $prev) / $prev * 100) : null];
    }
    usort($rows, static fn($a, $b) => [$b['fees'], $b['entries']] <=> [$a['fees'], $a['entries']]);
    return ['label' => $label, 'from' => $from, 'prevFrom' => $prevFrom, 'prevTo' => $prevTo, 'rows' => $rows];
}

// ---- Change requests: once a business is published, its details change only after the administrator approves ----

/** Approved or suspended businesses have been checked by the administrator; their locked details need a change request. */
function lot_is_published(array $lot): bool {
    return in_array($lot['approval_status'], ['Approved', 'Suspended'], true);
}

/** One vehicle type's slots and rates in a line, for comparing before and after. */
function lot_rate_line(array $r): string {
    $max = isset($r['daily_max']) && $r['daily_max'] !== null && $r['daily_max'] !== '' ? ', max ' . money($r['daily_max']) . '/day' : '';
    return (int)$r['capacity'] . ' slots · ' . rate_short($r) . $max . ' · ' . (int)$r['reserve_slots'] . ' reservable';
}

/**
 * What a submitted Business Information form changes in the locked details: [label, before, after] rows.
 * Contact number, amenities and Close Temporarily are not compared: the owner changes those directly.
 */
function lot_change_rows(array $lot, array $d): array {
    $rows = [];
    $add = static function (string $label, string $old, string $new) use (&$rows): void {
        if (trim($old) !== trim($new)) {
            $rows[] = [$label, $old, $new];
        }
    };
    $add('Business name', $lot['name'], $d['name']);
    $add('Parking type', $lot['lot_type'], $d['lot_type']);
    $add('Barangay', areas()[(int)$lot['area_id']] ?? '', areas()[(int)$d['area_id']] ?? '');
    $add('Street', $lot['address'], $d['address']);
    $add('Description', (string)$lot['description'], (string)$d['description']);
    if (abs((float)$lot['latitude'] - (float)$d['latitude']) > 0.000001 || abs((float)$lot['longitude'] - (float)$d['longitude']) > 0.000001) {
        $pin = static fn($a, $b): string => number_format((float)$a, 6) . ', ' . number_format((float)$b, 6);
        $rows[] = ['Map pin', $lot['latitude'] !== null ? $pin($lot['latitude'], $lot['longitude']) : 'Not set', $pin($d['latitude'], $d['longitude'])];
    }
    $add('Entrances', implode(', ', lot_entrances($lot)), implode(', ', explode("\n", $d['entrances'])));
    foreach (VEHICLE_CLASSES as $t) {
        $add(VEHICLE_PLURALS[$t], isset($lot['rates'][$t]) ? lot_rate_line($lot['rates'][$t]) : 'Not accepted', isset($d['rates'][$t]) ? lot_rate_line($d['rates'][$t]) : 'Not accepted');
    }
    $add('No pay until', (int)$lot['grace_minutes'] . ' min', (int)$d['grace_minutes'] . ' min');
    $add('Reservation fee', money($lot['reservation_fee']), money($d['reservation_fee']));
    $add('Hold after arrival', (int)$lot['reservation_grace'] . ' min', (int)$d['reservation_grace'] . ' min');
    $add('Operating hours', hours_label($lot), hours_label($d));
    return $rows;
}

/** The newest change request of a business (any status), with its rows decoded. */
function lot_change_request(int $lotId, ?string $status = null): ?array {
    $r = db_one('SELECT c.*, u.full_name AS reviewer FROM lot_change_requests c LEFT JOIN users u ON u.id = c.reviewed_by
        WHERE c.lot_id = ?' . ($status ? ' AND c.status = ?' : " AND c.status <> 'Cancelled'") . ' ORDER BY c.id DESC LIMIT 1', $status ? [$lotId, $status] : [$lotId]);
    return $r ? $r + ['rows' => json_decode($r['summary'], true) ?: []] : null;
}

/** The owner asks for a change to the locked details. One request waits at a time. @return int request id */
function request_lot_change(array $lot, array $d, array $owner): int {
    return db_transaction(function () use ($lot, $d, $owner): int {
        if (db_value("SELECT 1 FROM lot_change_requests WHERE lot_id = ? AND status = 'Pending' FOR UPDATE", [$lot['id']])) {
            throw new UserError('A change request is already waiting for the administrator. Cancel it first to send a new one.');
        }
        $rows = lot_change_rows($lot, $d);
        if (!$rows) {
            throw new UserError('Nothing to request: these details are the same as the published ones.');
        }
        db_run('INSERT INTO lot_change_requests (lot_id, requested_by, details, summary) VALUES (?, ?, ?, ?)',
            [$lot['id'], $owner['id'], json_encode($d, JSON_UNESCAPED_UNICODE), json_encode($rows, JSON_UNESCAPED_UNICODE)]);
        $id = (int)db()->lastInsertId();
        log_activity('business', 'Change requested', $lot['name'], implode(', ', array_column($rows, 0)), ['lot_id' => $lot['id']], $owner);
        notify_admins('Business change request', "{$lot['name']}: " . implode(', ', array_column($rows, 0)) . '.', url('admin/business', ['id' => $lot['id']]));
        return $id;
    });
}

/**
 * The owner removes a business. It leaves Find Parking, the owner's and the administrator's lists and the gate, but the
 * row stays: its visits, receipts, reviews and history still name it. Refused while vehicles are parked.
 * @return array{reservations: int, guards: int}
 */
function remove_lot(int $lotId, array $owner): array {
    $count = static fn(int $n, string $word): string => $n . ' ' . $word . ($n === 1 ? '' : 's');
    return db_transaction(function () use ($lotId, $owner, $count): array {
        $lot = db_one('SELECT * FROM parking_lots WHERE id = ? AND owner_id = ? AND removed_at IS NULL FOR UPDATE', [$lotId, $owner['id']])
            ?? throw new UserError('This business is already removed.');
        if ($parked = active_count($lotId)) {
            throw new UserError(ucfirst($count($parked, 'vehicle')) . ($parked === 1 ? ' is' : ' are') . ' still parked. Record ' . ($parked === 1 ? 'its' : 'their') . ' exit before removing the business.');
        }
        $reservations = cancel_lot_reservations($lotId, REMOVED_RESERVATION_NOTE);
        $guards = db_run("UPDATE guard_assignments SET status = 'Removed', last_active_at = NULL WHERE lot_id = ? AND status <> 'Removed'", [$lotId])->rowCount();
        db_run("UPDATE lot_change_requests SET status = 'Cancelled' WHERE lot_id = ? AND status = 'Pending'", [$lotId]);
        db_run('DELETE FROM favorites WHERE lot_id = ?', [$lotId]);
        db_run('UPDATE parking_lots SET removed_at = NOW(), is_closed = 1 WHERE id = ?', [$lotId]);
        log_activity('business', 'Business removed', $lot['name'], implode(' · ', array_filter([
            $reservations ? $count($reservations, 'reservation') . ' cancelled' : '', $guards ? $count($guards, 'guard') . ' unassigned' : ''])), ['lot_id' => $lotId], $owner);
        if ($lot['approval_status'] === 'Pending') {
            notify_admins('Business withdrawn', "{$lot['name']} was removed by its owner, so it no longer needs a review.", url('admin/businesses', ['status' => 'removed']));
        }
        return ['reservations' => $reservations, 'guards' => $guards];
    });
}

function cancel_lot_change(int $lotId, array $owner): void {
    $n = db_run("UPDATE lot_change_requests SET status = 'Cancelled' WHERE lot_id = ? AND status = 'Pending'", [$lotId])->rowCount();
    if (!$n) {
        throw new UserError('There is no waiting change request.');
    }
    log_activity('business', 'Change request cancelled', (string)db_value('SELECT name FROM parking_lots WHERE id = ?', [$lotId]), '', ['lot_id' => $lotId], $owner);
}

/**
 * The administrator approves (applies the details) or rejects (with a reason) a waiting change request.
 * The contact number, amenities and Close Temporarily keep their current values: the owner may have changed them since.
 */
function decide_lot_change(int $requestId, bool $approve, string $reason, array $admin): array {
    return db_transaction(function () use ($requestId, $approve, $reason, $admin): array {
        $req = db_one("SELECT * FROM lot_change_requests WHERE id = ? AND status = 'Pending' FOR UPDATE", [$requestId])
            ?? throw new UserError('This change request was already decided or cancelled.');
        $lot = find_lot((int)$req['lot_id']) ?? throw new UserError('The business no longer exists.');
        if (!$approve && mb_strlen(trim($reason)) < 5) {
            throw new UserError('Give a reason of at least 5 characters, so the owner knows what to fix.');
        }
        if ($approve) {
            $d = json_decode($req['details'], true);
            $d['contact_phone'] = $lot['contact_phone'];
            $d['amenities'] = $lot['amenities'];
            $d['is_closed'] = (int)$lot['is_closed'];
            if (lot_location_error($d['latitude'], $d['longitude'], (int)$lot['owner_id'], $lot['id'])) {
                throw new UserError('Another owner\'s business now sits at the new pin, so this change cannot be approved. Reject it with a reason so the owner can choose another spot.');
            }
            update_lot($lot['id'], $d);
        }
        db_run('UPDATE lot_change_requests SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?',
            [$approve ? 'Approved' : 'Rejected', $approve ? null : trim($reason), $admin['id'], $requestId]);
        $what = implode(', ', array_column(json_decode($req['summary'], true) ?: [], 0));
        log_activity('business', $approve ? 'Change request approved' : 'Change request rejected', $lot['name'], $approve ? $what : trim($reason), ['lot_id' => $lot['id']], $admin);
        notify((int)$lot['owner_id'], 'account', $approve ? 'Change approved' : 'Change not approved',
            $approve ? "{$lot['name']}: $what now show to drivers." : "{$lot['name']}: " . trim($reason), url('owner/business', ['id' => $lot['id'], 'tab' => 'settings']));
        return $req;
    });
}
