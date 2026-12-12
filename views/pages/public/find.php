<?php
/**
 * Find Parking for guests: a search card, a wide map with a red pin per approved business (hover for a summary,
 * click for the full details on the left), and the results below. @var array $lots, $areas, $amenityFilter, $mapData; ?string $vehicle
 */
$toggleIcons = ['open' => 'clock', 'h24' => 'calendar', 'space' => 'car', 'rated' => 'star'];
$filtered = query('q') !== '' || query('area') !== '' || query('max_rate') !== '' || $vehicle || $amenityFilter || query('saved') === '1'
    || array_filter(array_keys(FIND_TOGGLES), static fn($k) => query($k) === '1');
$names = amenities();
?>
<section class="fp-card">
  <div class="fp-intro">
    <div><h1>Find Parking</h1><p>Search a place, then tap a red pin to see free spaces, rates and reviews before you drive in.</p></div>
    <span class="fp-count"><b><?= count($lots) ?></b> <?= count($lots) === 1 ? 'parking business' : 'parking businesses' ?></span>
  </div>
  <form class="fp-search" method="get" action="index.php" role="search" data-auto-filter>
    <input type="hidden" name="r" value="find">
    <div class="fp-row">
      <label class="fp-input"><?= icon('search', 18) ?><span class="sr-only">Search</span><input name="q" value="<?= e(query('q')) ?>" placeholder="Business, street or barangay" autocomplete="off"></label>
      <label class="fp-select"><span class="sr-only">Barangay</span><select name="area"><option value="">All barangays</option><?php foreach ($areas as $a): ?><option value="<?= (int)$a['id'] ?>" <?= query('area') === (string)$a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?></select></label>
      <label class="fp-select"><span class="sr-only">Vehicle</span><select name="vehicle"><option value="">Any vehicle</option><?php foreach (VEHICLE_CLASSES as $t): ?><option value="<?= e($t) ?>" <?= $vehicle === $t ? 'selected' : '' ?>><?= e(VEHICLE_PLURALS[$t]) ?></option><?php endforeach; ?></select></label>
      <label class="fp-select"><span class="sr-only">Hourly rate</span><select name="max_rate"><option value="">Any rate</option><?php foreach (RATE_LIMITS as $r): ?><option value="<?= $r ?>" <?= query('max_rate') === (string)$r ? 'selected' : '' ?>>Up to ₱<?= $r ?>/hr</option><?php endforeach; ?></select></label>
      <label class="fp-select"><span class="sr-only">Sort by</span><select name="sort"><?php foreach (['' => 'Sort: Name', 'available' => 'Most available', 'rate' => 'Lowest rate', 'rating' => 'Highest rated'] as $k => $l): ?><option value="<?= $k ?>" <?= query('sort') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
      <button class="btn btn-primary"><?= icon('search', 17) ?>Search</button>
    </div>
    <div class="fp-chips" role="group" aria-label="Filters">
      <label class="filter-chip"><input type="checkbox" name="saved" value="1" <?= query('saved') === '1' ? 'checked' : '' ?>><span><?= icon('heart', 14) ?>Saved<span data-saved-count></span></span></label><input type="hidden" name="ids" value="<?= e(query('ids')) ?>" data-saved-ids>
      <?php foreach (FIND_TOGGLES as $k => $label): ?><label class="filter-chip"><input type="checkbox" name="<?= $k ?>" value="1" <?= query($k) === '1' ? 'checked' : '' ?>><span><?= icon($toggleIcons[$k], 14) ?><?= e($label) ?></span></label><?php endforeach; ?>
      <button type="button" class="fp-more<?= $amenityFilter ? ' is-on' : '' ?>" data-toggle-panel="fpAmenities" aria-controls="fpAmenities" aria-expanded="<?= $amenityFilter ? 'true' : 'false' ?>"><?= icon('sliders', 15) ?>Amenities<?= $amenityFilter ? ' <b>' . count($amenityFilter) . '</b>' : '' ?><?= icon('chevron', 15) ?></button>
      <?php if ($filtered): ?><a class="fp-clear" href="<?= e(url('find')) ?>"><?= icon('x', 14) ?>Clear all</a><?php endif; ?>
    </div>
    <div class="fp-amenities" id="fpAmenities" <?= $amenityFilter ? '' : 'hidden' ?>>
      <?php foreach ($names as $code => $name): ?><label class="filter-chip"><input type="checkbox" name="amenity[]" value="<?= e($code) ?>" <?= in_array($code, $amenityFilter, true) ? 'checked' : '' ?>><span><?= icon(amenity_icon($code), 14) ?><?= e($name) ?></span></label><?php endforeach; ?>
    </div>
  </form>
