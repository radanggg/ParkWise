<?php
/**
 * Find Parking for a signed-in user: the map fills the page inside the account layout, with a floating search and
 * results panel. Guests get public/find. @var array $lots, $areas, $amenityFilter, $mapData, $reservable, $upcoming, $myVehicles; ?string $vehicle
 */
$toggleIcons = ['open' => 'clock', 'h24' => 'calendar', 'space' => 'car', 'rated' => 'star'];
$more = array_filter([query('area') !== '', query('max_rate') !== '', $amenityFilter !== [], query('sort') !== '']);
$filtered = query('q') !== '' || $vehicle || $more || query('saved') === '1' || array_filter(array_keys(FIND_TOGGLES), static fn($k) => query($k) === '1');
$account = is_customer();
$noSaved = query('saved') === '1' && ($account ? !favorite_ids(uid()) : query('ids') === '');
?>
<div class="explorer">
  <section class="explorer-map" aria-label="Parking map">
    <?= partial('parking_map', ['mapData' => $mapData, 'class' => 'map-fill', 'overlay' => true]) ?>
    <button type="button" class="explorer-locate" data-locate><?= icon('nav', 17) ?><span>Near Me</span></button>
    <p class="explorer-note" data-locate-note hidden role="status"></p>
  </section>

  <aside class="explorer-panel" aria-label="Search and results">
    <form class="explorer-form" method="get" action="index.php" role="search" data-auto-filter>
      <input type="hidden" name="r" value="find">
      <div class="explorer-greet">
        <p class="eyebrow">Find Parking · Zamboanga City</p>
        <h1><?= $account ? 'Where to, ' . e(current_user()['first_name']) . '?' : 'Find a parking space' ?></h1>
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
      <div class="explorer-chips" role="group" aria-label="Filters">
        <label class="filter-chip"><input type="checkbox" name="saved" value="1" <?= query('saved') === '1' ? 'checked' : '' ?>><span><?= icon('heart', 14) ?>Saved<span data-saved-count></span></span></label>
        <?php if (!$account): ?><input type="hidden" name="ids" value="<?= e(query('ids')) ?>" data-saved-ids><?php endif; ?>
        <?php foreach (FIND_TOGGLES as $k => $label): ?><label class="filter-chip"><input type="checkbox" name="<?= $k ?>" value="1" <?= query($k) === '1' ? 'checked' : '' ?>><span><?= icon($toggleIcons[$k], 14) ?><?= e($label) ?></span></label><?php endforeach; ?>
      </div>
      <details class="explorer-more" <?= $more ? 'open' : '' ?>>
        <summary><?= icon('sliders', 16) ?>More Filters<?php if ($more): ?><span class="explorer-more-count"><?= count($more) ?></span><?php endif; ?><?= icon('chevron', 16) ?></summary>
        <div class="explorer-more-body">
          <div class="explorer-selects">
            <label><span>Barangay</span><select name="area"><option value="">All barangays</option><?php foreach ($areas as $a): ?><option value="<?= (int)$a['id'] ?>" <?= query('area') === (string)$a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?> (<?= (int)$a['lots'] ?>)</option><?php endforeach; ?></select></label>
            <label><span>Hourly rate</span><select name="max_rate"><option value="">Any rate</option><?php foreach (RATE_LIMITS as $r): ?><option value="<?= $r ?>" <?= query('max_rate') === (string)$r ? 'selected' : '' ?>>Up to ₱<?= $r ?>/hr</option><?php endforeach; ?></select></label>
            <label><span>Sort by</span><select name="sort"><?php foreach (['' => 'Nearest', 'available' => 'Most available', 'rate' => 'Lowest rate', 'rating' => 'Highest rated'] as $k => $l): ?><option value="<?= $k ?>" <?= query('sort') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
          </div>
          <p class="explorer-label">Amenities</p>
          <div class="explorer-chips"><?php foreach (amenities() as $code => $name): ?><label class="filter-chip"><input type="checkbox" name="amenity[]" value="<?= e($code) ?>" <?= in_array($code, $amenityFilter, true) ? 'checked' : '' ?>><span><?= icon(amenity_icon($code), 14) ?><?= e($name) ?></span></label><?php endforeach; ?></div>
        </div>
      </details>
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
      <?php if ($noSaved): ?>
        <?= empty_state('No saved parking yet', $account ? 'Tap the heart on a parking business to save it to your account.' : 'Tap the heart on a parking business to save it on this device.') ?>
      <?php elseif (!$lots): ?>
        <?= empty_state('No parking found', 'Remove a filter or search another barangay.', $filtered ? '<a class="btn btn-sm" href="' . e(url('find')) . '">Clear Filters</a>' : '') ?>
      <?php else: ?>
        <div class="explorer-results" data-distance-list="<?= query('sort') === '' ? 'sort' : 'label' ?>">
          <?php foreach ($lots as $lot): ?><?= partial('explorer_card', ['lot' => $lot, 'vehicle' => $vehicle, 'canReserve' => $reservable[$lot['id']] ?? false]) ?><?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </aside>
</div>
