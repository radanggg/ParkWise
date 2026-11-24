<?= page_header('My Parking Businesses', 'All your locations in one place.', '<a class="btn btn-primary" href="' . e(url('owner/business/new')) . '">' . icon('plus') . 'Add Parking Business</a>') ?>
<?= stats([['Businesses', (string)$totals['businesses']], ['Total capacity', (string)$totals['capacity']], ['Occupied now', (string)$totals['occupied']], ['Available now', (string)$totals['available']], ['Entries today', (string)$totals['entries_today']], ['Exits today', (string)$totals['exits_today']], ['Recorded fees today', money($totals['fees_today'])], ['Recorded fees this month', money($totals['fees_month']), 'Payment confirmed: ' . money($totals['paid_month'])]]) ?>
<?php if (!$allCount): ?><section class="panel"><?= empty_state('You have no parking businesses yet', 'Add your first business and submit it for approval.', '<a class="btn btn-primary" href="' . e(url('owner/business/new')) . '">Add Parking Business</a>') ?></section>
<?php else: ?>
<section class="panel"><form class="filters" method="get" action="index.php"><input type="hidden" name="r" value="owner/businesses">
  <div class="field grow"><label for="q">Search businesses</label><input id="q" name="q" value="<?= e(query('q')) ?>"></div>
  <div class="field"><label for="status">Status</label><select id="status" name="status"><?php foreach (['' => 'All', 'open' => 'Open', 'closed' => 'Closed', 'full' => 'Full', 'pending' => 'Pending approval', 'attention' => 'Rejected or suspended'] as $k => $l): ?><option value="<?= $k ?>" <?= query('status') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <button class="btn btn-primary">Apply</button><a class="btn" href="<?= e(url('owner/businesses')) ?>">Clear</a></form>
<?php if (!$lots): ?><?= empty_state('No businesses match') ?></section><?php else: ?></section>
<div class="card-grid"><?php foreach ($lots as $l): ?>
  <article class="biz-card" data-lot-card="<?= $l['id'] ?>"><img src="<?= e($l['image']) ?>" alt="<?= e($l['name']) ?>" loading="lazy"><div class="biz-body">
    <div class="biz-title"><h3><?= e($l['name']) ?></h3><?= state_badge($l) ?></div>
    <ul class="biz-meta"><li><?= icon('pin', 16) ?><span><?= e($l['address']) ?>, <?= e($l['area']) ?></span></li></ul>
    <?= occupancy($l) ?>
    <div class="biz-foot"><a class="btn btn-primary" href="<?= e(url('owner/business', ['id' => $l['id']])) ?>">View Details</a><?php if ($l['has_location'] && config('google_maps_key') !== ''): ?><button type="button" class="btn" data-show-on-map="<?= $l['id'] ?>">Show on map</button><?php endif; ?></div>
  </div></article><?php endforeach; ?></div>
<section class="panel"><div class="panel-head"><h2>Locations</h2></div><div class="panel-body"><?= map_panel($mapData, ['list' => false]) ?></div></section>
<?php endif; endif; ?>