</section>

<section class="fp-map" aria-label="Parking map">
  <?= partial('parking_map', ['mapData' => $mapData, 'class' => 'map-fill', 'select' => true, 'ask' => false]) ?>
  <div class="fp-side" data-map-cover>
    <div class="fp-hint" data-detail-hint>
      <span class="fp-hint-pin"><?= icon('pin', 20) ?></span>
      <div><b><?= $lots ? 'Choose a red pin' : 'No parking found' ?></b><p><?= $lots ? 'Point at a pin for a quick look, or tap it to see the full details here.' : 'Remove a filter or search another barangay.' ?></p></div>
    </div>
    <?php foreach ($lots as $lot): $res = reservable_types($lot); ?>
    <article class="fp-detail" data-detail="<?= $lot['id'] ?>" hidden>
      <div class="fp-detail-photo<?= $lot['cover'] ? '' : ' is-empty' ?>">
        <?php if ($lot['cover']): ?><img src="<?= e($lot['image']) ?>" alt="" loading="lazy"><?php else: ?><span class="lot-row-mark">P</span><?php endif; ?>
        <button type="button" class="fp-close" data-detail-close aria-label="Close"><?= icon('x', 16) ?></button>
      </div>
      <div class="fp-detail-body">
        <div class="fp-detail-tags"><?= verified_badge($lot) ?><?= state_badge($lot) ?></div>
        <h2><?= e($lot['name']) ?></h2>
        <p class="fp-detail-addr"><?= icon('pin', 14) ?><?= e($lot['address']) ?>, <?= e($lot['area']) ?></p>
        <p class="fp-detail-rating"><?= $lot['rating'] !== null ? stars((int)round($lot['rating'])) . ' <b>' . number_format($lot['rating'], 1) . '</b> · ' . $lot['review_count'] . ' review' . ($lot['review_count'] === 1 ? '' : 's') : '<span class="muted">No reviews yet</span>' ?></p>
        <?= occupancy($lot) ?>
        <dl class="fp-detail-facts">
          <div><dt>Rates</dt><dd><?= rate_summary($lot) ?></dd></div>
          <div><dt>Hours</dt><dd><?= e(hours_label($lot)) ?></dd></div>
          <div><dt>Type</dt><dd><?= e($lot['lot_type']) ?></dd></div>
          <?php if ($lot['amenities']): ?><div><dt>Amenities</dt><dd><?= e(implode(', ', array_map(static fn($c) => $names[$c] ?? $c, $lot['amenities']))) ?></dd></div><?php endif; ?>
          <?php if ($lot['contact_phone']): ?><div><dt>Contact</dt><dd><?= e($lot['contact_phone']) ?></dd></div><?php endif; ?>
        </dl>
        <div class="fp-detail-actions">
          <a class="btn btn-primary" href="<?= e(url('lot', ['id' => $lot['id']])) ?>">View Details</a>
          <?php if ($res): ?><a class="btn" href="<?= e(url('reserve', ['lot' => $lot['id']])) ?>"><?= icon('calendar', 16) ?>Reserve</a><?php endif; ?>
          <a class="btn" target="_blank" rel="noopener" href="<?= e(directions_url($lot)) ?>"><?= icon('nav', 16) ?>Directions</a>
          <button type="button" class="btn btn-icon fav-btn fav-inline" data-save="<?= $lot['id'] ?>" aria-pressed="false" title="Save"><?= icon('heart', 16) ?><span class="sr-only">Save</span></button>
        </div>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="fp-results" aria-label="Results">
  <div class="fp-results-head"><h2><?= $filtered ? 'Matching parking' : 'All parking businesses' ?></h2><span class="muted small"><?= count($lots) ?> found · tap a map icon to find one on the map</span></div>
  <?php if (!$lots && query('saved') === '1' && query('ids') === ''): ?><div class="panel"><?= empty_state('No saved parking yet', 'Tap the heart on a parking business to save it on this device.') ?></div>
  <?php elseif (!$lots): ?><div class="panel"><?= empty_state('No results', 'Remove a filter or search another barangay.', $filtered ? '<a class="btn" href="' . e(url('find')) . '">Clear Filters</a>' : '') ?></div>
  <?php else: ?><div class="fp-grid"><?php foreach ($lots as $lot): ?><?= partial('lot_row', ['lot' => $lot, 'vehicle' => $vehicle]) ?><?php endforeach; ?></div><?php endif; ?>
</section>
