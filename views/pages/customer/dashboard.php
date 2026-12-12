<?php $hour = (int)date('G'); $greet = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening'); ?>
<section class="welcome">
  <div>
    <p class="eyebrow eyebrow-light"><?= e(date('l, F j')) ?></p>
    <h1><?= e($greet) ?>, <?= e($user['first_name']) ?>.</h1>
  </div>
  <form class="welcome-search" method="get" action="index.php" role="search">
    <input type="hidden" name="r" value="find">
    <label class="sr-only" for="dashQ">Search parking</label>
    <input id="dashQ" name="q" placeholder="Search parking">
    <button type="button" class="btn btn-outline-light" data-locate><?= icon('nav') ?>Near Me</button>
    <button class="btn btn-white"><?= icon('search') ?>Find Parking</button>
  </form>
  <p class="welcome-note" data-locate-note hidden role="status"></p>
</section>
<?php if (in_array($user['id_status'], ['none', 'rejected'], true)): ?><div class="alert alert-amber"><span><?= icon('user', 16) ?> <b><?= $user['id_status'] === 'rejected' ? 'Please upload your ID again.' : 'Add your valid ID and driver\'s license.' ?></b> They confirm you are a real driver.</span><a class="btn btn-sm" href="<?= e(url('profile')) ?>#identity">Open Settings</a></div><?php endif; ?>
<?php foreach ($parkedNow as $s): ?><div class="alert alert-blue"><span><?= icon('car', 16) ?> <b><?= e($s['plate_number']) ?></b> is parked at <b><?= e($s['lot_name']) ?></b> since <?= e(when($s['time_in'], 'g:i A')) ?> (<span data-since="<?= strtotime($s['time_in']) ?>"><?= e(duration_label($s['time_in'])) ?></span>).</span></div><?php endforeach; ?>
<?php foreach ($upcoming as $r): $arrival = strtotime($r['arrival_at']); ?><div class="alert alert-blue"><span><?= icon('calendar', 16) ?> Reservation <b><?= e($r['code']) ?></b> at <b><?= e($r['lot_name']) ?></b> for <span class="plate"><?= e($r['plate_number']) ?></span>, <?= e(when($r['arrival_at'], 'M j, g:i A')) ?> · <span class="countdown"><?= $arrival > time() ? 'arrive in' : 'held for' ?> <b data-until="<?= $arrival > time() ? $arrival : strtotime($r['expires_at']) ?>"><?= e(countdown_label(($arrival > time() ? $arrival : strtotime($r['expires_at'])) - time())) ?></b></span></span><a href="<?= e(url('customer/reservation', ['id' => $r['id']])) ?>">View</a></div><?php endforeach; ?>
<?= stats([
  ['Parking Visits', (string)$visits, 'From your vehicles', '', 'clock'],
  ['Vehicles', (string)count($vehicles), $vehicles ? 'Default: ' . $vehicles[0]['plate_number'] : 'Add one with a receipt', '', 'car'],
  ['Saved Parking', (string)$savedCount, 'On every device', '', 'heart'],
  ['To Review', (string)count($toReview), 'Paid visits without a review', '', 'star'],
]) ?>
<div class="columns">
  <section class="panel"><div class="panel-head"><h2>Nearby Parking</h2><a href="<?= e(url('find')) ?>">View All</a></div>
    <?php if (!$lots): ?><?= empty_state('No parking businesses available') ?><?php else: ?>
    <div class="panel-body"><?= partial('parking_map', ['mapData' => $mapData, 'class' => 'map-short']) ?></div>
    <ul class="rows" data-distance-list="sort" data-limit="4"><?php foreach ($lots as $i => $l): ?>
      <li data-lat="<?= e($l['latitude']) ?>" data-lng="<?= e($l['longitude']) ?>" <?= $i >= 4 ? 'hidden' : '' ?>><img class="row-thumb" src="<?= e($l['image']) ?>" alt=""><div class="grow"><b><a href="<?= e(url('lot', ['id' => $l['id']])) ?>"><?= e($l['name']) ?></a></b> <?= state_badge($l) ?><small><?= e($l['address']) ?> · <?= e(lot_rate_label($l)) ?><span hidden> · <b data-distance></b></span></small></div><div class="num"><b class="big-num"><span <?= live($l, 'available') ?>><?= $l['available'] ?></span><small> / <?= $l['total_spaces'] ?></small></b><small>available</small></div></li>
    <?php endforeach; ?></ul><?php endif; ?></section>
  <div>
    <?php if ($toReview): ?>
    <section class="panel"><div class="panel-head"><h2>Rate Your Visits</h2><a href="<?= e(url('customer/reviews')) ?>">View All</a></div>
      <ul class="rows"><?php foreach ($toReview as $s): ?><li><span class="tile-icon tile-icon-sm"><?= icon('star', 17) ?></span><div class="grow"><b><?= e($s['lot_name']) ?></b><small><span class="plate"><?= e($s['plate_number']) ?></span> · <?= e(when($s['time_out'], 'M j, g:i A')) ?></small></div><a class="btn btn-light btn-sm" href="<?= e(url('lot', ['id' => $s['lot_id'], 'visit' => $s['id']])) ?>#reviews">Review</a></li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>
    <section class="panel"><div class="panel-head"><h2>My Vehicles</h2><a href="<?= e(url('customer/vehicles')) ?>">Manage</a></div>
      <?php if (!$vehicles): ?><?= empty_state('No vehicles yet', 'Add a vehicle with the receipt of a paid visit to see its parking history here.', '<a class="btn btn-primary btn-sm" href="' . e(url('customer/vehicles')) . '">Add Vehicle</a>') ?><?php else: ?>
      <ul class="rows"><?php foreach ($vehicles as $v): ?><li><span class="tile-icon tile-icon-sm"><?= icon(VEHICLE_ICONS[$v['vehicle_type']] ?? 'car', 18) ?></span><div class="grow"><span class="plate"><?= e($v['plate_number']) ?></span><small><?= e($v['make_model'] ?: $v['vehicle_type']) ?></small></div><?= $v['is_default'] ? badge('Default', 'blue') : '' ?></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
  </div>
</div>
