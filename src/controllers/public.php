<?php
declare(strict_types=1);

/** Pages anyone can open: landing, parking discovery, business details. Drivers never need an account. */

function page_landing(): void {
    $all = find_lots(LOT_PUBLIC, [], '(rating IS NULL), rating DESC, l.name');
    // Open businesses with free spaces first, then the best rated.
    usort($all, static fn($a, $b) => [$b['state'] === 'Open', $b['available'] > 0, $b['rating'] ?? 0] <=> [$a['state'] === 'Open', $a['available'] > 0, $a['rating'] ?? 0]);
    // Every barangay of the city, with its number of parking businesses, for the coverage map and list.
    $barangays = db_all('SELECT a.id, a.name, COUNT(u.id) AS lots FROM areas a
        LEFT JOIN parking_lots l ON l.area_id = a.id AND l.approval_status = \'Approved\' AND l.removed_at IS NULL
        LEFT JOIN users u ON u.id = l.owner_id AND u.status IN (\'Active\',\'Warned\')
        GROUP BY a.id, a.name ORDER BY a.name');
    render('public/landing', [
        'title' => 'Find parking in Zamboanga City', 'landing' => true,
        'lots' => array_slice($all, 0, 3), 'lotCount' => count($all),
        'freeNow' => array_sum(array_map(static fn(array $l) => $l['state'] === 'Open' ? $l['available'] : 0, $all)),
        'barangays' => $barangays, 'map' => coverage_map($all, $barangays),
    ], 'public');
}

/**
 * The line map of Zamboanga City on the landing page: the coast and city limits from src/data/zamboanga_map.php,
 * a dot for every barangay and a pin for every parking business with a map location.
 */
function coverage_map(array $lots, array $barangays): array {
    $map = require ROOT_DIR . '/src/data/zamboanga_map.php';
    $p = $map['project'];
    $point = static fn(float $lat, float $lng): array => [round($p['pad'] + ($lng - $p['min_lon']) * $p['k'] * $p['scale'], 1), round($p['pad'] + ($p['max_lat'] - $lat) * $p['scale'], 1)];
    $map['dots'] = [];
    foreach ($barangays as $b) {
        if (isset($map['barangays'][$b['name']])) {
            $map['dots'][] = ['id' => (int)$b['id'], 'name' => $b['name'], 'lots' => (int)$b['lots'], 'at' => $map['barangays'][$b['name']]];
        }
    }
    $map['pins'] = [];
    foreach ($lots as $l) {
        if ($l['has_location']) {
            $map['pins'][] = ['name' => $l['name'], 'url' => url('lot', ['id' => $l['id']]), 'available' => $l['available'],
                'tone' => $l['state'] === 'Open' ? $l['vacancy_tone'] : $l['state_tone'], 'at' => $point((float)$l['latitude'], (float)$l['longitude'])];
        }
    }
    return $map;
}

/** Terms and Conditions, with the Data Privacy Notice. Account sign-up asks to agree to them. */
function page_terms(): void {
    render('public/terms', ['title' => 'Terms and Conditions'], public_layout());
}

/** Map and row figures for one vehicle type. */
function type_figures(array $lot, string $type): array {
    $r = $lot['rates'][$type];
    return ['total' => $r['capacity'], 'occupied' => $r['occupied'], 'available' => $r['available'], 'vacancy' => $r['vacancy'],
        'tone' => $lot['state'] === 'Open' ? $r['vacancy_tone'] : $lot['state_tone'], 'rate' => rate_short($r), 'vehicle' => $type];
}

/** Quick filters on Find Parking: query key => label. */
const FIND_TOGGLES = ['open' => 'Open Now', 'h24' => 'Open 24 Hours', 'space' => 'Has Space', 'rated' => '4★ and Up'];
const RATE_LIMITS = [20, 30, 50];
/** Sort choices of Find Parking: value => [label, icon]. Nearest sorts in the browser by distance. */
const FIND_SORTS = ['' => ['Nearest', 'nav'], 'available' => ['Most Available', 'car'], 'rate' => ['Lowest Rate', 'money'], 'rating' => ['Highest Rated', 'star']];

/** Whether Find Parking shows anything but the default list, so it offers Clear. Shared by the guest and signed-in pages. */
function find_is_filtered(?string $vehicle, array $amenityFilter): bool {
    return $vehicle || $amenityFilter || array_filter(['q', 'area', 'max_rate', 'sort'], static fn($k) => query($k) !== '')
        || array_filter([...array_keys(FIND_TOGGLES), 'saved'], static fn($k) => query($k) === '1');
}

/** Filters inside the Filters pop-up that are on, for the count on its button. */
function find_popup_filter_count(array $amenityFilter): int {
    return (query('area') !== '' ? 1 : 0) + (query('max_rate') !== '' ? 1 : 0) + count($amenityFilter) + (query('h24') === '1' ? 1 : 0) + (query('rated') === '1' ? 1 : 0);
}
const REPORT_TOPICS = ['Rates', 'Hours', 'Location', 'Amenities', 'Contact', 'Closed', 'Other'];
const REPORTS_PER_HOUR = 5;

/** Amenity codes selected in the query string. */
function selected_amenities(): array {
    return array_values(array_intersect(array_keys(amenities()), array_filter((array)($_GET['amenity'] ?? []), 'is_string')));
}

function page_find(): void {
    $where = LOT_PUBLIC;
    $params = [];
    if (($q = query('q')) !== '') {
        $where .= ' AND (l.name LIKE ? OR l.address LIKE ? OR a.name LIKE ?)';
        array_push($params, like($q), like($q), like($q));
    }
    if ($area = query_int('area')) {
        $where .= ' AND l.area_id = ?';
        $params[] = $area;
    }
    foreach (selected_amenities() as $code) {
        $where .= ' AND EXISTS (SELECT 1 FROM lot_amenities la JOIN amenities am ON am.id = la.amenity_id WHERE la.lot_id = l.id AND am.code = ?)';
        $params[] = $code;
    }
    // Saved parking lives in a guest's browser, and the page sends the saved ids along; a customer's is on the account.
    if (query('saved') === '1') {
        $ids = is_customer() ? favorite_ids(uid())
            : array_slice(array_values(array_unique(array_filter(array_map('intval', explode(',', query('ids')))))), 0, MAX_FAVORITES);
        $where .= $ids ? ' AND l.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')' : ' AND 1 = 0';
        array_push($params, ...$ids);
    }
    if (query('h24') === '1') {
        $where .= ' AND l.is_24h = 1';
    }
    $vehicle = in_array(query('vehicle'), VEHICLE_CLASSES, true) ? query('vehicle') : null;
    if ($vehicle) {
        $where .= ' AND EXISTS (SELECT 1 FROM lot_rates r WHERE r.lot_id = l.id AND r.vehicle_type = ?)';
        $params[] = $vehicle;
    }
    $maxRate = is_numeric(query('max_rate')) && (float)query('max_rate') > 0 ? (float)query('max_rate') : null;
    $sort = query('sort');
    $lots = find_lots($where, $params, ['rating' => '(rating IS NULL), rating DESC, l.name'][$sort] ?? 'l.name');
    // Space and price follow the chosen vehicle type; without one, the business's main type (cars when accepted).
    $free = static fn(array $l): int => $vehicle ? $l['rates'][$vehicle]['available'] : $l['available'];
    $lots = array_values(array_filter($lots, static function (array $l) use ($vehicle, $maxRate, $free): bool {
        $rate = lot_rate($l, $vehicle);
        return $rate !== null
            && (query('space') !== '1' || $free($l) > 0)
            && (query('open') !== '1' || $l['state'] === 'Open')
            && (query('rated') !== '1' || ($l['rating'] ?? 0) >= 4)
            && ($maxRate === null || (float)$rate['hourly_rate'] <= $maxRate);
    }));
    if ($sort === 'available') {
        usort($lots, static fn($a, $b) => $free($b) <=> $free($a));
    } elseif ($sort === 'rate') {
        $price = static fn(array $l): array => [(float)lot_rate($l, $vehicle)['hourly_rate'], (float)lot_rate($l, $vehicle)['initial_fee']];
        usort($lots, static fn($a, $b) => $price($a) <=> $price($b));
    }
    send_security_headers('maptiler');
    $data = ['title' => 'Find Parking', 'lots' => $lots, 'areas' => public_areas(), 'amenityFilter' => selected_amenities(), 'vehicle' => $vehicle];
    // Saved Parking lives in the signed-in Find Parking card: the heart button shows this list.
    $savedLots = is_customer() ? find_lots(LOT_PUBLIC . ' AND l.id IN (SELECT lot_id FROM favorites WHERE user_id = ?)', [uid()]) : [];
    // The details pop-up of each business quotes its latest review.
    $ids = array_map('intval', array_unique([...array_column($lots, 'id'), ...array_column($savedLots, 'id')]));
    $latest = $ids ? db_all('SELECT r.* FROM reviews r WHERE r.id IN (SELECT MAX(id) FROM reviews WHERE lot_id IN (' . implode(',', $ids) . ') GROUP BY lot_id)') : [];
    $data['latestReviews'] = array_column($latest, null, 'lot_id');
    // ...and shows its photos as a slideshow.
    $data['lotPhotos'] = [];
    foreach ($ids ? db_all('SELECT lot_id, path FROM lot_images WHERE lot_id IN (' . implode(',', $ids) . ') ORDER BY is_cover DESC, id') : [] as $p) {
        $data['lotPhotos'][(int)$p['lot_id']][] = $p['path'];
    }
    if (!current_user()) {
        render('public/find', maptiler_assets() + $data + ['mapPage' => true,
            'mapData' => array_map(static fn($l) => lot_map_data($l, 'lot', $vehicle ? type_figures($l, $vehicle) : []), $lots)], 'public');
        return;
    }
    // Signed in: the map fills the page inside the account layout, so the sidebar stays. Customers reserve in a pop-up.
    $reservable = static fn(array $l): bool => is_customer() && $l['owner_id'] !== uid() && reservable_types($l) !== [];
    // Choosing Cars or Motorcycles asks which of the customer's vehicles they are using (?use=<vehicle id>); that plate
    // fills in the reservation form.
    $garage = is_customer() ? customer_vehicles(uid()) : [];
    $using = null;
    foreach ($garage as $v) {
        if ($vehicle && $v['vehicle_type'] === $vehicle && (int)$v['id'] === query_int('use')) {
            $using = $v;
        }
    }
    $reserveForm = is_customer() ? reservation_form(current_user()) : null;
    // The Car / Motorcycle mode chosen on Find Parking is the vehicle type of the reservation: the pop-up does not ask again.
    if ($reserveForm && $vehicle) {
        $reserveForm['prefill']['vehicle_type'] = $vehicle;
        $reserveForm['fixedType'] = $vehicle;
    }
    if ($reserveForm && $using) {
        $reserveForm['prefill'] = ['plate' => $using['plate_number'], 'vehicle_type' => $using['vehicle_type']] + $reserveForm['prefill'];
    }
    render('customer/find', maptiler_assets() + $data + [
        'bare' => true, 'reservable' => array_map($reservable, array_column([...$lots, ...$savedLots], null, 'id')),
        'savedLots' => $savedLots, 'reserveForm' => $reserveForm, 'garage' => $garage, 'using' => $using,
        'showSaved' => query('view') === 'saved',
        'upcoming' => is_customer() ? db_all("SELECT v.*, l.name AS lot_name FROM reservations v JOIN parking_lots l ON l.id = v.lot_id
            WHERE v.user_id = ? AND v.status = 'Pending' ORDER BY v.arrival_at", [uid()]) : [],
        'myVehicles' => is_customer() ? array_column(array_reverse(customer_vehicles(uid())), 'plate_number', 'vehicle_type') : [],
        'mapData' => array_map(static fn($l) => lot_map_data($l, 'lot', $vehicle ? type_figures($l, $vehicle) : []), $lots)]);
}

/** The full details of a business as an HTML fragment for the profile pop-up on Find Parking (lot_profile partial). */
function lot_profile(): void {
    $lot = find_public_lot(query_int('id')) ?? throw new HttpError(404, 'This parking business is not available.');
    $reviews = lot_reviews($lot['id']);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo partial('lot_profile', ['lot' => $lot, 'images' => lot_images($lot['id']), 'reviews' => $reviews, 'summary' => rating_breakdown($reviews),
        'mapData' => [lot_map_data($lot, 'lot')], 'guest' => !current_user(),
        'canReserve' => is_customer() && $lot['owner_id'] !== uid() && reservable_types($lot) !== []]);
}

/** Pages anyone can open use the account layout, with its sidebar, for a signed-in user. */
function public_layout(): string {
    return current_user() ? 'app' : 'public';
}

/** Page variables that load Leaflet, MapTiler and the ParkWise map script. */
function maptiler_assets(): array {
    $hasMap = config('maptiler_key') !== '';
    return [
        'styles' => $hasMap ? ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', 'https://cdn.maptiler.com/maptiler-sdk-js/v3.9.0/maptiler-sdk.css'] : [],
        'scripts' => $hasMap ? ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', 'https://cdn.maptiler.com/maptiler-sdk-js/v3.9.0/maptiler-sdk.umd.min.js',
            'https://cdn.maptiler.com/leaflet-maptilersdk/v4.1.1/leaflet-maptilersdk.umd.min.js'] : [],
        'pageScript' => 'js/parking-map.js',
    ];
}

function page_lot(): void {
    $lot = find_public_lot(query_int('id')) ?? throw new HttpError(404, 'This parking business is not available.');
    $user = current_user();
    $reviews = lot_reviews($lot['id']);
    send_security_headers('maptiler');
    render('public/lot', maptiler_assets() + [
        'title' => $lot['name'], 'lot' => $lot, 'images' => lot_images($lot['id']), 'reviews' => $reviews,
        'mapData' => [lot_map_data($lot, 'lot')],
        'summary' => rating_breakdown($reviews), 'nearby' => nearby_lots($lot),
        // Anyone can report or review, except the business's own owner.
        'isOwnLot' => $user !== null && $lot['owner_id'] === (int)$user['id'],
        // A customer reviews a visit from their history; everyone else uses the receipt.
        'myVisits' => is_customer() ? customer_paid_visits(uid(), $lot['id']) : [],
        'visitId' => query_int('visit'),
        // Customers reserve in a pop-up on this page (?reserve=1 opens it, e.g. after signing in to reserve).
        'reserveForm' => is_customer() ? reservation_form($user) : null,
    ], public_layout());
}

/** A driver reviews a paid visit with the receipt number and plate number from the receipt. */
function do_review(): void {
    $lot = find_public_lot((int)input('lot_id')) ?? throw new HttpError(404, 'This parking business is not available.');
    $categories = review_scores_input();
    try {
        save_receipt_review($lot, input('receipt_no'), input('plate'), input('reviewer_name'), (int)input('rating'), input('comment'), $categories);
    } catch (UserError $ex) {
        back_with_errors(['review' => $ex->getMessage()], 'lot', ['id' => $lot['id']]);
    }
    flash('Review published. Thank you.');
    redirect('lot', ['id' => $lot['id']]);
}

/** "Report incorrect info": open to anyone. Limited per IP address so the Super Admin is not flooded. */
function do_lot_report(): void {
    $lot = find_public_lot((int)input('lot_id')) ?? throw new HttpError(404, 'This parking business is not available.');
    $user = current_user();
    $topic = input('topic');
    $details = input('details');
    $name = mb_substr(trim(input('reporter_name')), 0, 60);
    $back = ['id' => $lot['id']];
    if ($user && $lot['owner_id'] === (int)$user['id']) {
        throw new UserError('Update your own business from its Settings tab.');
    }
    if (!in_array($topic, REPORT_TOPICS, true)) {
        back_with_errors(['topic' => 'Select what is incorrect.'], 'lot', $back);
    }
    if (mb_strlen($details) < 10 || mb_strlen($details) > 1000) {
        back_with_errors(['details' => 'Describe the correction in 10 to 1000 characters.'], 'lot', $back);
    }
    if (db_value("SELECT 1 FROM lot_reports WHERE lot_id = ? AND ip_address = ? AND status = 'Open'", [$lot['id'], client_ip()])) {
        flash('A report from you about this business is already waiting for review.', 'error');
        redirect('lot', $back);
    }
    if ((int)db_value('SELECT COUNT(*) FROM lot_reports WHERE ip_address = ? AND created_at > NOW() - INTERVAL 1 HOUR', [client_ip()]) >= REPORTS_PER_HOUR) {
        flash('Too many reports in a short time. Try again later.', 'error');
        redirect('lot', $back);
    }
    $name = $name !== '' ? $name : ($user['full_name'] ?? 'Visitor');
    db_run('INSERT INTO lot_reports (lot_id, reporter_name, ip_address, topic, details) VALUES (?, ?, ?, ?, ?)', [$lot['id'], $name, client_ip(), $topic, $details]);
    log_activity('business', 'Information reported', $lot['name'], $topic, ['lot_id' => $lot['id']], $user ?? ['full_name' => $name, 'id' => null]);
    notify_admins('Business information reported', "{$lot['name']} · $topic", url('admin/reports'));
    flash('Report sent. Thank you.');
    redirect('lot', $back);
}

/** Live figures. Public lots for everyone; plus lots the signed-in user owns, guards, or administers. */
function api_occupancy(): void {
    $ids = array_slice(array_unique(array_filter(array_map('intval', explode(',', query('ids'))))), 0, 200);
    if (!$ids) {
        json_response(['lots' => []]);
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $params = $ids;
    $visible = LOT_PUBLIC;
    if ($user = current_user()) {
        $visible .= ' OR l.owner_id = ? OR l.id IN (SELECT lot_id FROM guard_assignments WHERE guard_id = ? AND status = \'Active\')';
        array_push($params, uid(), uid());
        if (in_array('superadmin', $user['roles'], true)) {
            $visible .= ' OR 1=1';
        }
    }
    $out = [];
    foreach (find_lots("l.id IN ($marks) AND ($visible)", $params) as $l) {
        $out[$l['id']] = ['total' => $l['total_spaces'], 'occupied' => $l['occupied'], 'reserved' => $l['reserved'], 'available' => $l['available'], 'pct' => $l['pct'],
            'state' => $l['state'], 'stateTone' => $l['state_tone'], 'vacancy' => $l['vacancy'], 'vacancyTone' => $l['vacancy_tone'],
            'types' => (object)array_map(static fn(array $r) => ['total' => $r['capacity'], 'occupied' => $r['occupied'], 'reserved' => $r['reserved'], 'available' => $r['available'],
                'pct' => $r['pct'], 'vacancy' => $r['vacancy'], 'vacancyTone' => $r['vacancy_tone']], $l['rates'])];
    }
    json_response(['lots' => (object)$out]);
}
