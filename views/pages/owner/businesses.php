<?php
/**
 * Owner dashboard: overall figures, every business as a card, every guard, and the Add Parking Business pop-up form.
 * @var array $lots filtered businesses, $totals owner_totals(), $guardCounts lot id => active guards, $docState lot id => lot_document_state(), $guards
 */
$t = $totals;
$slots = implode(' · ', array_map(static fn($type, $n) => vehicle_count($n, $type), array_keys($t['capacity_by_type']), $t['capacity_by_type']));
$filtered = query('q') !== '' || query('status') !== '';
?>
<?= page_header('Dashboard', 'Your parking businesses, slots and guards at a glance.', '<button type="button" class="btn btn-primary" data-open="addBusiness">' . icon('plus') . 'Add Parking Business</button>') ?>
<?php if ($t['docs_to_fix']): ?><div class="alert alert-amber"><span><?= icon('file', 16) ?> <b><?= $t['docs_to_fix'] ?> business <?= $t['docs_to_fix'] === 1 ? 'document is' : 'documents are' ?> missing or rejected.</b> Open the business and choose Documents. A business appears to drivers only after its documents are verified.</span></div><?php endif; ?>
<?= stats([
  ['Parking Businesses', (string)$t['businesses'], $t['approved'] . ' approved · ' . $t['pending'] . ' pending', '', 'building'],
  ['Parking Slots', (string)$t['capacity'], $slots !== '' ? $slots : 'Add a business to set slots', '', 'grid'],
  ['Available Now', (string)$t['available'], $t['occupied'] . ' occupied now', '', 'check'],
  ['Guards', (string)$t['guards'], $t['guard_jobs'] . ' assignment' . ($t['guard_jobs'] === 1 ? '' : 's') . ' across your businesses', '', 'shield'],
  ['Entries Today', (string)$t['entries_today'], $t['exits_today'] . ' exits today', '', 'in'],
  ['Recorded Fees Today', money($t['fees_today']), 'Calculated at exit', '', 'money'],
  ['Recorded Fees This Month', money($t['fees_month']), 'Payment confirmed: ' . money($t['paid_month']), '', 'chart'],
  ['Documents', (string)($t['businesses'] * count(LOT_DOCUMENTS) - $t['docs_to_fix'] - $t['docs_pending']), $t['docs_pending'] ? $t['docs_pending'] . ' waiting for review' : 'Verified business documents', '', 'file'],
]) ?>

<?php if ($allLots): ?>
<section class="panel biz-stats" aria-labelledby="statsTitle">
  <div class="panel-head"><div><h2 id="statsTitle">Statistics by Business</h2><p class="muted small">Today, this month and the last 30 days for each of your parking businesses.</p></div></div>
  <div class="table-wrap"><table class="stackable">
    <thead><tr><th>Business</th><th>In Use Now</th><th class="num">Entries Today</th><th class="num">Fees Today</th><th class="num">Fees This Month</th><th class="num">Average Stay</th><th class="num">Rating</th><th class="num">Upcoming Reservations</th><th>Last 7 Days</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($allLots as $l): $s = $lotStats[$l['id']]; $peak = max(1, ...array_column($s['week'], 'entries')); ?>
      <tr>
        <td data-label="Business"><a class="strong" href="<?= e(url('owner/business', ['id' => $l['id']])) ?>"><?= e($l['name']) ?></a><small class="muted block"><?= e($l['area']) ?></small></td>
        <td data-label="In Use Now"><span class="stat-use"><span class="meter meter-sm" role="img" aria-label="<?= $l['pct'] ?>% in use"><i class="tone-<?= e($l['vacancy_tone']) ?>" <?= live($l, 'bar') ?> style="width:<?= $l['pct'] ?>%"></i></span><b><?= $l['pct'] ?>%</b></span></td>
        <td class="num" data-label="Entries Today"><?= $s['entries_today'] ?></td>
        <td class="num" data-label="Fees Today"><?= e(money($s['fees_today'])) ?></td>
        <td class="num" data-label="Fees This Month"><?= e(money($s['fees_month'])) ?><small class="muted block"><?= e(money($s['paid_month'])) ?> confirmed</small></td>
        <td class="num" data-label="Average Stay"><?= $s['avg_secs_30'] !== null ? e(duration_label(date('Y-m-d H:i:s', 0), date('Y-m-d H:i:s', (int)$s['avg_secs_30']))) : '—' ?><small class="muted block"><?= $s['visits_30'] ?> visit<?= $s['visits_30'] === 1 ? '' : 's' ?> in 30 days</small></td>
        <td class="num" data-label="Rating"><?= $l['rating'] !== null ? '★ ' . number_format($l['rating'], 1) . '<small class="muted block">' . $l['review_count'] . ' review' . ($l['review_count'] === 1 ? '' : 's') . '</small>' : '<span class="muted">No reviews</span>' ?></td>
        <td class="num" data-label="Upcoming Reservations"><?= $s['upcoming'] ?></td>
        <td data-label="Last 7 Days"><span class="spark" role="img" aria-label="Entries on the last 7 days: <?= e(implode(', ', array_column($s['week'], 'entries'))) ?>"><?php foreach ($s['week'] as $d): ?><i style="height:<?= max(6, (int)round($d['entries'] / $peak * 100)) ?>%" title="<?= e(date('D, M j', strtotime($d['date']))) ?>: <?= $d['entries'] ?> entr<?= $d['entries'] === 1 ? 'y' : 'ies' ?>"<?= $d['entries'] ? '' : ' class="is-zero"' ?>></i><?php endforeach; ?></span></td>
        <td><a class="btn btn-sm btn-outline nowrap" href="<?= e(url('owner/business', ['id' => $l['id'], 'tab' => 'statistics'])) ?>"><?= icon('chart', 15) ?>Statistics</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>

