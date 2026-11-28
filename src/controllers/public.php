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
    ], 'public');
}

function public_areas(): array {
    return array_column(db_all('SELECT DISTINCT l.area FROM parking_lots l JOIN users u ON u.id = l.owner_id WHERE ' . LOT_PUBLIC . ' ORDER BY l.area'), 'area');
}

function page_find(): void {
    $where = LOT_PUBLIC;
    $params = [];
    if (($q = query('q')) !== '') {
        $where .= ' AND (l.name LIKE ? OR l.address LIKE ? OR l.area LIKE ? OR l.amenities LIKE ?)';
        array_push($params, like($q), like($q), like($q), like($q));
    }
    if (($area = query('area')) !== '') {
        $where .= ' AND l.area = ?';
        $params[] = $area;
    }
    if (is_numeric(query('max_rate')) && (float)query('max_rate') > 0) {
        $where .= ' AND l.hourly_rate <= ?';
        $params[] = (float)query('max_rate');
    }
    $sort = query('sort');
    $lots = find_lots($where, $params, ['rate' => 'l.hourly_rate, l.name', 'rating' => '(rating IS NULL), rating DESC, l.name'][$sort] ?? 'l.name');
    $min = query_int('min_available');
    $minRating = (float)query('min_rating');
    $lots = array_values(array_filter($lots, static fn($l) => $l['available'] >= $min
        && (query('open') !== '1' || $l['state'] === 'Open')
        && ($minRating <= 0 || ($l['rating'] ?? 0) >= $minRating)));
    if ($sort === 'available') {
        usort($lots, static fn($a, $b) => $b['available'] <=> $a['available']);
    }
    send_security_headers('maptiler');
    render('public/find', maptiler_assets() + [
        'title' => 'Find Parking', 'lots' => $lots, 'areas' => public_areas(),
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
    send_security_headers('google');
    render('public/lot', [
        'title' => $lot['name'], 'lot' => $lot, 'images' => lot_images($lot['id']), 'reviews' => $reviews,
        'blockReason' => review_block_reason($lot, $user),
        'myReview' => $user ? user_review($lot['id'], uid()) : null,
        'isFavorite' => in_array($lot['id'], favorite_ids(), true),
        'mapData' => [lot_map_data($lot, 'lot')],
    ], layout_for_visitor());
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
