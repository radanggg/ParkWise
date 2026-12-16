<?php
/**
 * Reserve a Space as a pop-up, shared by Find Parking and the business page. One form serves every business on the page:
 * a [data-reserve="<lot id>"] button fills in the business (app.js) and opens it. After a failed booking the page opens
 * it again with the answers and the errors.
 * @var array $lots businesses on the page; array $form reservation_form(); string $from find|lot; ?int $openLot opens at load
 */
$book = [];
// What a reservation adds to the bill at exit, in words; shown before booking.
$feeNote = static fn(array $l): string => (float)$l['reservation_fee'] > 0 ? 'a ' . money($l['reservation_fee']) . ' reservation fee is added' : 'there is no reservation fee';
foreach ($lots as $l) {
    if ($l['owner_id'] !== uid() && ($types = reservable_types($l))) {
        $book[$l['id']] = ['name' => $l['name'], 'types' => $types, 'grace' => (int)$l['reservation_grace'], 'fee' => $feeNote($l)];
    }
}
// Back from a failed booking: open again on the same business, even when the list no longer shows it.
$retry = old('reserve_form') === '1' ? (int)old('lot_id') : 0;
if ($retry && !isset($book[$retry]) && ($l = find_public_lot($retry)) && $l['owner_id'] !== uid() && ($types = reservable_types($l))) {
    $book[$retry] = ['name' => $l['name'], 'types' => $types, 'grace' => (int)$l['reservation_grace'], 'fee' => $feeNote($l)];
}
$open = $retry ?: (int)($openLot ?? 0);
$open = isset($book[$open]) ? $open : 0;
if (!$book) {
    return;
}
$first = $book[$open ?: array_key_first($book)];
$p = $form['prefill'];
$canBook = !$form['blockedUntil'] && $form['pending'] < MAX_PENDING_PER_ACCOUNT;
$chosen = old('vehicle_type', $p['vehicle_type']);
$me = current_user();
// Asked only when the account has no contact number on file
$askPhone = trim((string)$me['phone']) === '';
?>
<dialog class="modal review-pop res-pop" id="reserveDialog" aria-labelledby="reserveTitle" data-reserve-lots="<?= e(json_encode($book)) ?>"
  data-reserve-pref="<?= e($chosen) ?>" data-reserve-fixed="<?= e($form['fixedType'] ?? '') ?>" data-reserve-lead="<?= RESERVATION_LEAD_MINUTES ?>"<?= $open ? ' data-reserve-open="' . $open . '" data-autoopen' : '' ?>>
  <form class="form" method="post" action="<?= e(url('reserve/submit')) ?>"<?= $canBook ? confirm_attrs(['title' => 'Confirm your reservation', 'tone' => 'primary', 'icon' => 'calendar', 'ok' => 'Confirm Reservation',
    'text' => 'Your space is held from ' . RESERVATION_LEAD_MINUTES . ' minutes before you arrive until ' . $first['grace'] . ' minutes after. When you leave, ' . $first['fee'] . '. If you do not arrive, it counts as a no-show.',
    'summary' => ['Business' => 'lot_name', 'Vehicle' => 'vehicle_type', 'Plate Number' => 'plate', 'Arrival' => 'arrival', 'Driver' => '=' . $me['full_name']] + ($askPhone ? ['Contact Number' => 'phone'] : ['Contact Number' => '=' . $me['phone']])]) : '' ?>>
    <?= csrf_field() ?>
    <input type="hidden" name="reserve_form" value="1">
    <input type="hidden" name="from" value="<?= e($from) ?>">
    <input type="hidden" name="lot_id" value="<?= $open ?: array_key_first($book) ?>">
    <input type="hidden" name="lot_name" value="<?= e($first['name']) ?>">
    <div class="review-pop-head">
      <div><p class="eyebrow">Reserve a Space</p><h2 id="reserveTitle" data-reserve-name><?= e($first['name']) ?></h2></div>
      <button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button>
    </div>
    <div class="review-pop-body">
      <?php if ($form['blockedUntil']): ?>
        <div class="alert alert-red"><span><?= icon('info', 16) ?> After <?= NO_SHOW_LIMIT ?> no-shows in <?= NO_SHOW_DAYS ?> days, reservations are paused until <b><?= e(when($form['blockedUntil'])) ?></b>. You can still walk in.</span></div>
      <?php elseif (!$canBook): ?>
        <div class="alert alert-amber"><span><?= icon('info', 16) ?> You already have <?= $form['pending'] ?> upcoming reservations, the most you can hold at once. <a href="<?= e(url('customer/reservations')) ?>">See My Reservations</a></span></div>
      <?php else: ?>
        <?php if ($error = form_error('reservation')): ?><div class="alert alert-red" role="alert"><span><?= icon('info', 16) ?> <?= e($error) ?></span></div><?php endif; ?>
        <fieldset class="vehicle-pick" data-reserve-pick><legend>Vehicle Type</legend>
          <div class="segmented"><?php foreach (VEHICLE_CLASSES as $t): $n = $first['types'][$t] ?? null; ?>
            <label data-reserve-type="<?= e($t) ?>"<?= $n === null ? ' hidden' : '' ?>><input type="radio" name="vehicle_type" value="<?= e($t) ?>" <?= $chosen === $t && $n !== null ? 'checked' : '' ?><?= $n === null ? ' disabled' : '' ?> required>
              <span><?= icon(VEHICLE_ICONS[$t], 20) ?><?= e($t) ?><small><b data-reserve-free><?= (int)$n ?></b> can be reserved</small></span></label>
          <?php endforeach; ?></div>
          <?php if ($e = form_error('vehicle_type')): ?><p class="field-error"><?= e($e) ?></p><?php endif; ?>
        </fieldset>
        <!-- The vehicle type chosen on Find Parking (or the only one this business takes), shown instead of the picker -->
        <div class="res-vehicle" data-reserve-summary hidden></div>
        <div class="form-grid">
          <?= field('plate', 'Plate Number', $p['plate'], ['required' => true, 'id' => '-r', 'attrs' => 'maxlength="15" pattern="[A-Za-z0-9](?:[ \-]?[A-Za-z0-9]){1,11}" title="2 to 12 letters and numbers, for example ABC 1234" placeholder="ABC 1234" autocomplete="off" autocapitalize="characters"', 'hint' => 'The guard confirms your reservation by this plate.']) ?>
          <?= field('arrival', 'Arrival Time', $p['arrival'], ['type' => 'datetime-local', 'required' => true, 'id' => '-r', 'attrs' => 'min="' . e($form['minArrival']) . '" max="' . e($form['maxArrival']) . '" step="300"', 'hint' => 'From ' . RESERVATION_MIN_AHEAD . ' minutes to ' . RESERVATION_MAX_AHEAD_HOURS . ' hours from now.']) ?>
        </div>
        <?php if ($askPhone): ?>
          <?= field('phone', 'Contact Number', $p['phone'], ['type' => 'tel', 'required' => true, 'id' => '-r', 'attrs' => 'maxlength="20" autocomplete="tel" placeholder="0917 123 4567"', 'hint' => 'Your account has no contact number yet. The guard may call it.']) ?>
        <?php else: ?>
          <p class="res-driver"><?= icon('user', 15) ?><span>Reserved for <b><?= e($me['full_name']) ?></b> · <?= e($me['phone']) ?></span><a href="<?= e(url('settings')) ?>">Change</a></p>
        <?php endif; ?>
        <?php foreach (['first_name', 'last_name', 'phone'] as $k): if ($e = form_error($k)): ?><p class="field-error"><?= e($e) ?></p><?php endif; endforeach; ?>
        <p class="res-pop-note"><?= icon('clock', 16) ?><span>Held from <?= RESERVATION_LEAD_MINUTES ?> minutes before you arrive until <b data-reserve-grace><?= $first['grace'] ?></b> minutes after. No prepayment: you pay the usual rate when you leave, and <b data-reserve-fee><?= e($first['fee']) ?></b>. Cancel any time before your arrival.</span></p>
      <?php endif; ?>
    </div>
    <div class="review-pop-foot">
      <button type="button" class="btn" data-close><?= $canBook ? 'Cancel' : 'Close' ?></button>
      <?php if ($canBook): ?><button class="btn btn-primary"><?= icon('calendar') ?>Reserve Space</button><?php endif; ?>
    </div>
  </form>
</dialog>
