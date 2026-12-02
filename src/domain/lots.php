<?php
declare(strict_types=1);

/** Parking businesses ("lots" in the database). Occupancy is always derived from active sessions. */

const WEEK_DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const MAX_LOT_IMAGES = 6;
const LOT_TYPES = ['Parking Lot', 'Parking Building', 'Basement', 'Street Parking'];
/** A business is public when it is approved and its owner's account is in good standing. */
const LOT_PUBLIC = "l.approval_status = 'Approved' AND u.status IN ('Active','Warned')";

/** @return array[] hydrated lots */
function find_lots(string $where = '1=1', array $params = [], string $order = 'l.name'): array {
    $rows = db_all(
        "SELECT l.*, a.name AS area, a.city, u.full_name AS owner_name, u.status AS owner_status,
            (SELECT COUNT(*) FROM parking_sessions s WHERE s.lot_id = l.id AND s.status = 'Active') AS occupied,
            (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.lot_id = l.id) AS rating,
            (SELECT COUNT(*) FROM reviews r WHERE r.lot_id = l.id) AS review_count,
            (SELECT i.path FROM lot_images i WHERE i.lot_id = l.id ORDER BY i.is_cover DESC, i.id LIMIT 1) AS cover,
            (SELECT GROUP_CONCAT(am.code ORDER BY am.sort_order) FROM lot_amenities la JOIN amenities am ON am.id = la.amenity_id WHERE la.lot_id = l.id) AS amenity_codes
         FROM parking_lots l JOIN users u ON u.id = l.owner_id JOIN areas a ON a.id = l.area_id
         WHERE $where ORDER BY $order",
        $params
    );
    return array_map('hydrate_lot', $rows);
}

function find_lot(int $id): ?array {
    return find_lots('l.id = ?', [$id])[0] ?? null;
}

function find_public_lot(int $id): ?array {
    return find_lots('l.id = ? AND ' . LOT_PUBLIC, [$id])[0] ?? null;
}

/** The lot if this owner owns it, otherwise 404 (so other owners' IDs are not revealed). */
function owned_lot(int $id, int $ownerId): array {
    return find_lots('l.id = ? AND l.owner_id = ?', [$id, $ownerId])[0]
        ?? throw new HttpError(404, 'This parking business does not exist or is not part of your account.');
}

function hydrate_lot(array $l): array {
    foreach (['id', 'owner_id', 'area_id', 'total_spaces', 'occupied', 'initial_hours', 'grace_minutes', 'review_count'] as $k) {
        $l[$k] = (int)$l[$k];
    }
    $l['available'] = max(0, $l['total_spaces'] - $l['occupied']);
    $l['pct'] = $l['total_spaces'] > 0 ? (int)round(min(100, $l['occupied'] / $l['total_spaces'] * 100)) : 0;
    $l['rating'] = $l['rating'] !== null ? (float)$l['rating'] : null;
    $l['has_location'] = $l['latitude'] !== null && $l['longitude'] !== null;
    $l['image'] = lot_image_url($l['cover'] ?? null);
    $l['amenities'] = $l['amenity_codes'] ? explode(',', $l['amenity_codes']) : [];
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
    if ($l['available'] === 0) {
        return ['Full', 'red'];
    }
    $free = $l['available'] / max(1, $l['total_spaces']);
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

/** Barangays: id => name. */
function areas(): array {
    static $areas = null;
    return $areas ??= array_column(db_all('SELECT id, name FROM areas ORDER BY name'), 'name', 'id');
}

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
    'motorcycle' => 'moto', 'restroom' => 'restroom', 'ev' => 'bolt'];

function amenity_icon(string $code): string {
    return AMENITY_ICONS[$code] ?? 'check';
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
    return ['count' => $n, 'average' => $n ? round(array_sum(array_column($reviews, 'rating')) / $n, 1) : null, 'stars' => $counts];
}

function lot_images(int $lotId): array {
    return db_all('SELECT * FROM lot_images WHERE lot_id = ? ORDER BY is_cover DESC, id', [$lotId]);
}

/** Public fields for map markers and live updates. */
function lot_map_data(array $l, string $detailsRoute, array $extra = []): array {
    return [
        'id' => $l['id'], 'name' => $l['name'], 'address' => $l['address'],
        'lat' => $l['has_location'] ? (float)$l['latitude'] : null,
        'lng' => $l['has_location'] ? (float)$l['longitude'] : null,
        'total' => $l['total_spaces'], 'occupied' => $l['occupied'], 'available' => $l['available'],
        'state' => $l['state'], 'stateTone' => $l['state_tone'],
        'vacancy' => $l['vacancy'], 'tone' => $l['state'] === 'Open' ? $l['vacancy_tone'] : $l['state_tone'],
        'rate' => rate_short($l), 'url' => url($detailsRoute, ['id' => $l['id']]),
    ] + $extra;
}

