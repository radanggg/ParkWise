<?php
/** @var array $list, $years; float $spent; bool $hasVehicles, $filtered */
?>
<?= page_header('Parking History', 'Every visit of your verified vehicles, with the business and its receipt.') ?>
<?php if (!$hasVehicles): ?>
  <section class="panel"><?= empty_state('No verified vehicles yet', 'Register a vehicle with its OR/CR, or add one with the receipt of a paid visit. Its visits appear here.', '<a class="btn btn-primary" href="' . e(url('customer/vehicles')) . '">' . icon('plus') . 'Add Vehicle</a>') ?></section>
<?php else: ?>
<form class="history-search" method="get" action="index.php" role="search">
  <input type="hidden" name="r" value="customer/history">
  <div class="history-search-bar">
    <?= icon('search', 18) ?><label class="sr-only" for="hq">Search your parking history</label>
    <input id="hq" name="q" value="<?= e(query('q')) ?>" placeholder="Search a business, barangay, address or plate">
    <button class="btn btn-primary">Search</button>
  </div>
  <?= partial('period_filter', ['years' => $years, 'filtered' => $filtered, 'clear' => 'customer/history']) ?>
</form>

<?= stats([['Visits', (string)$list['total'], $filtered ? 'Matching your filters' : 'From your vehicles', '', 'clock'], ['Confirmed Payments', money($spent), 'Paid and receipted', '', 'money']]) ?>

<section class="panel">
  <?php if (!$list['rows']): ?><?= empty_state($filtered ? 'No visits match' : 'No visits yet', $filtered ? 'Try another search or period.' : 'Visits of your verified vehicles appear here.') ?><?php else: ?>
  <ul class="visit-list">
    <?php foreach ($list['rows'] as $s): ?>
    <li>
      <span class="tile-icon tile-icon-sm"><?= icon(VEHICLE_ICONS[$s['vehicle_type']] ?? 'car', 18) ?></span>
      <div class="grow">
        <div class="res-past-title"><a class="strong" href="<?= e(url('lot', ['id' => $s['lot_id']])) ?>"><?= e($s['lot_name']) ?></a>
          <?= $s['status'] === 'Active' ? badge('Parked now', 'blue') : ($s['is_paid'] ? badge('Paid', 'green') : badge($s['status'], 'grey')) ?></div>
        <small class="visit-loc"><?= icon('pin', 13) ?><?= e($s['lot_address']) ?> · <?= e($s['area']) ?></small>
        <small class="muted"><span class="plate"><?= e($s['plate_number']) ?></span> · <?= e(when($s['time_in'], 'M j, Y g:i A')) ?><?= $s['time_out'] ? ' – ' . e(when($s['time_out'], date('Y-m-d', strtotime($s['time_out'])) === date('Y-m-d', strtotime($s['time_in'])) ? 'g:i A' : 'M j, g:i A')) . ' (' . e(duration_label($s['time_in'], $s['time_out'])) . ')' : ' · ' . e(duration_label($s['time_in'])) . ' so far' ?></small>
      </div>
      <div class="visit-end">
        <?php if ($s['total_amount'] !== null): ?><b class="num"><?= e(money($s['total_amount'])) ?></b><?php endif; ?>
        <?php if ($s['is_paid']): ?>
          <button type="button" class="btn btn-sm btn-outline" data-open="receipt<?= (int)$s['id'] ?>">View Receipt</button>
          <a class="btn btn-sm btn-light" href="<?= e(url('lot', ['id' => $s['lot_id'], 'visit' => $s['id']])) ?>#reviews"><?= $s['review_id'] ? 'Edit Review' : 'Review' ?></a>
        <?php endif; ?>
      </div>
    </li>
    <?php endforeach; ?>
  </ul>
  <?= pager($list) ?><?php endif; ?>
</section>

<?php foreach ($list['rows'] as $s): if (!$s['is_paid']) continue; ?>
<dialog class="modal modal-sm receipt-modal print-blocked" id="receipt<?= (int)$s['id'] ?>" aria-label="Receipt <?= e($s['receipt_no']) ?>">
  <div class="modal-head"><h2>Receipt</h2><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <?= partial('receipt_card', ['s' => $s]) ?>
  <p class="muted small center">Receipts are kept here for viewing. Ask the guard if you need a printed copy.</p>
</dialog>
<?php endforeach; ?>
<?php endif; ?>
