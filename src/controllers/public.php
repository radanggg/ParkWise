<?php
declare(strict_types=1);

/** Pages anyone can open: landing, parking discovery, business details. */

function layout_for_visitor(): string {
    return current_role() === 'customer' ? 'app' : 'public';
}

function page_landing(): void {
    render('public/landing', [
        'title' => 'Find walk-in parking', 'landing' => true,
        'lots' => array_slice(find_lots(LOT_PUBLIC, [], '(rating IS NULL), rating DESC, l.name'), 0, 3),
        'areas' => public_areas(),
        'lotCount' => (int)db_value('SELECT COUNT(*) FROM parking_lots l JOIN users u ON u.id = l.owner_id WHERE ' . LOT_PUBLIC),
    ], 'public');
}

/** Quick filters on Find Parking: query key => label. */
const FIND_TOGGLES = ['open' => 'Open Now', 'h24' => 'Open 24 Hours', 'space' => 'Has Space', 'rated' => '4★ and Up'];
const RATE_LIMITS = [20, 30, 50];
const REPORT_TOPICS = ['Rates', 'Hours', 'Location', 'Amenities', 'Contact', 'Closed', 'Other'];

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
    if (query('h24') === '1') {
        $where .= ' AND l.is_24h = 1';
    }
    if (is_numeric(query('max_rate')) && (float)query('max_rate') > 0) {
        $where .= ' AND l.hourly_rate <= ?';
        $params[] = (float)query('max_rate');
    }
    $sort = query('sort');
    $lots = find_lots($where, $params, ['rate' => 'l.hourly_rate, l.name', 'rating' => '(rating IS NULL), rating DESC, l.name'][$sort] ?? 'l.name');
    $lots = array_values(array_filter($lots, static fn($l) => (query('space') !== '1' || $l['available'] > 0)
        && (query('open') !== '1' || $l['state'] === 'Open')
        && (query('rated') !== '1' || ($l['rating'] ?? 0) >= 4)));
    if ($sort === 'available') {
        usort($lots, static fn($a, $b) => $b['available'] <=> $a['available']);
    }
    send_security_headers('maptiler');
    render('public/find', maptiler_assets() + [
        'title' => 'Find Parking', 'lots' => $lots, 'areas' => public_areas(), 'amenityFilter' => selected_amenities(),
        'favorites' => favorite_ids(), 'mapData' => array_map(static fn($l) => lot_map_data($l, 'lot'), $lots)], layout_for_visitor());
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

function favorite_ids(): array {
    return current_user() ? array_map('intval', array_column(db_all('SELECT lot_id FROM favorites WHERE user_id = ?', [uid()]), 'lot_id')) : [];
}

function page_lot(): void {
    $lot = find_public_lot(query_int('id')) ?? throw new HttpError(404, 'This parking business is not available.');
    $user = current_user();
    $reviews = lot_reviews($lot['id']);
    send_security_headers('maptiler');
    render('public/lot', maptiler_assets() + [
        'title' => $lot['name'], 'lot' => $lot, 'images' => lot_images($lot['id']), 'reviews' => $reviews,
        'blockReason' => review_block_reason($lot, $user),
        'myReview' => $user ? user_review($lot['id'], uid()) : null,
        'isFavorite' => in_array($lot['id'], favorite_ids(), true),
        'mapData' => [lot_map_data($lot, 'lot')],
        'summary' => rating_breakdown($reviews), 'nearby' => nearby_lots($lot),
        'canReport' => $user !== null && !in_array($lot['owner_id'], [(int)$user['id']], true),
    ], layout_for_visitor());
}

/** "Report incorrect info": signed-in users, one open report per business at a time. */
function do_lot_report(): void {
    $lot = find_public_lot((int)input('lot_id')) ?? throw new HttpError(404, 'This parking business is not available.');
    $user = current_user();
    $topic = input('topic');
    $details = input('details');
    $back = ['id' => $lot['id']];
    if ($lot['owner_id'] === (int)$user['id']) {
        throw new UserError('Update your own business from its Settings tab.');
    }
    if (!in_array($topic, REPORT_TOPICS, true)) {
        back_with_errors(['topic' => 'Select what is incorrect.'], 'lot', $back);
    }
    if (mb_strlen($details) < 10 || mb_strlen($details) > 1000) {
        back_with_errors(['details' => 'Describe the correction in 10 to 1000 characters.'], 'lot', $back);
    }
    if (db_value("SELECT 1 FROM lot_reports WHERE lot_id = ? AND user_id = ? AND status = 'Open'", [$lot['id'], $user['id']])) {
        flash('You already have an open report for this business.', 'error');
        redirect('lot', $back);
    }
    db_run('INSERT INTO lot_reports (lot_id, user_id, reporter_name, topic, details) VALUES (?, ?, ?, ?, ?)', [$lot['id'], $user['id'], $user['full_name'], $topic, $details]);
    log_activity('business', 'Information reported', $lot['name'], $topic, ['lot_id' => $lot['id']], $user);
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
        $out[$l['id']] = ['total' => $l['total_spaces'], 'occupied' => $l['occupied'], 'available' => $l['available'], 'pct' => $l['pct'],
            'state' => $l['state'], 'stateTone' => $l['state_tone'], 'vacancy' => $l['vacancy'], 'vacancyTone' => $l['vacancy_tone']];
    }
    json_response(['lots' => (object)$out]);
}
