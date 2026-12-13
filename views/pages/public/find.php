<?php
/**
 * Find Parking for guests: a discovery panel on the left (search, vehicle type, quick pills, Filters pop-up, sort and
 * the result cards) and the map on the right. A red pin or "View & Reserve" opens the business in a pop-up.
 * Owner sign-up is not offered here: owners start as customers and apply from their account.
 * @var array $lots, $areas, $amenityFilter, $mapData, $latestReviews; ?string $vehicle
 */
$filtered = query('q') !== '' || query('area') !== '' || query('max_rate') !== '' || $vehicle || $amenityFilter || query('saved') === '1'
    || array_filter(array_keys(FIND_TOGGLES), static fn($k) => query($k) === '1');
$filterCount = (query('area') !== '' ? 1 : 0) + (query('max_rate') !== '' ? 1 : 0) + count($amenityFilter) + (query('h24') === '1' ? 1 : 0) + (query('rated') === '1' ? 1 : 0);
$names = amenities();
?>
<div class="gf">
  <aside class="gf-panel" aria-label="Find Parking">
    <form class="gf-form" method="get" action="index.php" role="search" data-auto-filter>
      <input type="hidden" name="r" value="find">
      <div class="gf-controls">
        <p class="eyebrow">Find Parking · Zamboanga City</p>
        <h1>Find Parking</h1>
        <p class="gf-lead">Compare live spaces, rates and reviews across Zamboanga City.</p>
        <label class="gf-search"><?= icon('search', 17) ?><span class="sr-only">Search</span>
          <input name="q" value="<?= e(query('q')) ?>" placeholder="Search business, street or barangay" autocomplete="off">
          <button class="btn btn-primary btn-sm">Search</button>
        </label>
        <div class="vehicle-switch vehicle-switch-row" role="radiogroup" aria-label="Vehicle type">
          <label><input type="radio" name="vehicle" value="" <?= $vehicle ? '' : 'checked' ?>><span><?= icon('grid', 15) ?>Any</span></label>
          <?php foreach (VEHICLE_CLASSES as $t): ?>
            <label><input type="radio" name="vehicle" value="<?= e($t) ?>" <?= $vehicle === $t ? 'checked' : '' ?>><span><?= icon(VEHICLE_ICONS[$t], 15) ?><?= e(VEHICLE_PLURALS[$t]) ?></span></label>
          <?php endforeach; ?>
        </div>
        <div class="pill-row">
          <div class="pill-group">
            <label class="pill"><input type="checkbox" name="space" value="1" <?= query('space') === '1' ? 'checked' : '' ?>><span><?= icon('check', 14) ?>Has Space</span></label>
            <label class="pill"><input type="checkbox" name="open" value="1" <?= query('open') === '1' ? 'checked' : '' ?>><span><?= icon('clock', 14) ?>Open Now</span></label>
            <label class="pill"><input type="checkbox" name="saved" value="1" <?= query('saved') === '1' ? 'checked' : '' ?>><span><?= icon('heart', 14) ?>Saved<span data-saved-count></span></span></label>
            <input type="hidden" name="ids" value="<?= e(query('ids')) ?>" data-saved-ids>
          </div>
          <button type="button" class="pill-btn<?= $filterCount ? ' is-on' : '' ?>" data-open="findFilters"><?= icon('sliders', 14) ?>Filters<?= $filterCount ? " ($filterCount)" : '' ?></button>
        </div>
      </div>
      <div class="results-bar">
        <span><b><?= count($lots) ?></b> <?= count($lots) === 1 ? 'parking business' : 'parking businesses' ?><?php if ($filtered): ?> · <a href="<?= e(url('find')) ?>">Clear</a><?php endif; ?></span>
        <label class="results-sort">Sort: <select name="sort"><?php foreach (FIND_SORTS as $k => [$label]): ?><option value="<?= $k ?>" <?= query('sort') === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
      </div>
      <?= partial('find_filters', ['areas' => $areas, 'amenityFilter' => $amenityFilter, 'vehicle' => $vehicle]) ?>
    </form>

    <div class="gf-list">
      <?php if (!$lots && query('saved') === '1' && query('ids') === ''): ?>
        <div class="gf-empty"><?= empty_state('No saved parking yet', 'Tap the heart on a parking business to save it on this device.') ?></div>
      <?php elseif (!$lots): ?>
        <div class="gf-empty"><?= empty_state('No parking businesses found', 'No parking matches your search or filters.', '<a class="btn btn-primary btn-sm" href="' . e(url('find')) . '">Reset Filters</a>') ?></div>
      <?php else: ?>
        <div class="gf-cards" data-distance-list="<?= query('sort') === '' ? 'sort' : 'label' ?>">
          <?php foreach ($lots as $lot): ?><?= partial('find_card', ['lot' => $lot, 'vehicle' => $vehicle, 'guest' => true]) ?><?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </aside>

  <section class="gf-map" aria-label="Parking map">
    <?= partial('parking_map', ['mapData' => $mapData, 'class' => 'map-fill', 'select' => true, 'ask' => false]) ?>
    <p class="gf-tip"><i aria-hidden="true"></i>Tap any pin to see live spaces, rates and reviews before signing in</p>
    <div class="gf-map-tools">
      <p class="explorer-note gf-note" data-locate-note hidden role="status"></p>
      <button type="button" class="explorer-locate gf-locate" data-locate><?= icon('nav', 16) ?><span>Near Me</span></button>
    </div>
  </section>
