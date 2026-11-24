<?= page_header('My Vehicles', 'Visits are added to your history from the moment a plate is registered.') ?>
<div class="columns">
  <section class="panel"><?php if (!$vehicles): ?><?= empty_state('No vehicles yet', 'Add your plate number to see your parking visits.') ?><?php else: ?><ul class="rows"><?php foreach ($vehicles as $v): ?>
    <li><div class="grow"><span class="plate"><?= e($v['plate_number']) ?></span> <?= $v['is_default'] ? badge('Default', 'blue') : '' ?><small><?= e($v['make_model']) ?> · <?= e($v['vehicle_type']) ?><?= $v['color'] ? ' · ' . e($v['color']) : '' ?></small></div>
    <?php if (!$v['is_default']): ?><?= action_button('customer/vehicle/default', ['id' => $v['id']], 'Set default', 'link-btn') ?><?php endif; ?>
    <?= action_button('customer/vehicle/delete', ['id' => $v['id']], 'Remove', 'link-btn danger', 'Remove ' . $v['plate_number'] . '? Its visits will leave your history.') ?></li><?php endforeach; ?></ul><?php endif; ?></section>
  <section class="panel"><div class="panel-head"><h2>Add a vehicle</h2></div><div class="panel-body"><form class="form" method="post" action="<?= e(url('customer/vehicle/add')) ?>"><?= csrf_field() ?>
    <?= field('plate_number', 'Plate number', '', ['required' => true, 'attrs' => 'maxlength="15" placeholder="ABC 1234" autocomplete="off"']) ?>
    <?= field('make_model', 'Make and model', '', ['required' => true, 'attrs' => 'maxlength="100"']) ?>
    <?= field('vehicle_type', 'Type', 'Sedan', ['options' => array_combine(VEHICLE_TYPES, VEHICLE_TYPES)]) ?>
    <?= field('color', 'Color', '', ['optional' => true, 'attrs' => 'maxlength="40"']) ?>
    <button class="btn btn-primary">Add vehicle</button></form></div></section>
</div>
