<?php
/**
 * Find Parking for a signed-in user: the map fills the page inside the account layout, with a floating card for
 * search and results. The heart button switches the card to the saved parking list (Saved Parking lives here).
 * @var array $lots, $areas, $amenityFilter, $mapData, $reservable, $upcoming, $myVehicles, $savedLots; ?string $vehicle; bool $showSaved
 */
$toggleIcons = ['open' => 'clock', 'h24' => 'calendar', 'space' => 'car', 'rated' => 'star'];
$filtered = query('q') !== '' || $vehicle || query('area') !== '' || query('max_rate') !== '' || $amenityFilter || query('sort') !== ''
    || array_filter(array_keys(FIND_TOGGLES), static fn($k) => query($k) === '1');
$account = is_customer();
$amenity = $amenityFilter[0] ?? '';
?>
<div class="explorer">
  <section class="explorer-map" aria-label="Parking map">
    <?= partial('parking_map', ['mapData' => $mapData, 'class' => 'map-fill', 'overlay' => true, 'red' => true]) ?>
    <button type="button" class="explorer-locate" data-locate><?= icon('nav', 17) ?><span>Near Me</span></button>
    <p class="explorer-note" data-locate-note hidden role="status"></p>
  </section>

  <aside class="explorer-panel" aria-label="Search and results" data-explorer data-view="<?= $showSaved && $account ? 'saved' : 'search' ?>">
    <div class="explorer-view" data-explorer-view="search">
      <form class="explorer-form" method="get" action="index.php" role="search" data-auto-filter>
        <input type="hidden" name="r" value="find">
        <div class="explorer-greet">
          <div><p class="eyebrow">Find Parking · Zamboanga City</p>
            <h1><?= $account ? 'Where to, ' . e(current_user()['first_name']) . '?' : 'Find a parking space' ?></h1></div>
          <?php if ($account): ?><button type="button" class="saved-toggle" data-explorer-show="saved" title="Saved parking" aria-label="Saved parking"><?= icon('heart', 18) ?><b data-saved-count-badge><?= count($savedLots) ?: '' ?></b></button><?php endif; ?>
        </div>
        <label class="explorer-input"><?= icon('search', 18) ?><span class="sr-only">Search</span>
          <input name="q" value="<?= e(query('q')) ?>" placeholder="Business, street or barangay" autocomplete="off">
          <button class="explorer-go" title="Search" aria-label="Search"><?= icon('arrow', 18) ?></button>
        </label>
        <div class="vehicle-switch" role="radiogroup" aria-label="Vehicle">
          <label><input type="radio" name="vehicle" value="" <?= $vehicle ? '' : 'checked' ?>><span><?= icon('grid', 16) ?>Any</span></label>
          <?php foreach (VEHICLE_CLASSES as $t): ?>
            <label><input type="radio" name="vehicle" value="<?= e($t) ?>" <?= $vehicle === $t ? 'checked' : '' ?>><span><?= icon(VEHICLE_ICONS[$t], 16) ?><?= e(VEHICLE_PLURALS[$t]) ?><?php if (isset($myVehicles[$t])): ?><small title="Your vehicle"><?= e($myVehicles[$t]) ?></small><?php endif; ?></span></label>
          <?php endforeach; ?>
        </div>
        <div class="explorer-selects">
          <label><span>Amenity</span><select name="amenity[]"><option value="">Any amenity</option><?php foreach (amenities() as $code => $name): ?><option value="<?= e($code) ?>" <?= $amenity === $code ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?></select></label>
          <label><span>Barangay</span><select name="area"><option value="">All barangays</option><?php foreach ($areas as $a): ?><option value="<?= (int)$a['id'] ?>" <?= query('area') === (string)$a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?> (<?= (int)$a['lots'] ?>)</option><?php endforeach; ?></select></label>
          <label><span>Hourly rate</span><select name="max_rate"><option value="">Any rate</option><?php foreach (RATE_LIMITS as $r): ?><option value="<?= $r ?>" <?= query('max_rate') === (string)$r ? 'selected' : '' ?>>Up to ₱<?= $r ?>/hr</option><?php endforeach; ?></select></label>
          <label><span>Sort by</span><select name="sort"><?php foreach (['' => 'Nearest', 'available' => 'Most available', 'rate' => 'Lowest rate', 'rating' => 'Highest rated'] as $k => $l): ?><option value="<?= $k ?>" <?= query('sort') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
        </div>
        <div class="explorer-chips" role="group" aria-label="Quick filters">
          <?php if (!$account): ?><input type="hidden" name="ids" value="<?= e(query('ids')) ?>" data-saved-ids><?php endif; ?>
          <?php foreach (FIND_TOGGLES as $k => $label): ?><label class="filter-chip"><input type="checkbox" name="<?= $k ?>" value="1" <?= query($k) === '1' ? 'checked' : '' ?>><span><?= icon($toggleIcons[$k], 14) ?><?= e($label) ?></span></label><?php endforeach; ?>
        </div>
      </form>

      <div class="explorer-scroll">
        <?php foreach ($upcoming as $r): $arrival = strtotime($r['arrival_at']); $until = $arrival > time() ? $arrival : strtotime($r['expires_at']); ?>
          <a class="explorer-ticket" href="<?= e(url('customer/reservation', ['id' => $r['id']])) ?>">
            <span class="explorer-ticket-icon"><?= icon('calendar', 18) ?></span>
            <span class="grow"><small>Your reservation · <?= e($r['code']) ?></small><b><?= e($r['lot_name']) ?></b>
              <span class="countdown"><?= $arrival > time() ? 'Arrive in' : 'Held for' ?> <b data-until="<?= $until ?>"><?= e(countdown_label($until - time())) ?></b> · <?= e(when($r['arrival_at'], 'M j, g:i A')) ?></span></span>
            <?= icon('arrow', 16) ?>
          </a>
        <?php endforeach; ?>
        <div class="explorer-summary">
          <p><b><?= count($lots) ?></b> <?= count($lots) === 1 ? 'parking business' : 'parking businesses' ?><?= $vehicle ? ' for ' . e(strtolower(VEHICLE_PLURALS[$vehicle])) : '' ?></p>
          <?php if ($filtered): ?><a class="link-btn" href="<?= e(url('find')) ?>"><?= icon('x', 14) ?>Clear filters</a><?php endif; ?>
        </div>
        <?php if (!$lots): ?>
          <?= empty_state('No parking found', 'Remove a filter or search another barangay.', $filtered ? '<a class="btn btn-sm" href="' . e(url('find')) . '">Clear Filters</a>' : '') ?>
        <?php else: ?>
          <div class="explorer-results" data-distance-list="<?= query('sort') === '' ? 'sort' : 'label' ?>">
            <?php foreach ($lots as $lot): ?><?= partial('explorer_card', ['lot' => $lot, 'vehicle' => $vehicle, 'canReserve' => $reservable[$lot['id']] ?? false]) ?><?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($account): ?>
    <div class="explorer-view" data-explorer-view="saved">
      <div class="explorer-form saved-head">
        <button type="button" class="btn btn-sm" data-explorer-show="search"><?= icon('back', 16) ?>Back to Find Parking</button>
        <div class="explorer-greet"><div><p class="eyebrow">Your list</p><h1>Saved Parking</h1></div><span class="saved-toggle is-on" aria-hidden="true"><?= icon('heart', 18) ?></span></div>
        <p class="muted small">Businesses you saved with the heart, on every device you sign in to.</p>
      </div>
      <div class="explorer-scroll">
        <?php if (!$savedLots): ?>
          <?= empty_state('No saved parking yet', 'Tap the heart on a parking business to keep it here.', '<button type="button" class="btn btn-sm" data-explorer-show="search">Find Parking</button>') ?>
        <?php else: ?>
          <div class="explorer-results" data-saved-list>
            <?php foreach ($savedLots as $lot): ?><?= partial('explorer_card', ['lot' => $lot, 'vehicle' => null, 'canReserve' => is_customer() && $lot['owner_id'] !== uid() && reservable_types($lot) !== []]) ?><?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </aside>
</div>
