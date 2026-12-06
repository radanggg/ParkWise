<?= page_header('Platform Overview') ?>
<?= stats([
  ['Visits Today', (string)$visitsToday, 'Vehicle entries on the platform', '', 'car'],
  ['Business Owners', (string)($roles['owner'] ?? 0), 'Verified owners · ' . ($roles['guard'] ?? 0) . ' guards', '', 'building'],
  ['Upcoming Reservations', (string)(int)$reservations['pending'], (int)$reservations['decided'] ? round($reservations['no_shows'] / $reservations['decided'] * 100) . '% no-shows in 30 days' : 'No-show rate after the first arrivals', '', 'calendar'],
  ['Customers', (string)($roles['customer'] ?? 0), 'Optional driver accounts', '', 'user'],
  ['Approved Businesses', (string)($approval['Approved'] ?? 0), 'Visible to drivers · ' . array_sum($approval) . ' registered', '', 'check'],
  ['Pending Approvals', (string)(($approval['Pending'] ?? 0) + $pendingAppCount), $pendingAppCount . ' owners, ' . ($approval['Pending'] ?? 0) . ' businesses', '', 'file'],
  ['Active Accounts', (string)(($status['Active'] ?? 0) + ($status['Warned'] ?? 0)), ($status['Warned'] ?? 0) . ' with a warning', '', 'users'],
  ['Suspended Accounts', (string)(($status['Suspended'] ?? 0) + ($status['Revoked'] ?? 0)), ($status['Revoked'] ?? 0) . ' revoked', '', 'x'],
]) ?>
<div class="columns">
<div>
<section class="panel"><div class="panel-head"><h2>Parking Activity (14 Days)</h2><a href="<?= e(url('admin/monitoring', ['tab' => 'parking'])) ?>">View Details</a></div><div class="panel-body"><?= column_chart($days, ['entries' => ['Entries', 'series-1'], 'exits' => ['Exits', 'series-2']], static fn($v) => rtrim(rtrim(number_format($v, 1), '0'), '.'), 'Platform vehicle entries and exits per day') ?></div></section>
<section class="panel"><div class="panel-head"><h2>Recent Activity</h2><a href="<?= e(url('admin/monitoring')) ?>">View All</a></div><?php if (!$logs): ?><?= empty_state('No recent activity') ?><?php endif; ?><ul class="rows"><?php foreach ($logs as $g): ?><li><div class="grow"><b><?= e($g['action']) ?></b> <?= e($g['target']) ?><small><?= e($g['actor']) ?> · <?= e(when($g['created_at'])) ?></small></div></li><?php endforeach; ?></ul></section>
</div>
<div>
<section class="panel"><div class="panel-head"><h2>Pending Approvals</h2></div><?php if (!$pendingApps && !$pendingLots): ?><?= empty_state('No pending reviews') ?><?php else: ?><ul class="rows"><?php foreach ($pendingApps as $a): ?><li><div class="grow"><b><?= e($a['applicant_name']) ?></b><small>Owner application · <?= e($a['business_name']) ?></small></div><a class="btn btn-sm" href="<?= e(url('admin/application', ['id' => $a['id']])) ?>">Review</a></li><?php endforeach; foreach ($pendingLots as $l): ?><li><div class="grow"><b><?= e($l['name']) ?></b><small>Business · <?= e($l['owner_name']) ?></small></div><a class="btn btn-sm" href="<?= e(url('admin/business', ['id' => $l['id']])) ?>">Review</a></li><?php endforeach; ?></ul><?php endif; ?></section>
<section class="panel"><div class="panel-head"><h2>Platform Occupancy</h2><a href="<?= e(url('admin/businesses')) ?>">View Map</a></div><div class="panel-body"><?php $pct = $capacity ? (int)round($occupied / $capacity * 100) : 0; ?><div class="occupancy"><dl><div><dt>Available</dt><dd class="strong"><?= max(0, $capacity - $occupied) ?></dd></div><div><dt>Occupied</dt><dd><?= $occupied ?></dd></div><div><dt>Total Capacity</dt><dd><?= $capacity ?></dd></div></dl><div class="meter"><i style="width:<?= min(100, $pct) ?>%"></i></div><p class="meter-label"><span><b><?= $pct ?>%</b> occupied, approved businesses</span></p></div></div></section>
</div></div>
