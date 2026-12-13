<?php
/**
 * Compact result card of Find Parking, for guests and signed-in users: free spaces, rating and state on top, the name and
 * address, then the hourly rate and the action. Clicking the card finds the business on the map.
 * Details opens the business in its pop-up (lot_info_modal) and Reserve the reservation pop-up (reserve_dialog).
 * @var array $lot; ?string $vehicle figures for one vehicle type; bool $guest; bool $canReserve
 */
$vehicle = $vehicle ?? null;
$guest = $guest ?? false;
$canReserve = $canReserve ?? false;
$fig = $vehicle !== null ? $lot['rates'][$vehicle] : null;
$suffix = $vehicle !== null ? "@$vehicle" : '';
$free = $fig ? $fig['available'] : $lot['available'];
$rate = lot_rate($lot, $vehicle);
$href = url('lot', ['id' => $lot['id']]);
$onMap = $lot['has_location'] && config('maptiler_key') !== '';
?>
<article class="fc" data-lot-card="<?= $lot['id'] ?>" data-lat="<?= e($lot['latitude']) ?>" data-lng="<?= e($lot['longitude']) ?>"<?= $onMap ? ' data-show-on-map="' . $lot['id'] . '"' : '' ?>>
  <div class="fc-top">
    <div class="fc-main">
      <div class="fc-tags">
        <span class="fc-free<?= $free > 0 ? '' : ' is-full' ?>"><i aria-hidden="true"></i><b <?= live($lot, 'available' . $suffix) ?>><?= $free ?></b> free</span>
        <?php if ($lot['rating'] !== null): ?><span class="fc-rating"><?= icon('star', 12) ?><?= number_format($lot['rating'], 1) ?></span><?php endif; ?>
        <span class="fc-dot" aria-hidden="true">•</span><span class="fc-state tone-<?= e($lot['state_tone']) ?>"><?= e($lot['is_24h'] && $lot['state'] === 'Open' ? 'Open 24h' : $lot['state']) ?></span>
      </div>
      <h3><a href="<?= e($href) ?>"><?= e($lot['name']) ?></a> <?= verified_badge($lot) ?></h3>
      <p class="fc-sub"><?= e($lot['address']) ?> · <?= e($lot['area']) ?><span hidden> · <b data-distance></b></span></p>
    </div>
    <button type="button" class="fav-btn fav-inline fc-fav" data-save="<?= $lot['id'] ?>" aria-pressed="false" title="Save"><?= icon('heart', 15) ?><span class="sr-only">Save</span></button>
  </div>
  <div class="fc-foot">
    <div class="fc-rate"><?php if ($rate): ?><b>₱<?= e(rtrim(rtrim(number_format((float)$rate['hourly_rate'], 2), '0'), '.')) ?></b><small>/hr</small><?php if (count($lot['rates']) > 1 && !$vehicle): ?><small class="fc-more"> · <?= e(implode(' & ', array_map(static fn($t) => strtolower(VEHICLE_PLURALS[$t]), array_keys($lot['rates'])))) ?></small><?php endif; ?><?php else: ?><small>Rates not set</small><?php endif; ?></div>
    <div class="fc-actions">
      <?php if ($guest): ?>
        <button type="button" class="btn btn-sm btn-primary" data-open="lotInfo-<?= $lot['id'] ?>">View &amp; Reserve</button>
      <?php elseif ($canReserve): ?>
        <button type="button" class="btn btn-sm" data-open="lotInfo-<?= $lot['id'] ?>">Details</button>
        <button type="button" class="btn btn-sm btn-primary" data-reserve="<?= $lot['id'] ?>">Reserve</button>
      <?php else: ?>
        <button type="button" class="btn btn-sm btn-primary" data-open="lotInfo-<?= $lot['id'] ?>">View Details</button>
      <?php endif; ?>
    </div>
  </div>
</article>
