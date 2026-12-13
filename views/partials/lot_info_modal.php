<?php
/**
 * A business's details as a pop-up on Find Parking (a card's Details button or its pin on the map): free spaces, rate,
 * rating, hours, rates, vehicles and amenities, and the latest review. Guests are asked to sign in to reserve; a customer
 * reserves in the reservation pop-up (reserve_dialog) without leaving the page.
 * @var array $lot; ?string $vehicle; ?array $review latest review; array $names amenity code => name; bool $guest; bool $canReserve
 */
$free = $lot['available'];
$rate = lot_rate($lot, $vehicle ?? null);
$res = reservable_types($lot);
$canReserve = $canReserve ?? false;
?>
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
      <div><b>Recent Driver Review</b><?php if ($review): ?><span><?= e($review['reviewer_name']) ?> · <?= (int)$review['rating'] ?>.0★</span><?php endif; ?></div>
      <p><?= $review ? '“' . e(mb_strimwidth((string)$review['comment'], 0, 220, '…')) . '”' : 'No reviews yet. Drivers can rate a paid visit with its receipt.' ?></p>
    </div>
    <?php if ($guest): ?>
      <p class="lot-pop-note"><?= icon('info', 16) ?><span><b>Continue as a walk-in:</b> no account is needed to drive in while spaces are open. Signing in lets you <b>reserve a space ahead</b><?= $res ? '' : ' at businesses that take reservations' ?>.</span></p>
    <?php elseif ($canReserve): ?>
      <p class="lot-pop-note"><?= icon('info', 16) ?><span><b>Reserve ahead:</b> your space is held from <?= RESERVATION_LEAD_MINUTES ?> minutes before you arrive. No prepayment: you pay the usual rate when you leave.</span></p>
    <?php endif; ?>
  </div>
  <footer class="lot-pop-foot">
    <button type="button" class="btn" data-close>Back to Map</button>
    <a class="btn" href="<?= e(url('lot', ['id' => $lot['id']])) ?>">Full Details</a>
    <?php if ($guest && $res && $free > 0): ?><a class="btn btn-primary" href="<?= e(url('reserve', ['lot' => $lot['id']])) ?>">Sign In to Reserve Space</a>
    <?php elseif (!$guest && $canReserve): ?><button type="button" class="btn btn-primary" data-reserve="<?= $lot['id'] ?>"><?= icon('calendar', 16) ?>Reserve a Space</button>
    <?php elseif ($guest || !$res): ?><span class="btn is-disabled"><?= $res ? 'No Spaces Available' : 'No Reservations Here' ?></span><?php endif; ?>
  </footer>
</dialog>
