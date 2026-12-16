<?php
/** @var array $r, $lot; ?array $session */
$arrival = strtotime($r['arrival_at']);
$expires = strtotime($r['expires_at']);
$pending = $r['status'] === 'Pending';
$canCancel = $pending && $arrival > time();
$canExtend = $pending && (int)$r['extended_min'] === 0 && $expires > time();
// Held from the lead time before arrival, or from the booking when it was made later than that
$holdFrom = max($arrival - RESERVATION_LEAD_MINUTES * 60, strtotime($r['created_at']));
$name = trim($r['first_name'] . ' ' . ($r['middle_name'] ? $r['middle_name'] . ' ' : '') . $r['last_name']);
?>
<a class="crumb" href="<?= e(url('customer/reservations')) ?>"><?= icon('back', 16) ?>My Reservations</a>
<?= page_header('Reservation ' . $r['code'], $r['lot_name'], reservation_badge($r['status'])) ?>

<?php
// Reserved → Arrived → Completed; a cancelled or no-show booking stops after the first step
$steps = [['Reserved', 'Space held for you', when($r['created_at'], 'M j, g:i A')], ['Arrived', 'The guard confirms your code', $r['confirmed_at'] ? when($r['confirmed_at'], 'M j, g:i A') : ''], ['Completed', 'You left and paid', $session && $session['time_out'] ? when($session['time_out'], 'M j, g:i A') : '']];
$reached = ['Pending' => 0, 'Confirmed' => 1, 'Completed' => 2][$r['status']] ?? 0;
$stopped = in_array($r['status'], ['Cancelled', 'No-show'], true);
?>
<ol class="res-steps" aria-label="Reservation progress">
  <?php foreach ($steps as $i => [$label, $hint, $at]): $state = $stopped ? ($i === 0 ? 'done' : 'off') : ($i < $reached || ($i === $reached && $reached === 2) ? 'done' : ($i === $reached ? 'now' : 'off')); ?>
  <li class="is-<?= $state ?>"><span><?= $state === 'done' ? icon('check', 14) : $i + 1 ?></span><div><b><?= e($label) ?></b><small><?= e($at ?: $hint) ?></small></div></li>
  <?php endforeach; ?>
  <?php if ($stopped): ?><li class="is-stopped"><span><?= icon('x', 14) ?></span><div><b><?= e(RESERVATION_LABELS[$r['status']]) ?></b><small><?= $r['status'] === 'Cancelled' ? 'The booking was cancelled' : 'Nobody arrived in time' ?></small></div></li><?php endif; ?>
</ol>

