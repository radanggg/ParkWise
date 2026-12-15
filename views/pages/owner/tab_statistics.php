<?php
/**
 * Statistics of one business. A blue card holds the date range, quick ranges and the search (of the activity log).
 * The trend chart works like a creator-earnings dashboard: a tab per figure with its total and the change from the
 * same number of days before, and a line chart of the chosen figure against the period before (dashed).
 * @var array $lot, $days, $prevDays, $types, $months, $logs; ?array $peak; float $avgSecs; string $from, $to, $prevFrom, $prevTo
 */
$sum = static fn(array $rows, string $k): float => (float)array_sum(array_column($rows, $k));
$span = count($days);
$metrics = [
  'fees' => ['Recorded Fees', 'money'],
  'paid' => ['Payment Confirmed', 'money'],
  'entries' => ['Entries', 'count'],
  'exits' => ['Exits', 'count'],
];
$fmt = static fn(float $v, string $kind): string => $kind === 'money' ? money($v) : number_format($v);
$change = static fn(float $now, float $before): ?int => $before > 0 ? (int)round(($now - $before) / $before * 100) : null;
$exits = (int)$sum($days, 'exits');
$fees = $sum($days, 'fees');
$paid = $sum($days, 'paid');
// One JSON blob for the chart: dates and both periods of every figure.
$chart = ['labels' => array_map(static fn($d) => date('M j', strtotime($d)), array_keys($days)),
  'prevLabels' => array_map(static fn($d) => date('M j', strtotime($d)), array_keys($prevDays)),
  'metrics' => array_map(static fn($k, $m) => ['key' => $k, 'label' => $m[0], 'kind' => $m[1],
    'now' => array_map(static fn($r) => (float)$r[$k], array_values($days)), 'before' => array_map(static fn($r) => (float)$r[$k], array_values($prevDays))], array_keys($metrics), $metrics)];
$preset = static fn(string $f, string $t): string => e(url('owner/business', ['id' => $lot['id'], 'tab' => 'statistics', 'from' => $f, 'to' => $t]));
$presets = ['Today' => [date('Y-m-d'), date('Y-m-d')], '7 Days' => [date('Y-m-d', strtotime('-6 days')), date('Y-m-d')], '30 Days' => [date('Y-m-d', strtotime('-29 days')), date('Y-m-d')],
  '90 Days' => [date('Y-m-d', strtotime('-89 days')), date('Y-m-d')], 'This Month' => [date('Y-m-01'), date('Y-m-d')], 'This Year' => [date('Y-01-01'), date('Y-m-d')]];
?>
<section class="stat-hero">
  <div class="stat-hero-copy">
    <p class="eyebrow eyebrow-light">Statistics · <?= e($lot['name']) ?></p>
    <h2><?= e(when($from, 'M j, Y')) ?><?= $from !== $to ? ' – ' . e(when($to, 'M j, Y')) : '' ?></h2>
    <p><?= $span ?> day<?= $span === 1 ? '' : 's' ?>, compared with <?= e(when($prevFrom, 'M j')) ?><?= $prevFrom !== $prevTo ? ' – ' . e(when($prevTo, 'M j')) : '' ?>.</p>
  </div>
  <form class="stat-filters" method="get" action="index.php">
    <input type="hidden" name="r" value="owner/business"><input type="hidden" name="id" value="<?= $lot['id'] ?>"><input type="hidden" name="tab" value="statistics">
    <label class="stat-search"><?= icon('search', 16) ?><span class="sr-only">Search the activity log</span><input type="search" name="q" value="<?= e(query('q')) ?>" placeholder="Search plate, guard or activity"></label>
    <label class="stat-date"><span>From</span><input type="date" name="from" value="<?= e($from) ?>" max="<?= date('Y-m-d') ?>"></label>
    <label class="stat-date"><span>To</span><input type="date" name="to" value="<?= e($to) ?>" max="<?= date('Y-m-d') ?>"></label>
    <button class="btn stat-apply">Apply</button>
    <nav class="stat-presets" aria-label="Quick ranges"><?php foreach ($presets as $label => [$f, $t]): ?><a href="<?= $preset($f, $t) ?>"<?= $f === $from && $t === $to ? ' class="is-on" aria-current="true"' : '' ?>><?= e($label) ?></a><?php endforeach; ?></nav>
  </form>
</section>

