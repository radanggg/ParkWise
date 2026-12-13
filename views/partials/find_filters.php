<?php
/**
 * The results bar (count, Clear, Sort) and the Filters pop-up of Find Parking, inside its GET form: barangay, hourly
 * rate, amenities, open 24 hours and 4 stars. Has Space and Open Now stay as pills on the panel (find_pills). Choices in
 * the pop-up apply with Show Results. Shared by the guest and signed-in pages.
 * @var array $areas, $amenityFilter; ?string $vehicle; int $count
 */
?>
<div class="results-bar">
  <span><b><?= $count ?></b> <?= $count === 1 ? 'parking business' : 'parking businesses' ?><?php if (find_is_filtered($vehicle, $amenityFilter)): ?> · <a href="<?= e(url('find')) ?>">Clear</a><?php endif; ?></span>
  <label class="results-sort">Sort: <select name="sort"><?php foreach (FIND_SORTS as $k => [$label]): ?><option value="<?= $k ?>" <?= query('sort') === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
</div>
<dialog class="modal modal-filters" id="findFilters" aria-labelledby="filtersTitle">
  <div class="modal-head"><div><h2 id="filtersTitle">More Filters</h2><p class="muted small">Narrow down parking in Zamboanga City</p></div><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="filter-sheet">
    <div class="filter-group">
      <label class="filter-title" for="fArea">Barangay</label>
      <select id="fArea" name="area"><option value="">All barangays</option><?php foreach ($areas as $a): ?><option value="<?= (int)$a['id'] ?>" <?= query('area') === (string)$a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?> (<?= (int)$a['lots'] ?>)</option><?php endforeach; ?></select>
    </div>
    <div class="filter-group">
      <label class="filter-title" for="fRate">Hourly Rate</label>
      <select id="fRate" name="max_rate"><option value="">Any rate</option><?php foreach (RATE_LIMITS as $r): ?><option value="<?= $r ?>" <?= query('max_rate') === (string)$r ? 'selected' : '' ?>>₱<?= $r ?>/hr or less</option><?php endforeach; ?></select>
    </div>
    <div class="filter-checks">
      <label class="filter-check"><span>Open 24 Hours</span><input type="checkbox" name="h24" value="1" <?= query('h24') === '1' ? 'checked' : '' ?>></label>
      <label class="filter-check"><span>4★ and Up</span><input type="checkbox" name="rated" value="1" <?= query('rated') === '1' ? 'checked' : '' ?>></label>
    </div>
    <fieldset class="filter-group">
      <legend class="filter-title">Amenities</legend>
      <div class="filter-amenities">
        <?php foreach (amenities() as $code => $name): ?><label class="filter-check filter-check-left"><input type="checkbox" name="amenity[]" value="<?= e($code) ?>" <?= in_array($code, $amenityFilter, true) ? 'checked' : '' ?>><span><?= e($name) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
  </div>
  <div class="modal-foot">
    <a class="btn" href="<?= e(url('find', array_filter(['q' => query('q'), 'vehicle' => (string)$vehicle, 'sort' => query('sort'), 'space' => query('space'), 'open' => query('open'), 'ids' => query('ids'), 'saved' => query('saved')], 'strlen'))) ?>">Clear All</a>
    <button class="btn btn-primary">Apply Filters</button>
  </div>
</dialog>
