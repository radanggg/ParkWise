<?php
/**
 * Quick pills of Find Parking (Has Space, Open Now and, for guests, Saved on this device) and the button that opens the
 * Filters pop-up with how many of its filters are on. Shared by the guest and signed-in pages.
 * @var array $amenityFilter; bool $savedPill
 */
$filterCount = find_popup_filter_count($amenityFilter);
?>
<div class="pill-row">
  <div class="pill-group">
    <label class="pill"><input type="checkbox" name="space" value="1" <?= query('space') === '1' ? 'checked' : '' ?>><span><?= icon('check', 14) ?>Has Space</span></label>
    <label class="pill"><input type="checkbox" name="open" value="1" <?= query('open') === '1' ? 'checked' : '' ?>><span><?= icon('clock', 14) ?>Open Now</span></label>
    <?php if (!empty($savedPill)): ?>
      <label class="pill"><input type="checkbox" name="saved" value="1" <?= query('saved') === '1' ? 'checked' : '' ?>><span><?= icon('heart', 14) ?>Saved<span data-saved-count></span></span></label>
      <input type="hidden" name="ids" value="<?= e(query('ids')) ?>" data-saved-ids>
    <?php endif; ?>
  </div>
  <button type="button" class="pill-btn<?= $filterCount ? ' is-on' : '' ?>" data-open="findFilters"><?= icon('sliders', 14) ?>Filters<?= $filterCount ? " ($filterCount)" : '' ?></button>
</div>
