<?php $addButton = '<button type="button" class="btn btn-primary" data-open="vehicleDialog">' . icon('plus') . 'Add Vehicle</button>'; ?>
<?= page_header('My Vehicles', 'Visits of these plates appear in your parking history, from the receipt you added them with.', $vehicles ? $addButton : '') ?>
<?php if (!$vehicles): ?>
  <section class="panel"><?= empty_state('No vehicles yet', 'You need the receipt of one paid visit with the vehicle. It proves the plate is yours.', $addButton) ?></section>
<?php else: ?>
  <div class="tile-grid">
    <?php foreach ($vehicles as $v): ?>
      <article class="tile vehicle-tile<?= $v['is_default'] ? ' is-default' : '' ?>">
        <div class="tile-top">
          <span class="tile-icon"><?= icon(VEHICLE_ICONS[$v['vehicle_type']] ?? 'car', 22) ?></span>
          <?= $v['is_default'] ? badge('Default', 'blue') : '' ?>
        </div>
        <p class="plate plate-lg"><?= e($v['plate_number']) ?></p>
        <h3><?= e($v['make_model'] ?: $v['vehicle_type']) ?></h3>
        <ul class="tile-facts">
          <li><span>Type</span><b><?= e($v['vehicle_type']) ?></b></li>
          <li><span>Color</span><b><?= e($v['color'] ?: '—') ?></b></li>
          <li><span>History from</span><b><?= e(when($v['verified_from'], 'M j, Y')) ?></b></li>
        </ul>
        <div class="tile-foot">
          <?php if (!$v['is_default']): ?><?= action_button('customer/vehicle/default', ['id' => $v['id']], 'Set as Default', 'btn btn-light btn-sm') ?><?php else: ?><span class="muted small">Default vehicle</span><?php endif; ?>
          <?= action_button('customer/vehicle/delete', ['id' => $v['id']], 'Remove', 'link-btn danger', 'Remove ' . $v['plate_number'] . '? Its visits will leave your history. Adding it again needs a receipt.') ?>
        </div>
      </article>
    <?php endforeach; ?>
    <button type="button" class="tile tile-add" data-open="vehicleDialog"><span class="tile-icon"><?= icon('plus', 22) ?></span><b>Add Vehicle</b><small>With the receipt of a paid visit</small></button>
  </div>
<?php endif; ?>

<dialog class="modal" id="vehicleDialog" aria-labelledby="vehicleTitle" <?= form_state()['errors'] ? 'data-autoopen' : '' ?>>
  <div class="modal-head"><h2 id="vehicleTitle">Add Vehicle</h2><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <form class="form" method="post" action="<?= e(url('customer/vehicle/add')) ?>"><?= csrf_field() ?>
    <p class="note"><?= icon('info', 16) ?>Use the receipt of any paid visit with this vehicle. Your history starts at that visit, so nobody can follow a car by its plate number alone.</p>
    <div class="form-grid">
      <?= field('plate_number', 'Plate Number', '', ['required' => true, 'attrs' => 'maxlength="15" placeholder="ABC 1234" autocomplete="off" autocapitalize="characters"']) ?>
      <?= field('receipt_no', 'Receipt Number', '', ['required' => true, 'attrs' => 'maxlength="40" placeholder="PW-20261202-000123-K7QX" autocomplete="off" autocapitalize="characters"']) ?>
      <?= field('make_model', 'Make and Model', '', ['optional' => true, 'attrs' => 'maxlength="100" placeholder="Toyota Vios"']) ?>
      <?= field('color', 'Color', '', ['optional' => true, 'attrs' => 'maxlength="40"']) ?>
    </div>
    <p class="muted small">No receipt yet? Ask the guard for one when you pay on your next visit.</p>
    <div class="actions form-actions"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Add Vehicle</button></div>
  </form>
</dialog>
