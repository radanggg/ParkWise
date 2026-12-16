<?php
/**
 * One business at a glance, laid out like a dashboard: a strip of today's figures, the last 7 days and recent
 * activity on the left, and one "At a Glance" list on the right (slots and rates, hours, reservations, guards,
 * documents, contact and location), each part linking to its page.
 * @var array $lot, $today, $week daily_activity(), $month, $guards, $docs lot_documents(), $recent; int $upcoming
 */
$active = array_values(array_filter($guards, static fn($g) => $g['status'] === 'Active'));
$tab = static fn(string $t, array $more = []): string => e(url('owner/business', ['id' => $lot['id'], 'tab' => $t] + $more));
$names = amenities();
$docCount = array_count_values(array_map(static fn($t) => $docs[$t]['status'] ?? 'missing', array_keys(LOT_DOCUMENTS)));
?>
<section class="kpi-strip" aria-label="Today">
  <div class="kpi kpi-wide">
    <span class="kpi-label"><?= icon('gauge', 15) ?>Available Now</span>
    <span class="kpi-value"><b <?= live($lot, 'available') ?>><?= $lot['available'] ?></b><small>of <?= $lot['total_spaces'] ?> slots</small></span>
    <span class="meter meter-sm" role="img" aria-label="<?= $lot['pct'] ?>% in use"><i class="tone-<?= e($lot['vacancy_tone']) ?>" <?= live($lot, 'bar') ?> style="width:<?= $lot['pct'] ?>%"></i></span>
  </div>
  <div class="kpi"><span class="kpi-label"><?= icon('in', 15) ?>Entries Today</span><span class="kpi-value"><b><?= $today['entries'] ?></b><small><?= $today['exits'] ?> exits</small></span></div>
  <div class="kpi"><span class="kpi-label"><?= icon('money', 15) ?>Fees Today</span><span class="kpi-value"><b><?= e(money($today['fees'])) ?></b><small><?= e(money($today['paid'])) ?> confirmed</small></span></div>
  <div class="kpi"><span class="kpi-label"><?= icon('chart', 15) ?>This Month</span><span class="kpi-value"><b><?= e(money($month['fees'])) ?></b><small><?= (int)$month['visits'] ?> visits</small></span></div>
  <div class="kpi"><span class="kpi-label"><?= icon('calendar', 15) ?>Reservations</span><span class="kpi-value"><b><?= $upcoming ?></b><small>upcoming</small></span></div>
  <div class="kpi"><span class="kpi-label"><?= icon('star', 15) ?>Rating</span><span class="kpi-value"><b><?= $lot['rating'] !== null ? number_format($lot['rating'], 1) . '★' : '—' ?></b><small><?= $lot['review_count'] ?> review<?= $lot['review_count'] === 1 ? '' : 's' ?></small></span></div>
</section>

<div class="ov-grid">
  <div class="ov-main">
    <section class="panel">
      <div class="panel-head"><div><h2>Last 7 Days</h2><p class="muted small">Vehicle entries per day</p></div><a class="btn btn-sm" href="<?= $tab('statistics') ?>"><?= icon('chart', 15) ?>Statistics</a></div>
      <div class="panel-body"><?= column_chart($week, ['entries' => ['Entries', 'series-1']], static fn($v) => (string)(int)$v, 'Vehicle entries on each of the last 7 days') ?></div>
    </section>
    <section class="panel log-panel">
      <div class="panel-head"><h2>Recent Activity</h2><a href="<?= $tab('transactions') ?>">View All</a></div>
      <?php if (!$recent): ?><?= empty_state('No vehicles recorded yet') ?>
      <?php else: ?><div class="table-wrap"><table class="stackable log-table"><thead><tr><th>Vehicle</th><th>Status</th><th>When</th><th>By</th><th class="num">Fee</th></tr></thead><tbody><?php foreach ($recent as $s): $at = $s['time_out'] ?: $s['time_in']; ?><tr><td data-label="Vehicle"><span class="log-act"><?= icon(VEHICLE_ICONS[$s['vehicle_type']] ?? 'car', 15) ?><span class="plate"><?= e($s['plate_number']) ?></span></span></td><td data-label="Status"><?= session_badge($s) ?></td><td data-label="When" class="nowrap"><span class="log-when"><b><?= $s['time_out'] ? 'Out' : 'In' ?> · <?= e(when($at, 'g:i A')) ?></b><small><?= e(when($at, 'M j, Y')) ?></small></span></td><td data-label="By"><?= e($s['recorded_out_by'] ?? $s['recorded_by']) ?></td><td data-label="Fee" class="num"><?= $s['total_amount'] !== null ? '<b>' . e(money($s['total_amount'])) . '</b>' : '<span class="muted">—</span>' ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    </section>
  </div>

  <?php // Published: locked details are changed by request (Settings > Business Information); contact and amenities directly
