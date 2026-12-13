<?php
/**
 * Find Parking for a signed-in user: the map fills the page inside the account layout, with a floating card for
 * search and results. The heart button switches the card to the saved parking list (Saved Parking lives here).
 * A card's Details button or its pin opens the business in a pop-up, and Reserve the reservation pop-up, so the page stays.
 * @var array $lots, $areas, $amenityFilter, $mapData, $reservable, $upcoming, $myVehicles, $savedLots, $latestReviews; ?string $vehicle;
 *      bool $showSaved; ?array $reserveForm
 */
$filtered = find_is_filtered($vehicle, $amenityFilter);
$account = is_customer();
?>
<div class="explorer">
  <section class="explorer-map" aria-label="Parking map">
    <?= partial('parking_map', ['mapData' => $mapData, 'class' => 'map-fill', 'overlay' => true, 'select' => true]) ?>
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
        <?= partial('find_pills', ['amenityFilter' => $amenityFilter]) ?>
        <?= partial('find_filters', ['areas' => $areas, 'amenityFilter' => $amenityFilter, 'vehicle' => $vehicle, 'count' => count($lots)]) ?>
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
        <?php if (!$lots): ?>
          <?= empty_state('No parking found', 'Remove a filter or search another barangay.', $filtered ? '<a class="btn btn-sm" href="' . e(url('find')) . '">Clear Filters</a>' : '') ?>
        <?php else: ?>
          <div class="explorer-results" data-distance-list="<?= query('sort') === '' ? 'sort' : 'label' ?>">
            <?php foreach ($lots as $lot): ?><?= partial('find_card', ['lot' => $lot, 'vehicle' => $vehicle, 'canReserve' => $reservable[$lot['id']] ?? false]) ?><?php endforeach; ?>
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
            <?php foreach ($savedLots as $lot): ?><?= partial('find_card', ['lot' => $lot, 'vehicle' => null, 'canReserve' => $reservable[$lot['id']] ?? false]) ?><?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </aside>
</div>

<?php $names = amenities(); foreach (array_column([...$lots, ...$savedLots], null, 'id') as $lot): ?>
<?= partial('lot_info_modal', ['lot' => $lot, 'vehicle' => $vehicle, 'review' => $latestReviews[$lot['id']] ?? null, 'names' => $names, 'guest' => false, 'canReserve' => $reservable[$lot['id']] ?? false]) ?>
<?php endforeach; ?>
<?php if ($reserveForm): ?><?= partial('reserve_dialog', ['lots' => [...$lots, ...$savedLots], 'form' => $reserveForm, 'from' => 'find']) ?><?php endif; ?>
