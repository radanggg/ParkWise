<?php
/** Activity and revenue for one date range. Replaces the former Activity History and Revenue tabs. */
$entries = array_sum(array_column($days, 'entries'));
$exits = array_sum(array_column($days, 'exits'));
$fees = array_sum(array_column($days, 'fees'));
$paid = array_sum(array_column($days, 'paid'));
$num = static fn($v) => rtrim(rtrim(number_format($v, 1), '0'), '.');
?>
<section class="panel"><?= partial('range', ['lot' => $lot, 'tab' => $tab, 'from' => $from, 'to' => $to]) ?></section>
<?= stats([
  ['Entries', (string)$entries, '', '', 'in'],
  ['Exits', (string)$exits, '', '', 'out'],
  ['Average Stay', $exits ? duration_label(date('Y-m-d H:i:s', 0), date('Y-m-d H:i:s', (int)$avgSecs)) : '—', '', '', 'clock'],
  ['Peak Entry Hour', $peak ? date('g A', mktime((int)$peak['h'], 0)) : '—', $peak ? $peak['n'] . ' entries' : '', '', 'chart'],
  ['Recorded Fees', money($fees), 'Calculated at exit', '', 'money'],
  ['Payment Confirmed', money($paid), 'Verified by guards', '', 'check'],
  ['Not Yet Confirmed', money($fees - $paid), '', '', 'file'],
  ['Average Fee', money($exits ? $fees / $exits : 0), '', '', 'gauge'],
]) ?>
<div class="columns columns-even">
  <section class="panel"><div class="panel-head"><h2>Entries and Exits</h2></div><div class="panel-body"><?= column_chart($days, ['entries' => ['Entries', 'series-1'], 'exits' => ['Exits', 'series-2']], $num, 'Vehicle entries and exits per day') ?></div></section>
  <section class="panel"><div class="panel-head"><h2>Recorded Fees</h2></div><div class="panel-body"><?= column_chart($days, ['fees' => ['Recorded fees', 'series-1']], static fn($v) => '₱' . number_format($v, $v < 10 && $v > 0 ? 2 : 0), 'Recorded parking fees per day') ?></div></section>
</div>
<section class="panel"><div class="panel-head"><h2>By Vehicle Type</h2></div><?php if (!$types): ?><?= empty_state('No completed visits in this period') ?><?php else: ?><div class="table-wrap"><table><thead><tr><th>Vehicle</th><th class="num">Visits</th><th class="num">Recorded</th><th class="num">Confirmed</th><th class="num">Average Fee</th></tr></thead><tbody><?php foreach ($types as $t): ?><tr><td><span class="vehicle-tag"><?= icon(VEHICLE_ICONS[$t['vehicle_type']] ?? 'car', 16) ?><?= e(VEHICLE_PLURALS[$t['vehicle_type']] ?? $t['vehicle_type']) ?></span></td><td class="num"><?= (int)$t['visits'] ?></td><td class="num"><?= money($t['fees']) ?></td><td class="num"><?= money($t['paid']) ?></td><td class="num"><?= money($t['visits'] ? $t['fees'] / $t['visits'] : 0) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<div class="columns columns-even">
  <section class="panel"><div class="panel-head"><h2>Daily</h2></div><div class="table-wrap"><table class="stackable"><thead><tr><th>Date</th><th class="num">Entries</th><th class="num">Exits</th><th class="num">Recorded</th><th class="num">Confirmed</th><th></th></tr></thead><tbody><?php foreach (array_reverse($days, true) as $d => $r): ?><tr><td data-label="Date" class="nowrap"><?= e(when($d, 'D, M j')) ?></td><td data-label="Entries" class="num"><?= $r['entries'] ?></td><td data-label="Exits" class="num"><?= $r['exits'] ?></td><td data-label="Recorded" class="num"><?= money($r['fees']) ?></td><td data-label="Confirmed" class="num"><?= money($r['paid']) ?></td><td class="num"><a href="<?= e(url('owner/business', ['id' => $lot['id'], 'tab' => 'transactions', 'from' => $d, 'to' => $d])) ?>">Vehicles</a></td></tr><?php endforeach; ?></tbody></table></div></section>
  <section class="panel"><div class="panel-head"><h2>Monthly</h2><span class="muted small">Last 12 months</span></div><?php if (!$months): ?><?= empty_state('No completed visits yet') ?><?php else: ?><div class="table-wrap"><table><thead><tr><th>Month</th><th class="num">Visits</th><th class="num">Recorded</th><th class="num">Confirmed</th></tr></thead><tbody><?php foreach ($months as $m): ?><tr><td><?= e(when($m['m'] . '-01', 'F Y')) ?></td><td class="num"><?= $m['n'] ?></td><td class="num"><?= money($m['fees']) ?></td><td class="num"><?= money($m['paid']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
</div>
<section class="panel"><div class="panel-head"><h2>Activity Log</h2></div><?php if (!$logs['rows']): ?><?= empty_state('No activity in this period') ?><?php else: ?><ul class="rows"><?php foreach ($logs['rows'] as $g): ?><li><div class="grow"><b><?= e($g['action']) ?></b> <?= e($g['target']) ?><small><?= e($g['actor']) ?> · <?= e(when($g['created_at'])) ?><?= $g['note'] ? ' · ' . e($g['note']) : '' ?></small></div></li><?php endforeach; ?></ul><?= pager($logs) ?><?php endif; ?></section>
