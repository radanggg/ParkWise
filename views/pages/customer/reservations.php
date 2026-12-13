<?php
/** @var array $upcoming, $list; ?string $blockedUntil */
$active = count(array_filter($upcoming, static fn($r) => $r['status'] === 'Pending'));
$window = static function (array $r): string {
    $arrival = strtotime($r['arrival_at']);
    $day = date('Y-m-d', $arrival) === date('Y-m-d') ? 'Today' : (date('Y-m-d', $arrival) === date('Y-m-d', strtotime('+1 day')) ? 'Tomorrow' : date('D, M j', $arrival));
    return $day . ', ' . date('g:i A', $arrival) . ' – ' . date('g:i A', strtotime($r['expires_at']));
};
$statusLabel = static function (array $r): string {
    if ($r['status'] === 'Confirmed') return 'Parked';
    if ($r['status'] !== 'Pending') return $r['status'];
    $holdStart = strtotime($r['arrival_at']) - RESERVATION_LEAD_MINUTES * 60;
    return time() >= $holdStart ? 'Held · Arriving Soon' : 'Reserved';
};
?>
<header class="page-header">
  <div><h1>My Reservations</h1>
    <p>Reserve from a business page. Your space is held from <?= RESERVATION_LEAD_MINUTES ?> minutes before you arrive until the grace period ends.
      <button type="button" class="link-btn" data-open="holdsDialog"><?= icon('info', 15) ?>How holds work</button></p></div>
  <div class="actions"><a class="btn btn-primary" href="<?= e(url('find')) ?>"><?= icon('search') ?>Find Parking</a></div>
</header>
<?php if ($blockedUntil): ?><div class="alert alert-red"><span><?= icon('info', 16) ?> After <?= NO_SHOW_LIMIT ?> no-shows in <?= NO_SHOW_DAYS ?> days, reservations are paused until <b><?= e(when($blockedUntil)) ?></b>. You can still walk in.</span></div><?php endif; ?>

<section class="panel" aria-labelledby="upcomingHeading">
  <div class="panel-head"><h2 id="upcomingHeading">Upcoming</h2><span class="quota-pill<?= $active >= MAX_PENDING_PER_ACCOUNT ? ' is-full' : '' ?>"><i></i><?= $active ?> / <?= MAX_PENDING_PER_ACCOUNT ?> active slots</span></div>
  <?php if (!$upcoming): ?>
    <div class="res-empty">
      <span class="res-empty-icon"><?= icon('calendar', 24) ?></span>
      <h3>No upcoming reservations</h3>
      <p>Open a parking business and choose <b>Reserve a Space</b> to hold your spot before arrival.</p>
      <div class="res-empty-actions">
        <a class="btn btn-outline" href="<?= e(url('find')) ?>"><?= icon('search') ?>Browse Parking Spaces</a>
        <a class="btn btn-light" href="<?= e(url('find', ['view' => 'saved'])) ?>"><?= icon('heart') ?>View Saved Parking</a>
      </div>
    </div>
  <?php else: ?>
  <div class="res-grid">
    <?php foreach ($upcoming as $r): $holdStart = strtotime($r['arrival_at']) - RESERVATION_LEAD_MINUTES * 60; $held = $r['status'] === 'Pending' && time() >= $holdStart; ?>
    <article class="res-card<?= $held ? ' is-held' : '' ?>">
      <div class="res-card-top">
        <div><?= badge($statusLabel($r), $r['status'] === 'Confirmed' ? 'green' : 'blue') ?>
          <h3><?= e($r['lot_name']) ?></h3><p class="muted small"><?= e($r['lot_address']) ?></p></div>
        <div class="res-code-box"><small>Code</small><b><?= e($r['code']) ?></b></div>
      </div>
      <dl class="res-strip">
        <div><dt>Arrival Window</dt><dd><?= e($window($r)) ?></dd></div>
        <div><dt>Vehicle Plate</dt><dd><span class="plate"><?= e($r['plate_number']) ?></span> · <?= e($r['vehicle_type']) ?></dd></div>
      </dl>
      <div class="res-card-foot">
        <span class="small <?= $held ? 'text-blue' : 'muted' ?>"><?php if ($r['status'] === 'Confirmed'): ?>Parked since <?= e(when($r['confirmed_at'], 'g:i A')) ?>
          <?php elseif ($held): ?>Held for <b data-until="<?= strtotime($r['expires_at']) ?>"><?= e(countdown_label(strtotime($r['expires_at']) - time())) ?></b>
          <?php else: ?>Hold begins <?= e(when(date('Y-m-d H:i:s', $holdStart), date('Y-m-d', $holdStart) === date('Y-m-d') ? 'g:i A' : 'M j, g:i A')) ?><?php endif; ?></span>
        <button type="button" class="btn btn-sm <?= $held ? 'btn-primary' : 'btn-outline' ?>" data-open="pass<?= (int)$r['id'] ?>">View Pass &amp; Details</button>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<section class="panel" aria-labelledby="pastHeading">
  <div class="panel-head"><h2 id="pastHeading">Past Reservations</h2><span class="muted small"><?= (int)$list['total'] ?> record<?= (int)$list['total'] === 1 ? '' : 's' ?></span></div>
  <?php if (!$list['rows']): ?>
    <div class="res-empty res-empty-sm"><span class="res-empty-icon"><?= icon('clock', 20) ?></span><h3>No past reservations</h3><p>Completed or expired bookings will appear here for receipt and visit reference.</p></div>
  <?php else: ?>
  <ul class="res-past">
    <?php foreach ($list['rows'] as $r): ?>
    <li>
      <span class="res-past-code"><?= e(substr($r['code'], 3)) ?></span>
      <div class="grow">
        <div class="res-past-title"><b><?= e($r['lot_name']) ?></b> <?= reservation_badge($r['status'] === 'No-show' ? 'No-show' : $r['status']) ?></div>
        <small class="muted"><?php if ($r['time_in']): ?><?= e(when($r['time_in'], 'M d, Y')) ?> · <?= e(when($r['time_in'], 'g:i A')) ?><?= $r['time_out'] ? ' – ' . e(when($r['time_out'], 'g:i A')) . ' (' . e(duration_label($r['time_in'], $r['time_out'])) . ')' : '' ?>
          <?php else: ?><?= e(when($r['arrival_at'], 'M d, Y')) ?> · Scheduled <?= e(when($r['arrival_at'], 'g:i A')) ?><?php endif; ?> · Plate <?= e($r['plate_number']) ?></small>
      </div>
      <div class="res-past-end">
        <?php if ($r['total_amount'] !== null): ?><b class="num"><?= e(money($r['total_amount'])) ?></b><?php endif; ?>
        <?php if ($r['is_paid'] && $r['receipt_no']): ?><a class="btn btn-sm btn-outline" href="<?= e(url('receipt', ['id' => $r['session_id']])) ?>">View Receipt</a>
        <?php else: ?><a class="btn btn-sm btn-outline" href="<?= e(url('customer/reservation', ['id' => $r['id']])) ?>">Details</a><?php endif; ?>
      </div>
    </li>
    <?php endforeach; ?>
  </ul>
  <?= pager($list) ?><?php endif; ?>
