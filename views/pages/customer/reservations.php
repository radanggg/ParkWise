<?php /** @var array $upcoming, $list; ?string $blockedUntil */ ?>
<?php $findButton = '<a class="btn btn-primary" href="' . e(url('find')) . '">' . icon('search') . 'Find Parking</a>'; ?>
<?= page_header('My Reservations', 'Reserve from a business page. Your space is held from ' . RESERVATION_LEAD_MINUTES . ' minutes before you arrive until the grace period ends.', $findButton) ?>
<?php if ($blockedUntil): ?><div class="alert alert-red"><span><?= icon('info', 16) ?> After <?= NO_SHOW_LIMIT ?> no-shows in <?= NO_SHOW_DAYS ?> days, reservations are paused until <b><?= e(when($blockedUntil)) ?></b>. You can still walk in.</span></div><?php endif; ?>

<section class="panel"><div class="panel-head"><h2>Upcoming</h2><span class="muted small">Up to <?= MAX_PENDING_PER_ACCOUNT ?> at a time</span></div>
  <?php if (!$upcoming): ?><?= empty_state('No upcoming reservations', 'Open a parking business and choose Reserve a Space.') ?><?php else: ?>
  <ul class="rows"><?php foreach ($upcoming as $r): $arrival = strtotime($r['arrival_at']); ?>
    <li><span class="tile-icon tile-icon-sm"><?= icon(VEHICLE_ICONS[$r['vehicle_type']] ?? 'car', 18) ?></span>
      <div class="grow"><b><a href="<?= e(url('customer/reservation', ['id' => $r['id']])) ?>"><?= e($r['lot_name']) ?></a></b> <?= reservation_badge($r['status']) ?>
        <small><?= e($r['code']) ?> · <span class="plate"><?= e($r['plate_number']) ?></span> · <?= e(when($r['arrival_at'], 'M j, g:i A')) ?></small></div>
      <?php if ($r['status'] === 'Pending'): ?>
        <div class="num countdown"><?php if ($arrival > time()): ?><small>Arrive in</small><b data-until="<?= $arrival ?>"><?= e(countdown_label($arrival - time())) ?></b><?php else: ?><small>Held for</small><b data-until="<?= strtotime($r['expires_at']) ?>"><?= e(countdown_label(strtotime($r['expires_at']) - time())) ?></b><?php endif; ?></div>
      <?php else: ?><div class="num"><small>Parked since</small><b><?= e(when($r['confirmed_at'], 'g:i A')) ?></b></div><?php endif; ?>
    </li>
  <?php endforeach; ?></ul><?php endif; ?>
</section>

<section class="panel"><div class="panel-head"><h2>Past Reservations</h2></div>
  <?php if (!$list['rows']): ?><?= empty_state('No past reservations') ?><?php else: ?>
  <div class="table-wrap"><table class="stackable">
    <thead><tr><th>Code</th><th>Business</th><th>Plate</th><th>Arrival</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($list['rows'] as $r): ?>
      <tr>
        <td data-label="Code"><b><?= e($r['code']) ?></b></td>
        <td data-label="Business"><a href="<?= e(url('lot', ['id' => $r['lot_id']])) ?>"><?= e($r['lot_name']) ?></a></td>
        <td data-label="Plate"><span class="plate"><?= e($r['plate_number']) ?></span></td>
        <td data-label="Arrival" class="nowrap"><?= e(when($r['arrival_at'])) ?></td>
        <td data-label="Status"><?= reservation_badge($r['status']) ?></td>
        <td><a href="<?= e(url('customer/reservation', ['id' => $r['id']])) ?>">Details</a></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?= pager($list) ?><?php endif; ?>
</section>