<div class="columns"><div>
  <section class="panel"><div class="panel-body">
    <div class="reservation-pass">
      <small class="muted">Show this code or your plate to the guard</small>
      <p class="reservation-code"><?= e($r['code']) ?></p>
      <span class="plate"><?= e($r['plate_number']) ?></span>
      <?php if ($pending && $arrival > time()): ?>
        <p class="countdown">Arrive in <b data-until="<?= $arrival ?>"><?= e(countdown_label($arrival - time())) ?></b></p>
      <?php elseif ($pending): ?>
        <p class="countdown is-urgent">Space held for <b data-until="<?= $expires ?>"><?= e(countdown_label($expires - time())) ?></b></p>
      <?php elseif ($r['status'] === 'Confirmed'): ?>
        <p class="muted">Arrived at <?= e(when($r['confirmed_at'], 'g:i A')) ?>. Parked now.</p>
      <?php elseif ($r['status'] === 'Completed'): ?>
        <p class="muted">Used on <?= e(when($r['confirmed_at'], 'M j, g:i A')) ?>.</p>
      <?php elseif ($r['status'] === 'Cancelled'): ?>
        <p class="muted">Cancelled<?= $r['cancelled_at'] ? ' on ' . e(when($r['cancelled_at'], 'M j, g:i A')) : '' ?>.</p>
      <?php else: ?>
        <p class="muted">Nobody arrived before <?= e(when($r['expires_at'], 'g:i A')) ?>, so the space was released.</p>
      <?php endif; ?>
    </div>
  </div></section>

  <section class="panel"><div class="panel-head"><h2>Details</h2></div><div class="panel-body"><dl class="info">
    <div><dt>Business</dt><dd><a href="<?= e(url('lot', ['id' => $r['lot_id']])) ?>"><?= e($r['lot_name']) ?></a><br><small class="muted"><?= e($r['lot_address']) ?></small></dd></div>
    <div><dt>Arrival</dt><dd><?= e(when($r['arrival_at'])) ?></dd></div>
    <div><dt>Held</dt><dd>From <?= strtotime($r['created_at']) >= $arrival - RESERVATION_LEAD_MINUTES * 60 ? 'booking (' . e(when(date('Y-m-d H:i:s', $holdFrom), 'g:i A')) . ')' : e(when(date('Y-m-d H:i:s', $holdFrom), 'g:i A')) ?> until <?= e(when($r['expires_at'], 'g:i A')) ?>
      <small class="muted">(held <?= (int)$r['grace_minutes'] ?> minutes after arrival<?= (int)$r['extended_min'] ? ' + ' . (int)$r['extended_min'] . '-minute extension' : '' ?>)</small></dd></div>
    <div><dt>Vehicle</dt><dd><?= e($r['vehicle_type']) ?> · <span class="plate"><?= e($r['plate_number']) ?></span></dd></div>
    <div><dt>Driver</dt><dd><?= e($name) ?></dd></div>
    <div><dt>Contact Number</dt><dd><?= e($r['phone']) ?></dd></div>
    <div><dt>Booked</dt><dd><?= e(when($r['created_at'])) ?></dd></div>
    <?php if ($session): ?>
      <div><dt>Entry</dt><dd><?= e(when($session['time_in'])) ?></dd></div>
      <?php if ($session['time_out']): ?><div><dt>Exit</dt><dd><?= e(when($session['time_out'])) ?></dd></div><?php endif; ?>
      <?php if ($session['is_paid']): ?><div><dt>Receipt</dt><dd><a href="<?= e(url('receipt', ['id' => $session['id']])) ?>"><?= e($session['receipt_no']) ?></a></dd></div><?php endif; ?>
    <?php endif; ?>
  </dl></div></section>
</div>

<aside>
  <section class="panel"><div class="panel-head"><h2>Actions</h2></div><div class="panel-body reservation-actions">
    <a class="btn btn-primary btn-block" target="_blank" rel="noopener" href="<?= e(directions_url($lot)) ?>"><?= icon('nav') ?>Get Directions</a>
    <?php if ($canExtend): ?>
      <?= action_button('customer/reservation/extend', ['id' => $r['id']], icon('plus') . 'Extend by ' . RESERVATION_EXTENSION . ' Minutes', 'btn btn-block', ['title' => 'Extend your reservation?', 'tone' => 'primary', 'icon' => 'clock', 'ok' => 'Extend ' . RESERVATION_EXTENSION . ' Minutes',
        'text' => 'The space is held ' . RESERVATION_EXTENSION . ' minutes longer. You can extend only once.', 'summary' => ['Code' => '=' . $r['code'], 'Business' => '=' . ($lot['name'] ?? '')]]) ?>
    <?php elseif ($pending && (int)$r['extended_min']): ?>
      <p class="muted small">Extended once by <?= (int)$r['extended_min'] ?> minutes.</p>
    <?php endif; ?>
    <?php if ($canCancel): ?>
      <?= action_button('customer/reservation/cancel', ['id' => $r['id']], icon('x') . 'Cancel Reservation', 'btn btn-block btn-danger', ['title' => 'Cancel this reservation?', 'icon' => 'x', 'ok' => 'Cancel Reservation',
        'text' => 'The space goes back to other drivers. This cannot be undone.', 'summary' => ['Code' => '=' . $r['code'], 'Business' => '=' . ($lot['name'] ?? ''), 'Arrival' => '=' . when($r['arrival_at'], 'M j, g:i A')]]) ?>
    <?php elseif ($pending): ?>
      <p class="muted small">Your arrival time has passed, so it can no longer be cancelled. If you are not coming, it is released at <?= e(when($r['expires_at'], 'g:i A')) ?> and counts as a no-show.</p>
    <?php endif; ?>
  </div></section>
  <?php if ($lot): ?><section class="panel"><div class="panel-head"><h2>Availability</h2><?= state_badge($lot) ?></div><div class="panel-body"><?= occupancy($lot, true) ?></div></section><?php endif; ?>
</aside></div>
