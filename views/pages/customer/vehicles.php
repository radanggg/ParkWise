<?= page_header('My Vehicles', 'Visits are added to your history from the moment a plate is registered.', '<button type="button" class="btn btn-primary" data-open="vehicleDialog">' . icon('plus') . 'Add vehicle</button>') ?>
<?php if (!$vehicles): ?>
  <section class="panel"><?= empty_state('No vehicles yet', 'Add your plate number to see your parking visits and write reviews.', '<button type="button" class="btn btn-primary" data-open="vehicleDialog">' . icon('plus') . 'Add vehicle</button>') ?></section>
<?php else: ?>
  <div class="tile-grid">
    <?php foreach ($vehicles as $v): ?>
      <article class="tile vehicle-tile<?= $v['is_default'] ? ' is-default' : '' ?>">
        <div class="tile-top">
          <span class="tile-icon"><?= icon('car', 22) ?></span>
          <?= $v['is_default'] ? badge('Default', 'blue') : '' ?>
        </div>
        <p class="plate plate-lg"><?= e($v['plate_number']) ?></p>
        <h3><?= e($v['make_model']) ?></h3>
        <ul class="tile-facts">
          <li><span>Type</span><b><?= e($v['vehicle_type']) ?></b></li>
          <li><span>Color</span><b><?= e($v['color'] ?: '—') ?></b></li>
          <li><span>Registered</span><b><?= e(when($v['created_at'], 'M j, Y')) ?></b></li>
        </ul>
        <div class="tile-foot">
          <?php if (!$v['is_default']): ?><?= action_button('customer/vehicle/default', ['id' => $v['id']], 'Set as default', 'btn btn-light btn-sm') ?><?php else: ?><span class="muted small">Used by default</span><?php endif; ?>
          <?= action_button('customer/vehicle/delete', ['id' => $v['id']], 'Remove', 'link-btn danger', 'Remove ' . $v['plate_number'] . '? Its visits will leave your history.') ?>
        </div>
      </article>
    <?php endforeach; ?>
    <button type="button" class="tile tile-add" data-open="vehicleDialog"><span class="tile-icon"><?= icon('plus', 22) ?></span><b>Add another vehicle</b><small>Car, motorcycle, van and more</small></button>
  </div>
<?php endif; ?>

<dialog class="modal" id="vehicleDialog" aria-labelledby="vehicleTitle" <?= form_state()['errors'] ? 'data-autoopen' : '' ?>>
  <div class="modal-head"><h2 id="vehicleTitle">Add a vehicle</h2><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <form class="form" method="post" action="<?= e(url('customer/vehicle/add')) ?>"><?= csrf_field() ?>
    <?= field('plate_number', 'Plate number', '', ['required' => true, 'attrs' => 'maxlength="15" placeholder="ABC 1234" autocomplete="off" autocapitalize="characters"']) ?>
    <?= field('make_model', 'Make and model', '', ['required' => true, 'attrs' => 'maxlength="100" placeholder="Toyota Vios"']) ?>
    <div class="form-grid"><?= field('vehicle_type', 'Type', 'Sedan', ['options' => array_combine(VEHICLE_TYPES, VEHICLE_TYPES)]) ?><?= field('color', 'Color', '', ['optional' => true, 'attrs' => 'maxlength="40"']) ?></div>
    <div class="actions form-actions"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Add vehicle</button></div>
  </form>
</dialog>
