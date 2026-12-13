<?php
/** @var array $vehicles, $recent; ?string $from, $to */
$mode = query('add') === 'receipt' ? 'receipt' : 'register';
$hasErrors = (bool)form_state()['errors'];
$addButton = '<button type="button" class="btn btn-primary" data-open="vehicleDialog">' . icon('plus') . 'Add Vehicle</button>';
$statusBadge = static fn(array $v): string => match ($v['status']) {
    'pending' => badge('Waiting for check', 'amber'),
    'rejected' => badge('Rejected', 'red'),
    default => $v['is_default'] ? badge('Default', 'blue') : badge('Verified', 'green'),
};
?>
<?= page_header('My Vehicles', 'Verified vehicles show their visits in your parking history.', $addButton) ?>

<?php if (!$vehicles): ?>
  <section class="panel"><?= empty_state('No vehicles yet', 'Register a vehicle with its OR/CR, or add one you already parked with using the receipt of a paid visit.', $addButton) ?></section>
<?php else: ?>
  <div class="tile-grid">
    <?php foreach ($vehicles as $v): ?>
      <article class="tile vehicle-tile<?= $v['is_default'] && $v['status'] === 'verified' ? ' is-default' : '' ?><?= $v['status'] !== 'verified' ? ' is-' . e($v['status']) : '' ?>">
        <div class="tile-top">
          <span class="tile-icon"><?= icon(VEHICLE_ICONS[$v['vehicle_type']] ?? 'car', 22) ?></span>
          <?= $statusBadge($v) ?>
        </div>
        <p class="plate plate-lg"><?= e($v['plate_number']) ?></p>
        <h3><?= e($v['make_model'] ?: $v['vehicle_type']) ?></h3>
        <ul class="tile-facts">
          <li><span>Type</span><b><?= e($v['vehicle_type']) ?></b></li>
          <li><span>Color</span><b><?= e($v['color'] ?: '—') ?></b></li>
          <li><span>Added with</span><b><?= $v['proof'] === 'orcr' ? 'OR/CR' : 'Receipt' ?></b></li>
          <li><span><?= $v['status'] === 'verified' ? 'History from' : 'Sent' ?></span><b><?= e(when($v['status'] === 'verified' ? $v['verified_from'] : $v['created_at'], 'M j, Y')) ?></b></li>
        </ul>
        <?php if ($v['status'] === 'pending'): ?><p class="muted small">The administrator is checking the OR/CR<?= $v['auth_letter_file'] ? ' and authorization letter' : '' ?>.</p><?php endif; ?>
        <?php if ($v['status'] === 'rejected'): ?><p class="tile-note"><?= icon('info', 15) ?><span><?= e($v['review_note'] ?: 'The documents could not be verified.') ?></span></p><?php endif; ?>
        <div class="tile-foot">
          <?php if ($v['status'] === 'rejected'): ?>
            <button type="button" class="btn btn-light btn-sm" data-open="vehicleDialog" data-set-plate_number="<?= e($v['plate_number']) ?>" data-set-color="<?= e((string)$v['color']) ?>" data-set-make_model="<?= e((string)$v['make_model']) ?>">Send Again</button>
          <?php elseif ($v['status'] === 'verified' && !$v['is_default']): ?><?= action_button('customer/vehicle/default', ['id' => $v['id']], 'Set as Default', 'btn btn-light btn-sm') ?>
          <?php else: ?><span class="muted small"><?= $v['status'] === 'pending' ? 'Usually within a day' : 'Default vehicle' ?></span><?php endif; ?>
          <?= action_button('customer/vehicle/delete', ['id' => $v['id']], 'Remove', 'link-btn danger', ['title' => 'Remove ' . $v['plate_number'] . '?', 'icon' => 'x', 'ok' => 'Remove Vehicle',
            'text' => $v['status'] === 'verified' ? 'Its visits will leave your parking history. Adding it again needs its OR/CR or a receipt.' : 'Its documents are deleted.']) ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<section class="panel" aria-labelledby="recentHeading">
  <div class="panel-head"><div><h2 id="recentHeading">Recent History</h2><p class="muted small">The latest visits of your verified vehicles.</p></div><a href="<?= e(url('customer/history')) ?>">Full History</a></div>
  <form class="filters filters-compact" method="get" action="index.php"><input type="hidden" name="r" value="customer/vehicles">
    <div class="field"><label for="vfrom">From</label><input type="date" id="vfrom" name="from" value="<?= e((string)$from) ?>" max="<?= date('Y-m-d') ?>"></div>
    <div class="field"><label for="vto">To</label><input type="date" id="vto" name="to" value="<?= e((string)$to) ?>" max="<?= date('Y-m-d') ?>"></div>
    <div class="filter-actions"><button class="btn btn-primary">Filter</button><?php if ($from || $to): ?><a class="btn" href="<?= e(url('customer/vehicles')) ?>">Clear</a><?php endif; ?></div>
  </form>
  <?php if (!$recent): ?><?= empty_state($from || $to ? 'No visits in these dates' : 'No visits yet', $from || $to ? 'Try a wider date range.' : 'Visits of your verified vehicles appear here.') ?><?php else: ?>
  <ul class="rows">
    <?php foreach ($recent as $s): ?>
    <li><span class="tile-icon tile-icon-sm"><?= icon(VEHICLE_ICONS[$s['vehicle_type']] ?? 'car', 17) ?></span>
      <div class="grow"><b><?= e($s['lot_name']) ?></b> <?= $s['status'] === 'Active' ? badge('Parked now', 'blue') : '' ?>
        <small><span class="plate"><?= e($s['plate_number']) ?></span> · <?= e(when($s['time_in'], 'M j, Y g:i A')) ?><?= $s['time_out'] ? ' – ' . e(when($s['time_out'], 'g:i A')) : '' ?> · <?= e($s['lot_address']) ?></small></div>
      <?php if ($s['is_paid']): ?><div class="num"><b><?= e(money($s['total_amount'])) ?></b><small><a href="<?= e(url('receipt', ['id' => $s['id']])) ?>">Receipt</a></small></div><?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul><?php endif; ?>