</section>

<?php foreach ($upcoming as $r): $arrival = strtotime($r['arrival_at']); $canCancel = $r['status'] === 'Pending' && $arrival > time(); ?>
<dialog class="modal modal-sm pass-modal" id="pass<?= (int)$r['id'] ?>" aria-labelledby="passTitle<?= (int)$r['id'] ?>">
  <div class="modal-head"><div><?= badge($statusLabel($r), $r['status'] === 'Confirmed' ? 'green' : 'blue') ?><h2 id="passTitle<?= (int)$r['id'] ?>">Parking Pass</h2></div><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="modal-body">
    <p class="pass-lot"><?= e($r['lot_name']) ?></p>
    <div class="pass-box"><small>Show this code or your plate to the guard</small><p class="reservation-code"><?= e($r['code']) ?></p><span class="plate"><?= e($r['plate_number']) ?></span></div>
    <dl class="pass-grid">
      <div><dt>Vehicle</dt><dd><?= e($r['vehicle_type']) ?></dd></div>
      <div><dt>Grace Period</dt><dd><?= (int)$r['grace_minutes'] ?> minutes<?= (int)$r['extended_min'] ? ' + ' . (int)$r['extended_min'] : '' ?></dd></div>
      <div class="span-2"><dt>Reservation Window</dt><dd><?= e($window($r)) ?></dd></div>
      <div class="span-2"><dt>Address</dt><dd><?= e($r['lot_address']) ?></dd></div>
    </dl>
  </div>
  <div class="actions pass-foot">
    <?php if ($canCancel): ?><?= action_button('customer/reservation/cancel', ['id' => $r['id'], 'from' => 'list'], 'Cancel Reservation', 'btn btn-sm btn-danger', ['title' => 'Cancel this reservation?', 'icon' => 'x', 'ok' => 'Cancel Reservation',
        'text' => 'The space goes back to other drivers. This cannot be undone.', 'summary' => ['Code' => '=' . $r['code'], 'Business' => '=' . $r['lot_name'], 'Arrival' => '=' . when($r['arrival_at'], 'M j, g:i A')]]) ?>
    <?php else: ?><a class="btn btn-sm btn-light" href="<?= e(url('customer/reservation', ['id' => $r['id']])) ?>">Full Details</a><?php endif; ?>
    <button type="button" class="btn btn-sm btn-primary" data-close>Done</button>
  </div>
</dialog>
<?php endforeach; ?>

<dialog class="modal modal-sm" id="holdsDialog" aria-labelledby="holdsTitle">
  <div class="modal-head"><h2 id="holdsTitle">How Reservation Holds Work</h2><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="modal-body"><ol class="hold-steps">
    <li><span>1</span><div><b><?= RESERVATION_LEAD_MINUTES ?>-Minute Pre-Arrival Hold</b><p>Your space is set aside for you starting <?= RESERVATION_LEAD_MINUTES ?> minutes before your arrival time.</p></div></li>
    <li><span>2</span><div><b>Arrival Grace Period</b><p>Running late? Each business gives a grace period after your arrival time before the hold is released. You can extend once by <?= RESERVATION_EXTENSION ?> minutes.</p></div></li>
    <li><span>3</span><div><b>Up to <?= MAX_PENDING_PER_ACCOUNT ?> Active Reservations</b><p>You can hold up to <?= MAX_PENDING_PER_ACCOUNT ?> reservations at a time so spaces stay fair for everyone. <?= NO_SHOW_LIMIT ?> no-shows in <?= NO_SHOW_DAYS ?> days pause reservations for a while.</p></div></li>
  </ol></div>
  <div class="actions"><button type="button" class="btn btn-sm btn-primary" data-close>Got it</button></div>
</dialog>
