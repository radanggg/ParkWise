<?php
/** Owners, guards and the Super Admin can print; a customer only views it (their history keeps every receipt). */
$canPrint = current_role() !== 'customer';
?>
<?php if ($canPrint): ?><div class="actions no-print"><button type="button" class="btn btn-primary" data-print><?= icon('print') ?>Print Receipt</button></div>
<?php else: ?><div class="actions no-print"><a class="btn" href="<?= e(url('customer/vehicles')) ?>"><?= icon('back', 16) ?>Parking History</a></div><?php endif; ?>
<div class="<?= $canPrint ? '' : 'print-blocked' ?>"><?= partial('receipt_card', ['s' => $s]) ?></div>
