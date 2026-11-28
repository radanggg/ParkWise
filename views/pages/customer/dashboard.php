<?php $hour = (int)date('G'); $greet = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening'); ?>
<section class="welcome">
  <div>
    <p class="eyebrow eyebrow-light"><?= e(date('l, F j')) ?></p>
    <h1><?= e($greet) ?>, <?= e(explode(' ', $user['full_name'])[0]) ?>.</h1>
    <p>Find open parking before you drive.</p>
  </div>
  <form class="welcome-search" method="get" action="index.php" role="search">
    <input type="hidden" name="r" value="find">
    <label class="sr-only" for="dashQ">Search parking</label>
    <input id="dashQ" name="q" placeholder="Search parking">
    <button type="button" class="btn btn-outline-light" data-locate><?= icon('nav') ?>Near me</button>
    <button class="btn btn-white"><?= icon('search') ?>Find Parking</button>
  </form>
  <p class="welcome-note" data-locate-note hidden role="status"></p>
</section>
<?php foreach ($parkedNow as $s): ?><div class="alert alert-blue"><span><?= icon('car', 16) ?> <b><?= e($s['plate_number']) ?></b> is parked at <b><?= e($s['lot_name']) ?></b> since <?= e(when($s['time_in'], 'g:i A')) ?> (<span data-since="<?= strtotime($s['time_in']) ?>"><?= e(duration_label($s['time_in'])) ?></span>).</span></div><?php endforeach; ?>
<?= stats([['Parking visits', (string)$visits, 'From your registered plates', '', 'clock'], ['Vehicles', (string)count($vehicles), $vehicles ? 'Default: ' . $vehicles[0]['plate_number'] : 'Add one to track visits', '', 'car'], ['Parked now', (string)count($parkedNow), 'Active visits', '', 'pin'], ['Businesses nearby', (string)count($lots), 'Listed on ParkWise', '', 'building']]) ?>
<div class="columns">
  <section class="panel"><div class="panel-head"><h2>Parking near you</h2><a href="<?= e(url('find')) ?>">Open Find Parking →</a></div>
    <?php if (!$lots): ?><?= empty_state('No parking businesses are listed yet') ?><?php else: ?>
    <div class="panel-body"><?= partial('parking_map', ['mapData' => $mapData, 'class' => 'map-short']) ?></div>
    <ul class="rows" data-distance-list="sort" data-limit="4"><?php foreach ($lots as $i => $l): ?>
      <li data-lat="<?= e($l['latitude']) ?>" data-lng="<?= e($l['longitude']) ?>" <?= $i >= 4 ? 'hidden' : '' ?>><img class="row-thumb" src="<?= e($l['image']) ?>" alt=""><div class="grow"><b><a href="<?= e(url('lot', ['id' => $l['id']])) ?>"><?= e($l['name']) ?></a></b> <?= state_badge($l) ?><small><?= e($l['address']) ?> · <?= e(rate_short($l)) ?><span hidden> · <b data-distance></b></span></small></div><div class="num"><b class="big-num"><span <?= live($l, 'available') ?>><?= $l['available'] ?></span><small> / <?= $l['total_spaces'] ?></small></b><small>available</small></div></li>
    <?php endforeach; ?></ul><?php endif; ?></section>
  <div>
    <section class="panel"><div class="panel-head"><h2>Notifications</h2><a href="<?= e(url('notifications')) ?>">View all</a></div><?= $notifications ? partial('notification_list', ['items' => $notifications]) : empty_state('Nothing new', 'Entries and exits of your vehicles will appear here.') ?></section>
    <section class="panel"><div class="panel-head"><h2>My vehicles</h2><a href="<?= e(url('customer/vehicles')) ?>">Manage</a></div>
      <?php if (!$vehicles): ?><?= empty_state('No vehicles yet', '', '<a class="btn btn-primary btn-sm" href="' . e(url('customer/vehicles')) . '">Add a vehicle</a>') ?><?php else: ?>
      <ul class="rows"><?php foreach ($vehicles as $v): ?><li><span class="tile-icon tile-icon-sm"><?= icon('car', 18) ?></span><div class="grow"><span class="plate"><?= e($v['plate_number']) ?></span><small><?= e($v['make_model']) ?></small></div><?= $v['is_default'] ? badge('Default', 'blue') : '' ?></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
  </div>
</div>
