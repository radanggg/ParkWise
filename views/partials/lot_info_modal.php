<?php
/**
 * A business's details as a pop-up on Find Parking (a card's name, its Details button or its pin on the map): a dark
 * header with free spaces, operating hours, Save and the name and location above a photo slideshow, then the rates as a
 * list, vehicles and amenities and the latest review. The foot has Directions and Reserve a Space. Guests are asked to sign in to reserve; a
 * customer's Reserve a Space shows the reservation form (reserve_dialog) inside this pop-up, with Back to Details.
 * @var array $lot; ?string $vehicle; ?array $review latest review; array $names amenity code => name; array $photos image paths;
 *      bool $guest; bool $canReserve
 */
$id = (int)$lot['id'];
$free = $lot['available'];
$res = reservable_types($lot);
$canReserve = $canReserve ?? false;
$photos = ($photos ?? []) ?: array_filter([$lot['cover'] ?? null]);
$peso = static fn($v): string => '₱' . rtrim(rtrim(number_format((float)$v, 2), '0'), '.');
$flat = $lot['rates'] && !array_filter($lot['rates'], static fn($r) => (int)$r['initial_hours'] !== 1 || (float)$r['initial_fee'] !== (float)$r['hourly_rate']);
$notes = ['Charged per hour or fraction thereof.'];
foreach ($lot['rates'] as $t => $r) {
    if ((int)($r['grace_minutes'] ?? 0) > 0) $notes['grace'] = 'No pay until ' . (int)$r['grace_minutes'] . ' minutes.';
    if ($r['daily_max'] !== null) $notes[] = VEHICLE_PLURALS[$t] . ': at most ' . $peso($r['daily_max']) . ' per 24 hours.';
}
?>
<dialog class="modal lot-pop" id="lotInfo-<?= $id ?>" aria-labelledby="lotInfoName-<?= $id ?>">
  <div class="lot-pop-hero<?= $photos ? ' has-photo' : '' ?>">
  <header class="lot-pop-media<?= $photos ? '' : ' is-empty' ?>"<?= count($photos) > 1 ? ' data-slides' : '' ?>>
    <?php if ($photos): ?>
      <div class="lot-pop-slides" data-slides-track tabindex="0" aria-label="Photos of <?= e($lot['name']) ?>">
        <?php foreach (array_values($photos) as $i => $p): ?><img src="<?= e(lot_image_url($p)) ?>" alt="<?= e($lot['name']) ?>, photo <?= $i + 1 ?> of <?= count($photos) ?>" loading="lazy"><?php endforeach; ?>
      </div>
      <?php if (count($photos) > 1): ?>
        <button type="button" class="lot-pop-arrow is-prev" data-slide="-1" aria-label="Previous photo"><?= icon('back', 16) ?></button>
        <button type="button" class="lot-pop-arrow is-next" data-slide="1" aria-label="Next photo"><?= icon('back', 16) ?></button>
        <span class="lot-pop-count" aria-hidden="true"><b data-slide-index>1</b> / <?= count($photos) ?></span>
      <?php endif; ?>
    <?php else: ?>
      <span class="lot-pop-noimg"><?= icon('building', 30) ?><small>No photos yet</small></span>
    <?php endif; ?>
  </header>
  <div class="lot-pop-head">
    <div class="lot-pop-head-row">
      <div class="lot-pop-status">
        <span class="lot-pop-free<?= $free > 0 ? '' : ' is-full' ?>"><i aria-hidden="true"></i><?= $free > 0 ? '<b ' . live($lot, 'available') . '>' . $free . '</b> spaces free' : 'Currently Full' ?></span>
        <span class="lot-pop-hours"><?= icon('clock', 15) ?><span><?= e(hours_label($lot)) ?></span><?= state_badge($lot) ?></span>
        <?= freshness($lot) ?>
      </div>
      <button type="button" class="fav-btn fav-inline lot-pop-fav" data-save="<?= $id ?>" aria-pressed="false" title="Save"><?= icon('heart', 17) ?><span class="sr-only">Save</span></button>
      <button type="button" class="lot-pop-close" data-close aria-label="Close"><?= icon('x', 16) ?></button>
    </div>
    <div class="lot-pop-title">
      <h2 id="lotInfoName-<?= $id ?>"><span class="lot-pop-p" aria-hidden="true">P</span><?= e($lot['name']) ?> <?= verified_badge($lot) ?></h2>
      <p class="lot-pop-loc"><?= icon('pin', 15) ?><span><?= e($lot['address']) ?>, <?= e($lot['area']) ?></span></p>
    </div>
  </div>
  </div>
  <div class="lot-pop-scroll">
  <div class="lot-pop-body">
    <section>
      <div class="lot-pop-label-row"><h3 class="lot-pop-label">Rates</h3><?php if ($flat): ?><small>Same rate for first &amp; succeeding hrs</small><?php endif; ?></div>
      <?php if (!$lot['rates']): ?><p class="muted">Rates not set</p><?php else: ?>
      <ul class="lot-pop-rates">
        <?php foreach ($lot['rates'] as $t => $r): $hrs = (int)$r['initial_hours']; ?>
        <li>
          <span class="lot-pop-rate-icon"><?= icon(VEHICLE_ICONS[$t], 18) ?></span>
          <div class="grow"><b><?= e(VEHICLE_PLURALS[$t]) ?></b><small><span <?= live($lot, 'available@' . $t) ?>><?= (int)$r['available'] ?></span> spaces free</small></div>
          <div class="lot-pop-price"><b><?= e($peso($r['initial_fee'])) ?></b><small>1st <?= $hrs === 1 ? 'hr' : $hrs . ' hrs' ?></small><i aria-hidden="true">•</i><b><?= e($peso($r['hourly_rate'])) ?></b><small>/hr after</small></div>
        </li>
        <?php endforeach; ?>
      </ul>
      <p class="lot-pop-foot-note"><?= e('*' . implode(' ', $notes)) ?></p>
      <?php endif; ?>
    </section>
    <section>
      <h3 class="lot-pop-label">Vehicles &amp; Amenities</h3>
      <div class="lot-pop-tags">
        <?php foreach (array_keys($lot['rates']) as $t): ?><span class="lot-pop-tag is-blue"><?= icon(VEHICLE_ICONS[$t], 15) ?><?= e(VEHICLE_PLURALS[$t]) ?> Allowed</span><?php endforeach; ?>
        <?php foreach ($lot['amenities'] as $c): ?><span class="lot-pop-tag"><?= icon(AMENITY_ICONS[$c] ?? 'check', 15) ?><?= e($names[$c] ?? $c) ?></span><?php endforeach; ?>
      </div>
    </section>
    <div class="lot-pop-review">
      <div><b>Recent Driver Review</b><?php if ($review): ?><span><?= e($review['reviewer_name']) ?> · <?= (int)$review['rating'] ?>.0★</span><?php endif; ?></div>
      <p><?= $review ? '“' . e(mb_strimwidth((string)$review['comment'], 0, 220, '…')) . '”' : 'No reviews yet. Drivers can rate a paid visit with its receipt.' ?></p>
    </div>
    <?php if ($guest): ?>
      <p class="lot-pop-note"><?= icon('info', 16) ?><span><b>Continue as a walk-in:</b> no account is needed to drive in while spaces are open. Signing in lets you <b>reserve a space ahead</b><?= $res ? '' : ' at businesses that take reservations' ?>.</span></p>
    <?php elseif ($canReserve): ?>
      <p class="lot-pop-note"><?= icon('info', 16) ?><span><b>Reserve ahead:</b> your space is held from <?= RESERVATION_LEAD_MINUTES ?> minutes before you arrive. No prepayment: you pay the usual rate when you leave<?= (float)$lot['reservation_fee'] > 0 ? ', plus a ' . e(money($lot['reservation_fee'])) . ' reservation fee' : '' ?>.</span></p>
    <?php endif; ?>
  </div>
  <?php if ($canReserve): ?><div class="lot-pop-reserve" data-reserve-slot hidden><button type="button" class="link-btn" data-reserve-back><?= icon('back', 15) ?>Back to Details</button></div><?php endif; ?>
  </div>
  <footer class="lot-pop-foot">
    <a class="btn lot-pop-dir" title="Directions" target="_blank" rel="noopener" href="<?= e(directions_url($lot)) ?>"><?= icon('nav', 16) ?><span>Directions</span></a>
    <?php if ($guest && $res && $free > 0): ?><a class="btn btn-primary" href="<?= e(url('reserve', ['lot' => $id])) ?>">Sign In to Reserve a Slot</a>
    <?php elseif (!$guest && $canReserve): ?><button type="button" class="btn btn-primary" data-reserve="<?= $id ?>"><?= icon('calendar', 16) ?>Reserve a Space</button>
    <?php elseif ($guest && $res): ?><?= reserve_blocked_button('Full Right Now') ?>
    <?php else: ?><?= reserve_blocked_button(reserve_blocked_reason($lot) ?? 'No Reservations Here') ?><?php endif; ?>
  </footer>
</dialog>
