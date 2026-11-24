<?= page_header('Welcome, ' . explode(' ', $user['full_name'])[0], 'Find open parking before you drive.') ?>
<section class="panel"><div class="panel-body"><form class="hero-search" method="get" action="index.php" role="search"><input type="hidden" name="r" value="find"><input name="q" placeholder="Search business name or street" aria-label="Search parking"><button type="button" class="btn" data-locate><?= icon('nav') ?>Use my location</button><button class="btn btn-primary"><?= icon('search') ?>Find Parking</button></form><p class="muted" data-locate-note hidden role="status"></p></div></section>
<?php foreach ($parkedNow as $s): ?><div class="alert alert-blue"><span><b><?= e($s['plate_number']) ?></b> is parked at <b><?= e($s['lot_name']) ?></b> since <?= e(when($s['time_in'], 'g:i A')) ?> (<span data-since="<?= strtotime($s['time_in']) ?>"><?= e(duration_label($s['time_in'])) ?></span>).</span></div><?php endforeach; ?>
<div class="columns">
  <div>
    <section class="panel"><div class="panel-head"><h2>Parking near you</h2><a href="<?= e(url('find')) ?>">Find Parking</a></div>
      <?php if (!$lots): ?><?= empty_state('No parking businesses are listed yet') ?><?php else: ?>
      <div class="panel-body"><?= map_panel($mapData, ['class' => 'map-short', 'list' => false]) ?></div>
      <ul class="rows" data-distance-list="sort" data-limit="4"><?php foreach ($lots as $i => $l): ?>
        <li data-lat="<?= e($l['latitude']) ?>" data-lng="<?= e($l['longitude']) ?>" <?= $i >= 4 ? 'hidden' : '' ?>><div class="grow"><b><a href="<?= e(url('lot', ['id' => $l['id']])) ?>"><?= e($l['name']) ?></a></b> <?= state_badge($l) ?><small><?= e($l['address']) ?> · <?= e(rate_short($l)) ?></small></div><div class="num"><b><span <?= live($l, 'available') ?>><?= $l['available'] ?></span> of <?= $l['total_spaces'] ?></b><small>available</small></div></li>
      <?php endforeach; ?></ul><?php endif; ?></section>
  </div>
  <div>
    <section class="panel"><div class="panel-head"><h2>Notifications</h2><a href="<?= e(url('notifications')) ?>">View all</a></div><?= $notifications ? partial('notification_list', ['items' => $notifications]) : empty_state('Nothing new') ?></section>
    <section class="panel"><div class="panel-head"><h2>My account</h2><a href="<?= e(url('profile')) ?>">Edit</a></div><div class="panel-body"><dl class="info"><div><dt>Name</dt><dd><?= e($user['full_name']) ?></dd></div><div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div><div><dt>Vehicles</dt><dd><?php if ($vehicles): foreach ($vehicles as $v): ?><span class="plate"><?= e($v['plate_number']) ?></span> <?php endforeach; else: ?><a href="<?= e(url('customer/vehicles')) ?>">Add a vehicle</a><?php endif; ?></dd></div><div><dt>Parking visits</dt><dd><a href="<?= e(url('customer/history')) ?>"><?= $visits ?></a></dd></div></dl></div></section>
  </div>
</div>
