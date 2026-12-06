<?php
/** @var array $lot, $types, $prefill; string $minArrival, $maxArrival; ?string $blockedUntil; int $pending; bool $isOwnLot */
$canBook = !$isOwnLot && $types && !$blockedUntil && $pending < MAX_PENDING_PER_ACCOUNT;
$chosen = old('vehicle_type', $prefill['vehicle_type']);
?>
<a class="crumb" href="<?= e(url('lot', ['id' => $lot['id']])) ?>"><?= icon('back', 16) ?><?= e($lot['name']) ?></a>
<?= page_header('Reserve a Space', 'Book up to ' . RESERVATION_MAX_AHEAD_HOURS . ' hours ahead. Your space is held from ' . RESERVATION_LEAD_MINUTES . ' minutes before you arrive.') ?>

<div class="columns">
  <section class="panel">
    <?php if ($isOwnLot): ?>
      <?= empty_state('This is your business', 'You cannot reserve at your own business.') ?>
    <?php elseif (!$types): ?>
      <?= empty_state('Reservations are not available', $lot['name'] . ' does not take reservations right now. You can still walk in.', '<a class="btn btn-light btn-sm" href="' . e(url('lot', ['id' => $lot['id']])) . '">Back to Business</a>') ?>
    <?php else: ?>
      <div class="panel-head"><h2>Reservation Details</h2></div>
      <div class="panel-body">
      <?php if ($blockedUntil): ?><div class="alert alert-red"><span><?= icon('info', 16) ?> After <?= NO_SHOW_LIMIT ?> no-shows in <?= NO_SHOW_DAYS ?> days, reservations are paused until <b><?= e(when($blockedUntil)) ?></b>. You can still walk in.</span></div><?php endif; ?>
      <?php if (!$blockedUntil && $pending >= MAX_PENDING_PER_ACCOUNT): ?><div class="alert alert-amber"><span><?= icon('info', 16) ?> You already have <?= $pending ?> upcoming reservations, the most you can hold at once. <a href="<?= e(url('customer/reservations')) ?>">See My Reservations</a></span></div><?php endif; ?>
      <?php if ($error = form_error('reservation')): ?><div class="alert alert-red" role="alert"><span><?= icon('info', 16) ?> <?= e($error) ?></span></div><?php endif; ?>
      <?php if ($canBook): ?><form class="form" method="post" action="<?= e(url('reserve/submit')) ?>"<?= confirm_attrs(['title' => 'Confirm your reservation', 'tone' => 'primary', 'icon' => 'calendar', 'ok' => 'Confirm Reservation',
        'text' => 'Your space is held from ' . RESERVATION_LEAD_MINUTES . ' minutes before you arrive until ' . (int)$lot['reservation_grace'] . ' minutes after. If you do not arrive, it counts as a no-show.',
        'summary' => ['Business' => '=' . $lot['name'], 'Vehicle' => 'vehicle_type', 'Plate Number' => 'plate', 'Arrival' => 'arrival', 'Driver' => 'first_name middle_name last_name', 'Contact Number' => 'phone']]) ?>><?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>">
        <?php if (count($types) > 1): ?>
          <fieldset class="vehicle-pick"><legend>Vehicle Type</legend><div class="segmented"><?php foreach ($types as $t => $n): ?><label><input type="radio" name="vehicle_type" value="<?= e($t) ?>" <?= $chosen === $t ? 'checked' : '' ?> required><span><?= icon(VEHICLE_ICONS[$t], 20) ?><?= e($t) ?><small><b <?= live($lot, "available@$t") ?>><?= $lot['rates'][$t]['available'] ?></b> free now</small></span></label><?php endforeach; ?></div>
            <?php if ($e = form_error('vehicle_type')): ?><p class="field-error"><?= e($e) ?></p><?php endif; ?></fieldset>
        <?php else: ?>
          <input type="hidden" name="vehicle_type" value="<?= e((string)array_key_first($types)) ?>">
          <p class="muted"><?= icon(VEHICLE_ICONS[array_key_first($types)], 16) ?> Reservations here are for <?= e(strtolower(VEHICLE_PLURALS[array_key_first($types)])) ?>.</p>
        <?php endif; ?>
        <div class="form-grid">
          <?= field('plate', 'Plate Number', $prefill['plate'], ['required' => true, 'attrs' => 'maxlength="15" placeholder="ABC 1234" autocomplete="off" autocapitalize="characters"', 'hint' => 'The guard confirms your reservation by this plate.']) ?>
          <?= field('arrival', 'Arrival Time', $prefill['arrival'], ['type' => 'datetime-local', 'required' => true, 'attrs' => 'min="' . e($minArrival) . '" max="' . e($maxArrival) . '" step="300"', 'hint' => 'From ' . RESERVATION_MIN_AHEAD . ' minutes to ' . RESERVATION_MAX_AHEAD_HOURS . ' hours from now. Hours: ' . hours_label($lot) . '.']) ?>
        </div>
        <h3>Driver</h3>
        <?= partial('name_fields', ['values' => ['first' => $prefill['first_name'], 'middle' => $prefill['middle_name'], 'last' => $prefill['last_name']]]) ?>
        <div class="form-grid">
          <?= field('phone', 'Contact Number', $prefill['phone'], ['type' => 'tel', 'required' => true, 'attrs' => 'maxlength="20" autocomplete="tel" placeholder="0917 123 4567"']) ?>
        </div>
        <div class="actions form-actions"><a class="btn" href="<?= e(url('lot', ['id' => $lot['id']])) ?>">Cancel</a><button class="btn btn-primary"><?= icon('calendar') ?>Reserve Space</button></div>
      </form><?php endif; ?></div>
    <?php endif; ?>
  </section>

  <aside>
    <section class="panel"><div class="panel-head"><h2>Availability</h2><?= state_badge($lot) ?></div><div class="panel-body"><?= occupancy($lot, true) ?></div></section>
    <section class="panel"><div class="panel-head"><h2>How It Works</h2></div>
      <ul class="rule-list">
        <li><?= icon('clock', 16) ?><span>Your space is held from <?= RESERVATION_LEAD_MINUTES ?> minutes before your arrival time until <b><?= (int)$lot['reservation_grace'] ?> minutes after</b> it.</span></li>
        <li><?= icon('check', 16) ?><span>At the gate, the guard finds your reservation by its code or your plate number.</span></li>
        <li><?= icon('plus', 16) ?><span>Running late? Extend once by <?= RESERVATION_EXTENSION ?> minutes before the hold ends.</span></li>
        <li><?= icon('x', 16) ?><span>Cancel any time before your arrival time. Free of charge.</span></li>
        <li><?= icon('info', 16) ?><span><?= NO_SHOW_LIMIT ?> no-shows in <?= NO_SHOW_DAYS ?> days pause reservations for <?= NO_SHOW_BLOCK_DAYS ?> days.</span></li>
        <li><?= icon('info', 16) ?><span>A reservation holds a space; it does not prepay. You pay the usual rate when you leave.</span></li>
      </ul>
    </section>
  </aside>
</div>
