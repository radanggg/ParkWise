<?php
$toggleIcons = ['open' => 'clock', 'h24' => 'calendar', 'space' => 'car', 'rated' => 'star'];
$filtered = query('q') !== '' || query('area') !== '' || query('max_rate') !== '' || $vehicle || $amenityFilter || query('saved') === '1'
    || array_filter(array_keys(FIND_TOGGLES), static fn($k) => query($k) === '1');
?>
<?= page_header('Find Parking', 'Live availability in Zamboanga City', '<button type="button" class="btn" data-locate>' . icon('nav') . 'Use My Location</button>') ?>
<p class="muted" data-locate-note hidden role="status"></p>

<form class="find-bar" method="get" action="index.php" role="search" data-auto-filter>
  <input type="hidden" name="r" value="find">
  <div class="find-controls">
    <label class="find-search"><?= icon('search') ?><span class="sr-only">Search</span><input name="q" value="<?= e(query('q')) ?>" placeholder="Search by name, street or barangay" autocomplete="off"></label>
    <label class="find-select"><span class="sr-only">Barangay</span><?= icon('pin', 16) ?><select name="area"><option value="">All barangays</option><?php foreach ($areas as $a): ?><option value="<?= (int)$a['id'] ?>" <?= query('area') === (string)$a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?> (<?= (int)$a['lots'] ?>)</option><?php endforeach; ?></select></label>
    <label class="find-select"><span class="sr-only">Vehicle</span><?= icon($vehicle ? VEHICLE_ICONS[$vehicle] : 'car', 16) ?><select name="vehicle"><option value="">Any vehicle</option><?php foreach (VEHICLE_CLASSES as $t): ?><option value="<?= e($t) ?>" <?= $vehicle === $t ? 'selected' : '' ?>><?= e(VEHICLE_PLURALS[$t]) ?></option><?php endforeach; ?></select></label>
    <label class="find-select"><span class="sr-only">Hourly rate</span><?= icon('money', 16) ?><select name="max_rate"><option value="">Any rate</option><?php foreach (RATE_LIMITS as $r): ?><option value="<?= $r ?>" <?= query('max_rate') === (string)$r ? 'selected' : '' ?>>Up to ₱<?= $r ?>/hr</option><?php endforeach; ?></select></label>
    <label class="find-select"><span class="sr-only">Sort by</span><?= icon('list', 16) ?><select name="sort"><?php foreach (['' => 'Nearest', 'available' => 'Most available', 'rate' => 'Lowest rate', 'rating' => 'Highest rated'] as $k => $l): ?><option value="<?= $k ?>" <?= query('sort') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
    <button class="btn btn-primary">Search</button>
  </div>
  <div class="chip-row" role="group" aria-label="Filters">
    <label class="filter-chip"><input type="checkbox" name="saved" value="1" <?= query('saved') === '1' ? 'checked' : '' ?>><span><?= icon('heart', 15) ?>Saved<span data-saved-count></span></span></label><input type="hidden" name="ids" value="<?= e(query('ids')) ?>" data-saved-ids>
    <?php foreach (FIND_TOGGLES as $k => $label): ?><label class="filter-chip"><input type="checkbox" name="<?= $k ?>" value="1" <?= query($k) === '1' ? 'checked' : '' ?>><span><?= icon($toggleIcons[$k], 15) ?><?= e($label) ?></span></label><?php endforeach; ?>
    <span class="chip-divider" aria-hidden="true"></span>
    <?php foreach (amenities() as $code => $name): ?><label class="filter-chip"><input type="checkbox" name="amenity[]" value="<?= e($code) ?>" <?= in_array($code, $amenityFilter, true) ? 'checked' : '' ?>><span><?= icon(amenity_icon($code), 15) ?><?= e($name) ?></span></label><?php endforeach; ?>
  </div>
</form>

<div class="find-summary">
  <p><b><?= count($lots) ?></b> <?= count($lots) === 1 ? 'parking business' : 'parking businesses' ?> found<?php if ($filtered): ?> · <a href="<?= e(url('find')) ?>">Clear filters</a><?php endif; ?></p>
  <div class="segmented find-toggle" role="group" aria-label="View">
    <button type="button" class="is-on" data-find-view="list" aria-pressed="true"><?= icon('list', 16) ?>List</button>
    <button type="button" data-find-view="map" aria-pressed="false"><?= icon('map', 16) ?>Map</button>
  </div>
</div>

<div class="find-layout" data-find-layout>
  <section class="find-results" aria-label="Results">
    <?php if (!$lots && query('saved') === '1' && (is_customer() ? !favorite_ids(uid()) : query('ids') === '')): ?><div class="panel"><?= empty_state('No saved parking yet', is_customer() ? 'Tap the heart on a parking business to save it to your account.' : 'Tap the heart on a parking business to save it on this device.') ?></div>
    <?php elseif (!$lots): ?><div class="panel"><?= empty_state('No results', 'Remove a filter or search another barangay.', $filtered ? '<a class="btn" href="' . e(url('find')) . '">Clear Filters</a>' : '') ?></div>
    <?php else: ?><div class="lot-list" data-distance-list="<?= query('sort') === '' ? 'sort' : 'label' ?>"><?php foreach ($lots as $lot): ?><?= partial('lot_row', ['lot' => $lot, 'vehicle' => $vehicle]) ?><?php endforeach; ?></div><?php endif; ?>
  </section>
  <section class="find-map" aria-label="Parking map">
    <?= partial('parking_map', ['mapData' => $mapData]) ?>
  </section>
</div>