/** Validates the business form. @return array{0: array data, 1: array errors} */
function validate_lot_input(): array {
    $d = [
        'name' => input('name'), 'area_id' => (int)input('area_id'), 'lot_type' => input('lot_type'), 'address' => input('address'),
        'description' => input('description'), 'contact_phone' => input('contact_phone'),
        'amenities' => array_values(array_intersect(array_keys(amenities()), array_filter((array)($_POST['amenities'] ?? []), 'is_string'))),
        'latitude' => input('latitude'), 'longitude' => input('longitude'),
        'total_spaces' => input('total_spaces'), 'initial_hours' => input('initial_hours'), 'initial_fee' => input('initial_fee'),
        'hourly_rate' => input('hourly_rate'), 'grace_minutes' => input('grace_minutes', '0'), 'daily_max' => input('daily_max'),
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
    $len('address', 5, 255, 'Address');
    $len('description', 0, 2000, 'Description');
    if ($d['contact_phone'] !== '' && !preg_match('/^\+?[0-9 ()-]{7,20}$/', $d['contact_phone'])) {
        $err['contact_phone'] = 'Enter a valid contact number.';
    }
    $int = static function (string $k, int $min, int $max, string $label) use (&$err, &$d): void {
        $v = filter_var($d[$k], FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        if ($v === false) {
            $err[$k] = "$label must be a whole number from $min to " . number_format($max) . '.';
        } else {
            $d[$k] = $v;
        }
    };
    $int('total_spaces', 1, 10000, 'Capacity');
    $int('initial_hours', 1, 24, 'Initial hours');
    $int('grace_minutes', 0, 120, 'Grace period');
    $moneyField = static function (string $k, string $label) use (&$err, $d): void {
        if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', (string)$d[$k])) {
            $err[$k] = "$label must be an amount from 0 to 999,999.99.";
        }
    };
    $moneyField('initial_fee', 'Initial fee');
    $moneyField('hourly_rate', 'Hourly rate');
    if ($d['daily_max'] === '') {
        $d['daily_max'] = null;
    } else {
        $moneyField('daily_max', 'Daily maximum');
        if (!isset($err['daily_max']) && !isset($err['initial_fee']) && (float)$d['daily_max'] < (float)$d['initial_fee']) {
            $err['daily_max'] = 'The daily maximum cannot be lower than the initial fee.';
        }
    }
    if ($d['latitude'] === '' && $d['longitude'] === '') {
        $d['latitude'] = $d['longitude'] = null;
    } elseif (!is_numeric($d['latitude']) || !is_numeric($d['longitude']) || abs((float)$d['latitude']) > 90 || abs((float)$d['longitude']) > 180) {
        $err['latitude'] = 'Enter both coordinates: latitude from -90 to 90 and longitude from -180 to 180.';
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

const LOT_FIELDS = ['name', 'area_id', 'lot_type', 'address', 'description', 'contact_phone', 'latitude', 'longitude', 'total_spaces',
    'initial_hours', 'initial_fee', 'hourly_rate', 'grace_minutes', 'daily_max', 'is_24h', 'opens_at', 'closes_at', 'open_days', 'is_closed'];

function create_lot(int $ownerId, array $d): int {
    $cols = implode(', ', LOT_FIELDS);
    $marks = implode(', ', array_fill(0, count(LOT_FIELDS), '?'));
    db_run("INSERT INTO parking_lots (owner_id, $cols) VALUES (?, $marks)",
        [$ownerId, ...array_map(static fn($f) => $d[$f], LOT_FIELDS)]);
    $id = (int)db()->lastInsertId();
    set_lot_amenities($id, $d['amenities'] ?? []);
    return $id;
}

/** Refuses a capacity below the vehicles currently inside. Locks the lot so no entry can slip in between. */
function update_lot(int $lotId, array $d): void {
    db_transaction(function () use ($lotId, $d): void {
        db_value('SELECT id FROM parking_lots WHERE id = ? FOR UPDATE', [$lotId]);
        $occupied = active_count($lotId);
        if ((int)$d['total_spaces'] < $occupied) {
            throw new UserError("Capacity cannot be lower than the $occupied vehicles currently parked.");
        }
        $set = implode(', ', array_map(static fn($f) => "$f = ?", LOT_FIELDS));
        db_run("UPDATE parking_lots SET $set WHERE id = ?", [...array_map(static fn($f) => $d[$f], LOT_FIELDS), $lotId]);
        if (isset($d['amenities'])) {
            set_lot_amenities($lotId, $d['amenities']);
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
    $mine = 'SELECT id FROM parking_lots WHERE owner_id = ?';
    $one = static fn(string $sql) => db_value($sql, [$ownerId]);
    $capacity = (int)$one('SELECT COALESCE(SUM(total_spaces), 0) FROM parking_lots WHERE owner_id = ?');
    $occupied = (int)$one("SELECT COUNT(*) FROM parking_sessions WHERE status = 'Active' AND lot_id IN ($mine)");
    return [
        'businesses' => (int)$one('SELECT COUNT(*) FROM parking_lots WHERE owner_id = ?'),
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
