<?php
/**
 * Find Parking for guests: a discovery panel on the left (search, vehicle type, quick pills, Filters pop-up, sort and
 * the result cards) and the map on the right. A red pin or "View & Reserve" opens the business in a pop-up.
 * Owner sign-up is not offered here: owners start as customers and apply from their account.
 * @var array $lots, $areas, $amenityFilter, $mapData, $latestReviews; ?string $vehicle
 */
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
        <?= partial('find_pills', ['amenityFilter' => $amenityFilter, 'savedPill' => true]) ?>
      </div>
      <?= partial('find_filters', ['areas' => $areas, 'amenityFilter' => $amenityFilter, 'vehicle' => $vehicle, 'count' => count($lots)]) ?>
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

<?php foreach ($lots as $lot): ?><?= partial('lot_info_modal', ['lot' => $lot, 'vehicle' => $vehicle, 'review' => $latestReviews[$lot['id']] ?? null, 'names' => $names, 'photos' => array_slice($lotPhotos[$lot['id']] ?? [], 0, 8), 'guest' => true]) ?><?php endforeach; ?>
