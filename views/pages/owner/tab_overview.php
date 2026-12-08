<?php
/** The business's details as cards. @var array $lot, $today, $guards, $docs lot_documents(), $recent; int $upcoming */
$active = array_values(array_filter($guards, static fn($g) => $g['status'] === 'Active'));
$tab = static fn(string $t): string => e(url('owner/business', ['id' => $lot['id'], 'tab' => $t]));
$names = amenities();
?>
<div class="detail-cards">
  <section class="dcard">
    <header><span class="dcard-icon"><?= icon('gauge', 18) ?></span><h2>Availability</h2><?= state_badge($lot) ?></header>
    <?= occupancy($lot, true) ?>
  </section>

  <section class="dcard">
    <header><span class="dcard-icon"><?= icon('chart', 18) ?></span><h2>Today</h2><a href="<?= $tab('transactions') ?>">Transactions</a></header>
    <dl class="dcard-figures">
      <div><dt>Entries</dt><dd><?= $today['entries'] ?></dd></div>
      <div><dt>Exits</dt><dd><?= $today['exits'] ?></dd></div>
      <div><dt>Recorded Fees</dt><dd><?= e(money($today['fees'])) ?></dd></div>
      <div><dt>Payment Confirmed</dt><dd><?= e(money($today['paid'])) ?></dd></div>
    </dl>
  </section>

  <section class="dcard">
    <header><span class="dcard-icon"><?= icon('grid', 18) ?></span><h2>Slots and Rates</h2><a href="<?= $tab('settings') ?>">Edit</a></header>
    <?php if (!$lot['rates']): ?><p class="muted">No vehicle types set.</p><?php endif; ?>
    <?php foreach ($lot['rates'] as $type => $r): ?>
      <div class="dcard-type">
        <p><?= icon(VEHICLE_ICONS[$type], 16) ?><b><?= e(VEHICLE_PLURALS[$type]) ?></b><span><b <?= live($lot, "available@$type") ?>><?= $r['available'] ?></b> of <?= $r['capacity'] ?> slots free</span></p>
        <ul><?php foreach (rate_rules($r) as $rule): ?><li><?= e($rule) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endforeach; ?>
    <?php if ($lot['grace_minutes']): ?><p class="muted small">Free when leaving within <?= (int)$lot['grace_minutes'] ?> minutes.</p><?php endif; ?>
  </section>

  <section class="dcard">
    <header><span class="dcard-icon"><?= icon('clock', 18) ?></span><h2>Operating Hours</h2><a href="<?= $tab('settings') ?>">Edit</a></header>
    <p class="dcard-lead"><?= e(hours_label($lot)) ?></p>
    <table class="hours-table dcard-hours"><tbody><?php foreach (week_hours($lot) as [$day, $hours, $isToday]): ?><tr class="<?= $isToday ? 'is-today' : '' ?><?= $hours === 'Closed' ? ' is-closed' : '' ?>"><th scope="row"><?= e($day) ?></th><td><?= e($hours) ?></td></tr><?php endforeach; ?></tbody></table>
  </section>

  <section class="dcard">
    <header><span class="dcard-icon"><?= icon('calendar', 18) ?></span><h2>Reservations</h2><a href="<?= $tab('reservations') ?>">View</a></header>
    <?php if ($lot['reserve_cap_pct'] > 0): ?>
      <dl class="dcard-figures">
        <div><dt>Reservable Share</dt><dd><?= (int)$lot['reserve_cap_pct'] ?>%</dd></div>
        <div><dt>Grace Period</dt><dd><?= (int)$lot['reservation_grace'] ?> min</dd></div>
        <div><dt>Upcoming</dt><dd><?= $upcoming ?></dd></div>
        <div><dt>Held Now</dt><dd <?= live($lot, 'reserved') ?>><?= $lot['reserved'] ?></dd></div>
      </dl>
    <?php else: ?><p class="muted">Reservations are off. Set a reservable share under Settings to take them.</p><?php endif; ?>
  </section>

  <section class="dcard">
    <header><span class="dcard-icon"><?= icon('shield', 18) ?></span><h2>Guards</h2><a href="<?= $tab('guards') ?>">Manage</a></header>
    <?php if (!$active): ?><p class="muted">No active guards. Add guards by name and contact number under Guards.</p>
    <?php else: ?><ul class="dcard-people"><?php foreach (array_slice($active, 0, 5) as $g): ?><li><span class="avatar avatar-sm"><?= e(initials($g['full_name'])) ?></span><span><b><?= e($g['full_name']) ?></b><small><?= e($g['entrance']) ?> · <?= e($g['shift_hours']) ?></small></span><span class="muted small"><?= (int)$g['entries_today'] ?> in today</span></li><?php endforeach; ?></ul>
      <?php if (count($active) > 5): ?><p class="muted small">and <?= count($active) - 5 ?> more</p><?php endif; ?><?php endif; ?>
  </section>

  <section class="dcard">
    <header><span class="dcard-icon"><?= icon('file', 18) ?></span><h2>Documents</h2><a href="<?= $tab('documents') ?>">Manage</a></header>
    <ul class="dcard-docs"><?php foreach (LOT_DOCUMENTS as $type => $_): $d = $docs[$type] ?? null; ?>
      <li><?= icon(LOT_DOCUMENT_ICONS[$type], 16) ?><span><?= e($type) ?></span><?= $d ? status_badge($d['status']) : badge('Missing', 'red') ?></li>
    <?php endforeach; ?></ul>
    <p class="muted small">The administrator verifies these before drivers can see the business.</p>
  </section>

  <section class="dcard">
    <header><span class="dcard-icon"><?= icon('pin', 18) ?></span><h2>Location</h2><a href="<?= $tab('settings') ?>">Edit</a></header>
    <p class="dcard-lead"><?= e($lot['address']) ?><small><?= e($lot['area']) ?>, <?= e($lot['city']) ?> · <?= e($lot['lot_type']) ?></small></p>
    <?php if ($lot['has_location']): ?><?= partial('parking_map', ['mapData' => $mapData, 'class' => 'map-short']) ?>
    <?php else: ?><p class="empty-inline"><?= icon('map', 16) ?>Map location not set. Set it under Settings.</p><?php endif; ?>
  </section>

  <section class="dcard">
    <header><span class="dcard-icon"><?= icon('star', 18) ?></span><h2>Contact and Reviews</h2><a href="<?= $tab('reviews') ?>">Reviews</a></header>
    <dl class="dcard-list">
      <div><dt>Contact</dt><dd><?= e($lot['contact_phone'] ?? 'Not set') ?></dd></div>
      <div><dt>Rating</dt><dd><?= rating($lot['rating'], $lot['review_count']) ?></dd></div>
      <div><dt>Amenities</dt><dd><?= $lot['amenities'] ? e(implode(', ', array_map(static fn($c) => $names[$c] ?? $c, $lot['amenities']))) : '<span class="muted">None listed</span>' ?></dd></div>
    </dl>
    <?php if ($lot['description']): ?><p class="dcard-text"><?= nl2br(e($lot['description'])) ?></p><?php endif; ?>
  </section>

  <section class="dcard dcard-wide">
    <header><span class="dcard-icon"><?= icon('list', 18) ?></span><h2>Recent Activity</h2><a href="<?= $tab('transactions') ?>">View All</a></header>
    <?php if (!$recent): ?><p class="muted">No vehicles recorded yet.</p>
    <?php else: ?><ul class="rows dcard-rows"><?php foreach ($recent as $s): ?><li><div class="grow"><span class="plate"><?= e($s['plate_number']) ?></span> <?= session_badge($s) ?><small><?= $s['time_out'] ? 'Out ' . e(when($s['time_out'])) : 'In ' . e(when($s['time_in'])) ?> · <?= e($s['recorded_out_by'] ?? $s['recorded_by']) ?></small></div><div class="num"><?= $s['total_amount'] !== null ? '<b>' . e(money($s['total_amount'])) . '</b>' : '' ?></div></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
</div>