$locked = lot_is_published($lot); ?>
<aside class="panel ov-side" aria-label="At a glance">
    <div class="panel-head"><h2>At a Glance</h2><?= state_badge($lot) ?></div>
    <section class="ov-part">
      <header><h3><?= icon('grid', 16) ?>Slots and Rates</h3><a href="<?= $tab('settings', ['section' => 'general']) ?>"><?= $locked ? icon('lock', 13) . 'Request Change' : 'Edit' ?></a></header>
      <?php if (!$lot['rates']): ?><p class="muted small">No vehicle types set.</p><?php endif; ?>
      <?php foreach ($lot['rates'] as $type => $r): ?>
        <div class="ov-row"><span><?= icon(VEHICLE_ICONS[$type], 15) ?><?= e(VEHICLE_PLURALS[$type]) ?></span><span><b <?= live($lot, "available@$type") ?>><?= $r['available'] ?></b> of <?= $r['capacity'] ?> free<small><?= e(rate_short($r)) ?></small></span></div>
      <?php endforeach; ?>
      <?php if ($lot['grace_minutes']): ?><p class="muted small">No pay until <?= (int)$lot['grace_minutes'] ?> minutes.</p><?php endif; ?>
    </section>
    <section class="ov-part">
      <header><h3><?= icon('clock', 16) ?>Operating Hours</h3><a href="<?= $tab('settings', ['section' => 'general']) ?>"><?= $locked ? icon('lock', 13) . 'Request Change' : 'Edit' ?></a></header>
      <div class="ov-row"><span><?= e(hours_label($lot)) ?></span><span><?= e($lot['state']) ?></span></div>
    </section>
    <section class="ov-part">
      <header><h3><?= icon('calendar', 16) ?>Reservations</h3><a href="<?= $tab('reservations') ?>">View</a></header>
      <?php if ($lot['reserve_slots'] > 0): ?>
        <div class="ov-row"><span>Reservable slots</span><b><?= implode(' · ', array_map(static fn($t, $r) => $r['reserve_slots'] . ' ' . strtolower($r['reserve_slots'] === 1 ? $t : VEHICLE_PLURALS[$t]), array_keys($lot['rates']), $lot['rates'])) ?></b></div>
        <div class="ov-row"><span>Reservation fee</span><b><?= (float)$lot['reservation_fee'] > 0 ? e(money($lot['reservation_fee'])) : 'None' ?></b></div>
        <div class="ov-row"><span>Hold after arrival</span><b><?= (int)$lot['reservation_grace'] ?> min</b></div>
        <div class="ov-row"><span>Held now</span><b <?= live($lot, 'reserved') ?>><?= $lot['reserved'] ?></b></div>
      <?php else: ?><p class="muted small">Reservations are off. Set reservable slots under Settings to take them.</p><?php endif; ?>
    </section>
    <section class="ov-part">
      <header><h3><?= icon('shield', 16) ?>Guards</h3><a href="<?= $tab('guards') ?>">Manage</a></header>
      <?php if (!$active): ?><p class="muted small">No active guards.</p>
      <?php else: ?><ul class="ov-people"><?php foreach (array_slice($active, 0, 4) as $g): ?><li><span class="avatar avatar-sm"><?= e(initials($g['full_name'])) ?></span><span><b><?= e($g['full_name']) ?></b><small><?= e($g['entrance']) ?> · <?= e(shift_label(assignment_shift($g))) ?></small></span></li><?php endforeach; ?></ul>
        <?php if (count($active) > 4): ?><p class="muted small">and <?= count($active) - 4 ?> more</p><?php endif; ?><?php endif; ?>
    </section>
    <section class="ov-part">
      <header><h3><?= icon('file', 16) ?>Documents</h3><a href="<?= $tab('settings', ['section' => 'documents']) ?>">Manage</a></header>
      <div class="ov-row"><span>Verified</span><b><?= (int)($docCount['verified'] ?? 0) ?> of <?= count(LOT_DOCUMENTS) ?></b></div>
      <?php if ($fix = (int)($docCount['missing'] ?? 0) + (int)($docCount['rejected'] ?? 0)): ?><div class="ov-row"><span>To upload or fix</span><?= badge((string)$fix, 'red') ?></div><?php endif; ?>
      <?php if ($pending = (int)($docCount['pending'] ?? 0)): ?><div class="ov-row"><span>Under review</span><?= badge((string)$pending, 'amber') ?></div><?php endif; ?>
    </section>
    <section class="ov-part">
      <header><h3><?= icon('phone', 16) ?>Contact and Amenities</h3><a href="<?= $tab('settings', ['section' => $locked ? 'contact' : 'general']) ?>">Edit</a></header>
      <div class="ov-row"><span>Contact</span><b><?= e($lot['contact_phone'] ?? 'Not set') ?></b></div>
      <p class="small"><?= $lot['amenities'] ? e(implode(', ', array_map(static fn($c) => $names[$c] ?? $c, $lot['amenities']))) : '<span class="muted">No amenities listed</span>' ?></p>
    </section>
    <section class="ov-part">
      <header><h3><?= icon('pin', 16) ?>Location</h3><a href="<?= $tab('settings', ['section' => 'general']) ?>"><?= $locked ? icon('lock', 13) . 'Request Change' : 'Edit' ?></a></header>
      <p class="small"><?= e($lot['address']) ?>, <?= e($lot['area']) ?> · <?= e($lot['lot_type']) ?></p>
      <?php if ($lot['has_location']): ?><?= partial('parking_map', ['mapData' => $mapData, 'class' => 'map-short']) ?>
      <?php else: ?><p class="empty-inline"><?= icon('map', 16) ?>Map location not set. Set it under Settings.</p><?php endif; ?>
    </section>
  </aside>
</div>
