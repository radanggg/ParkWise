<?php
/** @var array $lot, $stats, $list, $groupCounts; string $from, $to, $status (a RESERVATION_GROUPS key or "") */
$off = !reservable_types($lot);
?>
<?php if ($off): ?><div class="alert alert-amber"><span><?= icon('info', 16) ?> <?= $lot['reserve_slots'] ? 'Customers cannot reserve while this business is closed or not approved.' : 'Reservations are off. Set the reservable slots per vehicle type under Settings to let customers book.' ?></span><a class="btn btn-sm" href="<?= e(url('owner/business', ['id' => $lot['id'], 'tab' => 'settings'])) ?>">Settings</a></div><?php endif; ?>
<?= stats([
  ['Reservations', (string)$stats['total'], when($from, 'M j') . ' – ' . when($to, 'M j'), '', 'calendar'],
  ['Arrived', (string)$stats['arrived'], 'Confirmed at the gate', '', 'check'],
  ['No-shows', (string)$stats['no_shows'], $stats['no_show_rate'] !== null ? $stats['no_show_rate'] . '% of decided bookings' : 'None decided yet', '', 'x'],
  ['Cancelled', (string)$stats['cancelled'], $stats['pending'] ? $stats['pending'] . ' still upcoming' : 'By customers or the system', '', 'out'],
]) ?>
<section class="panel"><div class="panel-head"><h2>Reservations</h2><span class="muted small"><?= (int)$lot['reserve_slots'] ?> reservable slots · ₱<?= e(number_format((float)$lot['reservation_fee'], 2)) ?> fee · <?= (int)$lot['reservation_grace'] ?>-minute grace</span></div>
  <?php $base = ['id' => $lot['id'], 'tab' => 'reservations', 'from' => $from, 'to' => $to, 'q' => query('q')]; ?>
  <nav class="pill-row res-groups" aria-label="Reservation status">
    <a class="filter-chip-link<?= $status === '' ? ' is-on' : '' ?>" href="<?= e(url('owner/business', $base)) ?>"<?= $status === '' ? ' aria-current="page"' : '' ?>>All <b><?= array_sum($groupCounts) ?></b></a>
    <?php foreach (RESERVATION_GROUPS as $key => [$label]): ?><a class="filter-chip-link tone-<?= $key ?><?= $status === $key ? ' is-on' : '' ?>" href="<?= e(url('owner/business', $base + ['status' => $key])) ?>"<?= $status === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?> <b><?= (int)$groupCounts[$key] ?></b></a><?php endforeach; ?>
  </nav>
  <form class="filters" method="get" action="index.php">
    <input type="hidden" name="r" value="owner/business"><input type="hidden" name="id" value="<?= $lot['id'] ?>"><input type="hidden" name="tab" value="reservations">
    <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <div class="field field-plate"><label for="v-q">Search</label><input id="v-q" type="search" name="q" value="<?= e(query('q')) ?>" maxlength="60" placeholder="Code, plate or name"></div>
    <div class="field"><label for="v-from">Arrival from</label><input id="v-from" type="date" name="from" value="<?= e($from) ?>"></div>
    <div class="field"><label for="v-to">Arrival to</label><input id="v-to" type="date" name="to" value="<?= e($to) ?>"></div>
    <div class="filter-actions"><button class="btn btn-primary">Apply</button><a class="btn" href="<?= e(url('owner/business', ['id' => $lot['id'], 'tab' => 'reservations'])) ?>">Clear</a></div>
  </form>
  <?php if (!$list['rows']): ?><?= empty_state('No reservations in this period') ?><?php else: ?>
  <div class="table-wrap"><table class="stackable">
    <thead><tr><th>Code</th><th>Plate</th><th>Driver</th><th>Arrival</th><th>Status</th><th>Confirmed by</th></tr></thead>
    <tbody><?php foreach ($list['rows'] as $r): ?>
      <tr>
        <td data-label="Code"><b><?= e($r['code']) ?></b></td>
        <td data-label="Plate"><span><span class="plate"><?= e($r['plate_number']) ?></span><small class="vehicle-tag"><?= icon(VEHICLE_ICONS[$r['vehicle_type']] ?? 'car', 14) ?><?= e($r['vehicle_type']) ?></small></span></td>
        <td data-label="Driver"><span><?= e(trim($r['first_name'] . ' ' . $r['last_name'])) ?><small><?= e($r['phone']) ?></small></span></td>
        <td data-label="Arrival" class="nowrap"><span><?= e(when($r['arrival_at'])) ?><small>Held until <?= e(when($r['expires_at'], 'g:i A')) ?><?= (int)$r['extended_min'] ? ' (extended)' : '' ?></small></span></td>
        <td data-label="Status"><?= reservation_badge($r['status']) ?></td>
        <td data-label="Confirmed by"><?= $r['guard_name'] ? '<span>' . e($r['guard_name']) . '<small>' . e(when($r['confirmed_at'], 'g:i A')) . '</small></span>' : '—' ?></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?= pager($list) ?><?php endif; ?>
</section>