</section>

<dialog class="modal modal-vehicle" id="vehicleDialog" aria-labelledby="vehicleTitle" <?= $hasErrors || query('add') !== '' ? 'data-autoopen' : '' ?>>
  <div class="modal-head"><h2 id="vehicleTitle">Add Vehicle</h2><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="add-mode">
    <div class="segmented" role="radiogroup" aria-label="How to add the vehicle">
      <label><input type="radio" name="add_mode" value="register" <?= $mode === 'register' ? 'checked' : '' ?>><span><?= icon('file', 15) ?>Register a New Vehicle</span></label>
      <label><input type="radio" name="add_mode" value="receipt" <?= $mode === 'receipt' ? 'checked' : '' ?>><span><?= icon('car', 15) ?>Add with a Receipt</span></label>
    </div>

    <form class="form add-form add-form-register" method="post" action="<?= e(url('customer/vehicle/register')) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
      <p class="note"><?= icon('info', 16) ?>Upload the vehicle's OR/CR. If it is registered to someone else, add their authorization letter. The administrator checks them before the vehicle's visits show in your history.</p>
      <div class="form-grid">
        <?= field('plate_number', 'Plate Number', '', ['id' => '-r', 'required' => true, 'attrs' => 'maxlength="15" placeholder="ABC 1234" autocomplete="off" autocapitalize="characters"']) ?>
        <?= field('vehicle_type', 'Vehicle Type', 'Car', ['id' => '-r', 'required' => true, 'options' => array_combine(array_keys(VEHICLE_ICONS), array_keys(VEHICLE_ICONS))]) ?>
        <?= field('make_model', 'Make and Model', '', ['id' => '-r', 'optional' => true, 'attrs' => 'maxlength="100" placeholder="Toyota Vios"']) ?>
        <?= field('color', 'Color', '', ['id' => '-r', 'required' => true, 'attrs' => 'maxlength="40" placeholder="Silver"']) ?>
        <?= field('orcr_file', 'OR/CR', '', ['type' => 'file', 'required' => true, 'class' => 'span-2', 'attrs' => 'accept=".jpg,.jpeg,.png,.pdf"', 'hint' => 'Official receipt and certificate of registration: a clear photo or PDF, up to ' . (int)(DOCUMENT_MAX_BYTES / 1048576) . ' MB.']) ?>
        <?= field('auth_letter_file', 'Authorization Letter', '', ['type' => 'file', 'optional' => true, 'class' => 'span-2', 'attrs' => 'accept=".jpg,.jpeg,.png,.pdf"', 'hint' => 'Only when the OR/CR is not in your name.']) ?>
      </div>
      <div class="actions form-actions"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Send for Checking</button></div>
    </form>

    <form class="form add-form add-form-receipt" method="post" action="<?= e(url('customer/vehicle/add')) ?>"><?= csrf_field() ?>
      <p class="note"><?= icon('info', 16) ?>Already parked with this vehicle? Use the receipt of any paid visit. It is checked at once, and your history starts at that visit.</p>
      <div class="form-grid">
        <?= field('plate_number', 'Plate Number', '', ['required' => true, 'attrs' => 'maxlength="15" placeholder="ABC 1234" autocomplete="off" autocapitalize="characters"']) ?>
        <?= field('receipt_no', 'Receipt Number', '', ['required' => true, 'attrs' => 'maxlength="40" placeholder="PW-20261202-000123-K7QX" autocomplete="off" autocapitalize="characters"']) ?>
        <?= field('make_model', 'Make and Model', '', ['optional' => true, 'attrs' => 'maxlength="100" placeholder="Toyota Vios"']) ?>
        <?= field('color', 'Color', '', ['required' => true, 'attrs' => 'maxlength="40" placeholder="Silver"']) ?>
      </div>
      <p class="muted small">No receipt yet? Ask the guard for one when you pay on your next visit.</p>
      <div class="actions form-actions"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Add Vehicle</button></div>
    </form>
  </div>
</dialog>
