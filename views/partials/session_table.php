<?php /** @var array $list paginated sessions, string $mode owner|guard|customer */ $mode = $mode ?? 'owner'; ?>
<?php if (!$list['rows']): ?><?= empty_state('No records found', 'Adjust the filters and try again.') ?><?php else: ?>
<div class="table-wrap"><table class="stackable">
  <thead><tr><th>Plate</th><th>Time in</th><th>Time out</th><th>Duration</th><th class="num">Fee</th><th>Status</th><th><?= $mode === 'customer' ? 'Business' : 'Guard' ?></th><th></th></tr></thead>
  <tbody>
  <?php foreach ($list['rows'] as $s): ?>
    <tr>
      <td data-label="Plate"><span><span class="plate"><?= e($s['plate_number']) ?></span><small class="vehicle-tag"><?= icon(VEHICLE_ICONS[$s['vehicle_type']] ?? 'car', 14) ?><?= e($s['vehicle_type']) ?></small></span></td>
      <td data-label="Time in" class="nowrap"><?= e(when($s['time_in'])) ?></td>
      <td data-label="Time out" class="nowrap"><?= e(when($s['time_out'])) ?></td>
      <td data-label="Duration" class="nowrap"><?php if ($s['status'] === 'Active'): ?><span data-since="<?= strtotime($s['time_in']) ?>"><?= e(duration_label($s['time_in'])) ?></span><?php elseif ($s['time_out']): ?><?= e(duration_label($s['time_in'], $s['time_out'])) ?><?php else: ?>—<?php endif; ?></td>
      <td data-label="Fee" class="num"><?= $s['total_amount'] !== null ? e(money($s['total_amount'])) : '—' ?></td>
      <td data-label="Status"><span><?= session_badge($s) ?> <?= payment_badge($s) ?><?php if ($s['void_reason']): ?><small><?= e($s['void_reason']) ?></small><?php endif; ?></span></td>
      <?php if ($mode === 'customer'): ?><td data-label="Business"><a href="<?= e(url('lot', ['id' => $s['lot_id']])) ?>"><?= e($s['lot_name']) ?></a></td>
      <?php else: ?><td data-label="Guard"><span>In: <?= e($s['recorded_by']) ?><?php if ($s['recorded_out_by']): ?><small>Out: <?= e($s['recorded_out_by']) ?></small><?php endif; ?></span></td><?php endif; ?>
      <td><?php if ($mode === 'customer' && $s['is_paid']): ?><span class="actions"><a href="<?= e(url('receipt', ['id' => $s['id']])) ?>">Receipt</a><a href="<?= e(url('lot', ['id' => $s['lot_id'], 'visit' => $s['id']])) ?>#reviews"><?= $s['review_id'] ? 'Edit review' : 'Review' ?></a></span>
        <?php elseif ($s['is_paid']): ?><a href="<?= e(url('receipt', ['id' => $s['id']])) ?>">Receipt</a>
        <?php elseif ($mode === 'owner' && $s['status'] === 'Active'): ?><button type="button" class="link-btn danger" data-open="voidDialog" data-set-session_id="<?= (int)$s['id'] ?>" data-set-plate="<?= e($s['plate_number']) ?>">Void</button>
        <?php elseif ($mode === 'guard' && $s['status'] === 'Active'): ?><a href="<?= e(url('guard/dashboard', ['lot' => $s['lot_id'], 'mode' => 'exit', 'session' => $s['id']])) ?>">Record exit</a>
        <?php elseif ($mode === 'guard' && $s['status'] === 'Completed'): ?><?= action_button('guard/payment', ['lot_id' => $s['lot_id'], 'session_id' => $s['id'], 'back' => 'records'], 'Confirm payment', 'link-btn', 'Confirm that ' . money($s['total_amount']) . ' was received for ' . $s['plate_number'] . '?') ?><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?= pager($list) ?>
<?php endif; ?>
