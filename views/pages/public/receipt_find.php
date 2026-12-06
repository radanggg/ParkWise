<?= page_header('Find My Receipt', 'Use the receipt number and plate number printed on your parking receipt.') ?>
<section class="panel no-print"><form class="filters receipt-search" method="get" action="index.php">
  <input type="hidden" name="r" value="receipt/find">
  <div class="field"><label for="rf-receipt">Receipt Number</label><input id="rf-receipt" name="receipt" value="<?= e(query('receipt')) ?>" placeholder="PW-20261202-000123-K7QX" required autocomplete="off" autocapitalize="characters"></div>
  <div class="field"><label for="rf-plate">Plate Number</label><input id="rf-plate" name="plate" value="<?= e(query('plate')) ?>" placeholder="ABC 1234" required autocomplete="off" autocapitalize="characters"></div>
  <div class="filter-actions"><button class="btn btn-primary"><?= icon('search', 16) ?>Find Receipt</button></div>
</form></section>
<?php if ($error): ?><div class="alert alert-red no-print" role="alert"><span><?= e($error) ?></span></div><?php endif; ?>
<?php if ($s): ?>
<?php require VIEW_DIR . '/pages/account/receipt.php'; ?>
<section class="panel no-print"><div class="panel-body review-cta"><span><?= icon('star', 18) ?> Parked at <b><?= e($s['lot_name']) ?></b>? Share how it went with other drivers.</span><a class="btn btn-sm" href="<?= e(url('lot', ['id' => $s['lot_id']])) ?>#reviews">Rate Your Visit</a></div></section>
<?php endif; ?>