</div>

<?php foreach ($lots as $lot): $free = $lot['available']; $rate = lot_rate($lot, $vehicle); $rv = $latestReviews[$lot['id']] ?? null; $res = reservable_types($lot); ?>
<dialog class="modal lot-pop" id="lotInfo-<?= $lot['id'] ?>" aria-labelledby="lotInfoName-<?= $lot['id'] ?>">
  <header class="lot-pop-head">
    <div class="lot-pop-top">
      <span class="lot-pop-free<?= $free > 0 ? '' : ' is-full' ?>"><i aria-hidden="true"></i><?= $free > 0 ? '<b ' . live($lot, 'available') . '>' . $free . '</b> spaces free' : 'Currently Full' ?></span>
      <button type="button" class="lot-pop-close" data-close aria-label="Close"><?= icon('x', 16) ?></button>
    </div>
    <h2 id="lotInfoName-<?= $lot['id'] ?>"><?= e($lot['name']) ?></h2>
    <p><?= e($lot['address']) ?>, <?= e($lot['area']) ?></p>
  </header>
  <div class="lot-pop-body">
    <div class="lot-pop-stats">
      <div><small>Hourly Rate</small><b><?= $rate ? '₱' . e(rtrim(rtrim(number_format((float)$rate['hourly_rate'], 2), '0'), '.')) . '/hr' : '—' ?></b></div>
      <div><small>Driver Rating</small><b><?= $lot['rating'] !== null ? number_format($lot['rating'], 1) . ' ★' : 'New' ?></b></div>
      <div><small>Operating Hours</small><b class="lot-pop-hours"><?= e(hours_label($lot)) ?></b></div>
    </div>
    <div>
      <h3 class="lot-pop-label">Rates</h3>
      <?= rate_summary($lot) ?>
    </div>
    <div>
      <h3 class="lot-pop-label">Vehicles &amp; Amenities</h3>
      <div class="lot-pop-tags">
        <?php foreach (array_keys($lot['rates']) as $t): ?><span class="lot-pop-tag is-blue"><?= e(VEHICLE_PLURALS[$t]) ?> Allowed</span><?php endforeach; ?>
        <?php foreach ($lot['amenities'] as $c): ?><span class="lot-pop-tag"><?= e($names[$c] ?? $c) ?></span><?php endforeach; ?>
      </div>
    </div>
    <div class="lot-pop-review">
      <div><b>Recent Driver Review</b><?php if ($rv): ?><span><?= e($rv['reviewer_name']) ?> · <?= (int)$rv['rating'] ?>.0★</span><?php endif; ?></div>
      <p><?= $rv ? '“' . e(mb_strimwidth((string)$rv['comment'], 0, 220, '…')) . '”' : 'No reviews yet. Drivers can rate a paid visit with its receipt.' ?></p>
    </div>
    <p class="lot-pop-note"><?= icon('info', 16) ?><span><b>Continue as a walk-in:</b> no account is needed to drive in while spaces are open. Signing in lets you <b>reserve a space ahead</b><?= $res ? '' : ' at businesses that take reservations' ?>.</span></p>
  </div>
  <footer class="lot-pop-foot">
    <button type="button" class="btn" data-close>Back to Map</button>
    <a class="btn" href="<?= e(url('lot', ['id' => $lot['id']])) ?>">Full Details</a>
    <?php if ($res && $free > 0): ?><a class="btn btn-primary" href="<?= e(url('reserve', ['lot' => $lot['id']])) ?>">Sign In to Reserve Space</a>
    <?php else: ?><span class="btn is-disabled"><?= $free > 0 ? 'No Reservations Here' : 'No Spaces Available' ?></span><?php endif; ?>
  </footer>
</dialog>
<?php endforeach; ?>
