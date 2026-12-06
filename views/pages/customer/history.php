<?= page_header('Parking History') ?>
<?php if (!$hasVehicles): ?>
  <section class="panel"><?= empty_state('No vehicles yet', 'Add a vehicle with the receipt of a paid visit. Its visits from then on appear here.', '<a class="btn btn-primary" href="' . e(url('customer/vehicles')) . '">' . icon('plus') . 'Add Vehicle</a>') ?></section>
<?php else: ?>
<?= stats([['Visits', (string)$list['total'], 'From your vehicles', '', 'clock'], ['Confirmed Payments', money($spent), 'Paid and receipted', '', 'money']]) ?>
<section class="panel"><?= partial('session_table', ['list' => $list, 'mode' => 'customer']) ?></section>
<?php endif; ?>