<section class="panel trend" data-trend>
  <div class="trend-tabs" role="tablist" aria-label="Figure shown in the chart">
    <?php $first = true; foreach ($metrics as $k => [$label, $kind]): $now = $sum($days, $k); $before = $sum($prevDays, $k); $c = $change($now, $before); ?>
    <button type="button" role="tab" class="trend-tab" data-metric="<?= e($k) ?>" aria-selected="<?= $first ? 'true' : 'false' ?>">
      <span class="trend-tab-label"><?= e($label) ?></span>
      <b><?= e($fmt($now, $kind)) ?></b>
      <?php if ($c === null): ?><small class="trend-change"><?= $before > 0 || $now == 0 ? 'No change' : 'New this period' ?></small>
      <?php else: ?><small class="trend-change <?= $c >= 0 ? 'is-up' : 'is-down' ?>"><?= icon('arrow', 12) ?><?= $c >= 0 ? '+' : '' ?><?= $c ?>% vs previous <?= $span ?> day<?= $span === 1 ? '' : 's' ?></small><?php endif; ?>
    </button>
    <?php $first = false; endforeach; ?>
  </div>
  <div class="trend-body">
    <div class="trend-legend" aria-hidden="true"><span class="is-now"><i></i>This period</span><span class="is-before"><i></i>Previous <?= $span ?> day<?= $span === 1 ? '' : 's' ?></span></div>
    <div class="trend-chart" data-trend-chart role="img" aria-label="Line chart of the chosen figure per day, this period and the previous one. The same figures are in the Daily table below."></div>
    <div class="trend-tip" data-trend-tip hidden></div>
    <script type="application/json" data-trend-data><?= json_encode($chart, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
  </div>
</section>

<section class="kpi-strip kpi-strip-4" aria-label="More figures">
  <div class="kpi"><span class="kpi-label"><?= icon('clock', 15) ?>Average Stay</span><span class="kpi-value"><b><?= $exits ? e(duration_label(date('Y-m-d H:i:s', 0), date('Y-m-d H:i:s', (int)$avgSecs))) : '—' ?></b></span></div>
  <div class="kpi"><span class="kpi-label"><?= icon('chart', 15) ?>Peak Entry Hour</span><span class="kpi-value"><b><?= $peak ? date('g A', mktime((int)$peak['h'], 0)) : '—' ?></b><small><?= $peak ? $peak['n'] . ' entries' : '' ?></small></span></div>
  <div class="kpi"><span class="kpi-label"><?= icon('gauge', 15) ?>Average Fee</span><span class="kpi-value"><b><?= e(money($exits ? $fees / $exits : 0)) ?></b></span></div>
  <div class="kpi"><span class="kpi-label"><?= icon('file', 15) ?>Not Yet Confirmed</span><span class="kpi-value"><b><?= e(money($fees - $paid)) ?></b></span></div>
</section>

<section class="panel"><div class="panel-head"><h2>By Vehicle Type</h2></div><?php if (!$types): ?><?= empty_state('No completed visits in this period') ?><?php else: ?><div class="table-wrap"><table><thead><tr><th>Vehicle</th><th class="num">Visits</th><th class="num">Recorded</th><th class="num">Confirmed</th><th class="num">Average Fee</th></tr></thead><tbody><?php foreach ($types as $t): ?><tr><td><span class="vehicle-tag"><?= icon(VEHICLE_ICONS[$t['vehicle_type']] ?? 'car', 16) ?><?= e(VEHICLE_PLURALS[$t['vehicle_type']] ?? $t['vehicle_type']) ?></span></td><td class="num"><?= (int)$t['visits'] ?></td><td class="num"><?= money($t['fees']) ?></td><td class="num"><?= money($t['paid']) ?></td><td class="num"><?= money($t['visits'] ? $t['fees'] / $t['visits'] : 0) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<div class="columns columns-even">
  <section class="panel"><div class="panel-head"><h2>Daily</h2></div><div class="table-wrap"><table class="stackable"><thead><tr><th>Date</th><th class="num">Entries</th><th class="num">Exits</th><th class="num">Recorded</th><th class="num">Confirmed</th><th></th></tr></thead><tbody><?php foreach (array_reverse($days, true) as $d => $r): ?><tr><td data-label="Date" class="nowrap"><?= e(when($d, 'D, M j')) ?></td><td data-label="Entries" class="num"><?= $r['entries'] ?></td><td data-label="Exits" class="num"><?= $r['exits'] ?></td><td data-label="Recorded" class="num"><?= money($r['fees']) ?></td><td data-label="Confirmed" class="num"><?= money($r['paid']) ?></td><td class="num"><a href="<?= e(url('owner/business', ['id' => $lot['id'], 'tab' => 'transactions', 'from' => $d, 'to' => $d])) ?>">Vehicles</a></td></tr><?php endforeach; ?></tbody></table></div></section>
  <section class="panel"><div class="panel-head"><h2>Monthly</h2><span class="muted small">Last 12 months</span></div><?php if (!$months): ?><?= empty_state('No completed visits yet') ?><?php else: ?><div class="table-wrap"><table><thead><tr><th>Month</th><th class="num">Visits</th><th class="num">Recorded</th><th class="num">Confirmed</th></tr></thead><tbody><?php foreach ($months as $m): ?><tr><td><?= e(when($m['m'] . '-01', 'F Y')) ?></td><td class="num"><?= $m['n'] ?></td><td class="num"><?= money($m['fees']) ?></td><td class="num"><?= money($m['paid']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
</div>
<section class="panel"><div class="panel-head"><h2>Activity Log</h2><?php if (query('q') !== ''): ?><span class="muted small">Matching “<?= e(query('q')) ?>”</span><?php endif; ?></div><?php if (!$logs['rows']): ?><?= empty_state(query('q') !== '' ? 'Nothing matches your search' : 'No activity in this period') ?><?php else: ?><ul class="rows"><?php foreach ($logs['rows'] as $g): ?><li><div class="grow"><b><?= e($g['action']) ?></b> <?= e($g['target']) ?><small><?= e($g['actor']) ?> · <?= e(when($g['created_at'])) ?><?= $g['note'] ? ' · ' . e($g['note']) : '' ?></small></div></li><?php endforeach; ?></ul><?= pager($logs) ?><?php endif; ?></section>
