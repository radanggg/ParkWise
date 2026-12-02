<?= page_header('My Parking Businesses', '', '<a class="btn btn-primary" href="' . e(url('owner/business/new')) . '">' . icon('plus') . 'Add Parking Business</a>') ?>
<?= stats([['Businesses', (string)$totals['businesses'], 'Registered under your account', '', 'building'], ['Total Capacity', (string)$totals['capacity'], 'Across all businesses', '', 'grid'], ['Occupied Now', (string)$totals['occupied'], 'Vehicles currently parked', '', 'car'], ['Available Now', (string)$totals['available'], 'Open spaces right now', '', 'check'], ['Entries Today', (string)$totals['entries_today'], 'Vehicles recorded in', '', 'in'], ['Exits Today', (string)$totals['exits_today'], 'Vehicles recorded out', '', 'out'], ['Recorded Fees Today', money($totals['fees_today']), 'Calculated at exit', '', 'money'], ['Recorded Fees This Month', money($totals['fees_month']), 'Payment confirmed: ' . money($totals['paid_month']), '', 'chart']]) ?>
<?php if (!$allCount): ?><section class="panel"><?= empty_state('No parking businesses', '', '<a class="btn btn-primary" href="' . e(url('owner/business/new')) . '">Add Parking Business</a>') ?></section>
<?php else: ?>
<section class="panel"><form class="filters" method="get" action="index.php"><input type="hidden" name="r" value="owner/businesses">
  <div class="field grow"><label for="q">Search</label><input id="q" name="q" value="<?= e(query('q')) ?>"></div>
  <div class="field"><label for="status">Status</label><select id="status" name="status"><?php foreach (['' => 'All', 'open' => 'Open', 'closed' => 'Closed', 'full' => 'Full', 'pending' => 'Pending approval', 'attention' => 'Rejected or suspended'] as $k => $l): ?><option value="<?= $k ?>" <?= query('status') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="filter-actions"><button class="btn btn-primary">Apply</button><a class="btn" href="<?= e(url('owner/businesses')) ?>">Clear</a></div></form>
<?php if (!$lots): ?><?= empty_state('No businesses match') ?></section><?php else: ?></section>
<div class="card-grid"><?php foreach ($lots as $l): ?>
  <article class="biz-card" data-lot-card="<?= $l['id'] ?>">
    <div class="biz-photo"><img src="<?= e($l['image']) ?>" alt="<?= e($l['name']) ?>" loading="lazy"><span class="photo-chip tone-<?= e($l['state'] === 'Open' ? $l['vacancy_tone'] : $l['state_tone']) ?>"><b <?= live($l, 'available') ?>><?= $l['available'] ?></b> free · <span <?= live($l, 'vacancy') ?>><?= e($l['vacancy']) ?></span></span></div>
    <div class="biz-body">
      <div class="biz-title"><h3><a href="<?= e(url('owner/business', ['id' => $l['id']])) ?>"><?= e($l['name']) ?></a></h3><?= state_badge($l) ?></div>
      <ul class="biz-meta"><li><?= icon('pin', 15) ?><span><?= e($l['address']) ?>, <?= e($l['area']) ?></span></li><li><?= icon('clock', 15) ?><span><?= e(hours_label($l)) ?></span></li></ul>
      <?= occupancy($l) ?>
      <div class="biz-foot"><span class="biz-price"><?= e(lot_rate_label($l)) ?></span><span class="actions"><?php if ($l['has_location'] && config('maptiler_key') !== ''): ?><button type="button" class="btn btn-light btn-sm" data-show-on-map="<?= $l['id'] ?>"><?= icon('map', 15) ?>Map</button><?php endif; ?><a class="btn btn-primary btn-sm" href="<?= e(url('owner/business', ['id' => $l['id']])) ?>">View Details</a></span></div>
    </div></article><?php endforeach; ?></div>
<section class="panel"><div class="panel-head"><h2>Locations</h2></div><div class="panel-body"><?= partial('parking_map', ['mapData' => $mapData]) ?></div></section>
<?php endif; endif; ?>