<section class="dash-section" aria-labelledby="bizTitle">
  <div class="dash-head">
    <div><h2 id="bizTitle">My Parking Businesses</h2><p class="muted small"><?= $allCount ?> registered<?= $filtered ? ' · showing ' . count($lots) : '' ?></p></div>
    <?php if ($allCount): ?><form class="dash-filter" method="get" action="index.php"><input type="hidden" name="r" value="owner/businesses">
      <label class="dash-search"><?= icon('search', 16) ?><span class="sr-only">Search</span><input name="q" value="<?= e(query('q')) ?>" placeholder="Search businesses"></label>
      <label class="sr-only" for="status">Status</label><select id="status" name="status" data-autosubmit><?php foreach (['' => 'All businesses', 'open' => 'Open', 'closed' => 'Closed', 'full' => 'Full', 'pending' => 'Pending approval', 'attention' => 'Rejected or suspended'] as $k => $l): ?><option value="<?= $k ?>" <?= query('status') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      <?php if ($filtered): ?><a class="btn btn-sm" href="<?= e(url('owner/businesses')) ?>">Clear</a><?php endif; ?>
    </form><?php endif; ?>
  </div>
  <?php if (!$allCount): ?>
    <div class="dash-empty"><span><?= icon('building', 26) ?></span><div><h3>Add your first parking business</h3><p>Enter its details, slots and rates, and attach its business documents: name registration, tax declaration, zoning clearance, barangay clearance or Mayor's permit, and FSIC.</p></div><button type="button" class="btn btn-primary" data-open="addBusiness"><?= icon('plus') ?>Add Parking Business</button></div>
  <?php elseif (!$lots): ?>
    <section class="panel"><?= empty_state('No businesses match', '', '<a class="btn btn-sm" href="' . e(url('owner/businesses')) . '">Clear Filters</a>') ?></section>
  <?php else: ?>
    <div class="ob-grid"><?php foreach ($lots as $l): ?><?= partial('owner_lot_card', ['lot' => $l, 'guards' => (int)($guardCounts[$l['id']] ?? 0), 'docs' => $docState[$l['id']]]) ?><?php endforeach; ?></div>
  <?php endif; ?>
</section>

<?php if ($allCount): ?>
<div class="columns">
  <section class="panel" aria-labelledby="guardsTitle">
    <div class="panel-head"><div><h2 id="guardsTitle">Guards</h2><p class="muted small">Add guards from a business's Guards tab. One guard can work at several businesses, also for other owners.</p></div></div>
    <?php if (!$guards): ?><?= empty_state('No guards yet', 'Open a business and choose Guards to add one by name and contact number.') ?>
    <?php else: ?><ul class="rows guard-list"><?php foreach ($guards as $g): ?>
      <li><span class="avatar"><?= e(initials($g['full_name'])) ?></span>
        <div class="grow"><b><?= e($g['full_name']) ?></b><small><?= e($g['phone'] ?? 'No contact number') ?><?= !in_array($g['account_status'], LOGIN_ALLOWED, true) ? ' · ' . e(strtolower($g['account_status'])) . ' by the administrator' : '' ?></small>
          <span class="chips-inline guard-jobs"><?php foreach (explode('|', $g['businesses']) as $b): ?><span class="badge <?= str_ends_with($b, '(suspended)') ? 'badge-amber' : 'badge-blue' ?>"><?= e($b) ?></span><?php endforeach; ?></span></div>
        <span class="muted small nowrap"><?= (int)$g['active'] ?> active</span></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
  <section class="panel" aria-labelledby="mapTitle"><div class="panel-head"><h2 id="mapTitle">Locations</h2></div><div class="panel-body"><?= partial('parking_map', ['mapData' => $mapData, 'class' => 'map-short', 'ask' => false]) ?></div></section>
</div>
<?php endif; ?>

<?= partial('add_business_modal', ['open' => $openAdd]) ?>
