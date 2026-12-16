<?php
/**
 * Owner dashboard: a summary of every business's pages (transactions, reservations, guards, documents, reviews), the
 * ranking of the businesses this week, month or year, the business cards, and the Add Parking Business pop-up.
 * The details live on each business's own pages.
 * @var array $lots filtered businesses, $totals owner_totals(), $guardCounts, $docState, $performance owner_performance(), $summary; string $period
 */
$t = $totals;
$filtered = query('q') !== '' || query('status') !== '';
$verifiedDocs = $t['businesses'] * count(LOT_DOCUMENTS) - $t['docs_to_fix'] - $t['docs_pending'];
$rev = $summary['reviews'];
// With one business, each summary opens its page; with several, the cards below lead to each business.
$only = $allCount === 1 && !$filtered ? (int)$lots[0]['id'] : 0;
$link = static fn(string $tab): string => $only ? e(url('owner/business', ['id' => $only, 'tab' => $tab])) : '#bizTitle';
$tiles = [
  ['transactions', 'list', 'Transactions Today', (string)$t['entries_today'], $t['entries_today'] === 1 ? 'entry' : 'entries', money($t['fees_today']) . ' recorded · ' . $t['exits_today'] . ' exit' . ($t['exits_today'] === 1 ? '' : 's')],
  ['overview', 'gauge', 'Available Now', (string)$t['available'], 'of ' . $t['capacity'] . ' slots', $t['occupied'] . ' occupied across ' . $t['approved'] . ' approved business' . ($t['approved'] === 1 ? '' : 'es')],
  ['reservations', 'calendar', 'Reservations', (string)$summary['upcoming'], 'upcoming', $summary['arrivingToday'] . ' arriving by tonight'],
  ['guards', 'shield', 'Guards', (string)$t['guards'], 'on duty', $summary['suspended'] ? $summary['suspended'] . ' suspended' : $t['guard_jobs'] . ' assignment' . ($t['guard_jobs'] === 1 ? '' : 's')],
  ['settings', 'file', 'Documents', (string)$verifiedDocs, 'verified', $t['docs_to_fix'] ? $t['docs_to_fix'] . ' to upload or fix' : ($t['docs_pending'] ? $t['docs_pending'] . ' under review' : 'All in order')],
  ['reviews', 'star', 'Reviews', $rev['avg'] !== null ? number_format((float)$rev['avg'], 1) . '★' : '—', (int)$rev['n'] . ' review' . ((int)$rev['n'] === 1 ? '' : 's'), (int)$rev['week'] . ' this week'],
];
$rows = $performance['rows'];
// The chart's scale: a round number at or above the highest column, split into four grid steps
$peak = max(0, ...array_map(static fn($r) => max($r['fees'], $r['prev_fees']), $rows ?: [['fees' => 0, 'prev_fees' => 0]]));
$mag = $peak > 0 ? 10 ** floor(log10($peak)) : 100;
$scale = $peak > 0 ? (float)(array_values(array_filter([1, 2, 4, 6, 8, 10], static fn($m) => $m * $mag >= $peak))[0] * $mag) : 100.0;
$short = static fn(float $v): string => '₱' . ($v >= 1000 ? rtrim(rtrim(number_format($v / 1000, 1), '0'), '.') . 'k' : number_format($v));
$pct = static fn(float $v): float => $v > 0 ? max(1.5, round($v / $scale * 100, 1)) : 0;
$leader = ($rows && $rows[0]['fees'] > 0) ? $rows[0] : null;
$gainer = null;
foreach ($rows as $r) if ($r['fees'] - $r['prev_fees'] > 0 && (!$gainer || $r['fees'] - $r['prev_fees'] > $gainer['fees'] - $gainer['prev_fees'])) $gainer = $r;
$nowLabel = $performance['label'] . ' so far';
$prevLabel = 'Same days last ' . ['week' => 'week', 'month' => 'month', 'year' => 'year'][$period];
?>
<?= page_header('Dashboard', '', '<button type="button" class="btn btn-primary" data-open="addBusiness">' . icon('plus') . 'Add Parking Business</button>') ?>
<?php if ($t['docs_to_fix']): ?><div class="alert alert-amber"><span><?= icon('file', 16) ?> <b><?= $t['docs_to_fix'] ?> business <?= $t['docs_to_fix'] === 1 ? 'document is' : 'documents are' ?> missing or rejected.</b> Open the business, then Settings › Documents and Privacy. A business appears to drivers only after its documents are verified.</span></div><?php endif; ?>

<?php if ($allCount): ?>
<section class="dash-summary" aria-label="Summary of your businesses">
  <?php foreach ($tiles as [$tab, $ic, $label, $value, $unit, $note]): ?>
  <a class="sum-tile" href="<?= $tab === 'settings' && $only ? e(url('owner/business', ['id' => $only, 'tab' => 'settings', 'section' => 'documents'])) : $link($tab) ?>">
    <span class="sum-ico"><?= icon($ic, 20) ?></span>
    <span class="sum-label"><?= e($label) ?></span>
    <span class="sum-value"><b><?= e($value) ?></b> <small><?= e($unit) ?></small></span>
    <span class="sum-note"><?= e($note) ?></span>
  </a>
  <?php endforeach; ?>
</section>

<section class="panel perf" aria-labelledby="perfTitle">
  <div class="panel-head">
    <div><h2 id="perfTitle">Top Performing Businesses</h2>
      <p class="muted small">Recorded fees per business, <?= e(strtolower($performance['label'])) ?> so far (since <?= e(when($performance['from'], 'M j')) ?>), compared with the same days of the <?= $period === 'week' ? 'week' : ($period === 'month' ? 'month' : 'year') ?> before.</p></div>
    <nav class="seg-links" aria-label="Period">
      <?php foreach (PERFORMANCE_PERIODS as $k => [$label]): ?><a href="<?= e(url('owner/businesses', ['period' => $k])) ?>#perfTitle"<?= $period === $k ? ' class="is-on" aria-current="true"' : '' ?>><?= e(str_replace('This ', '', $label)) ?></a><?php endforeach; ?>
    </nav>
  </div>
  <?php if (!$rows): ?><?= empty_state('No approved businesses yet', 'Rankings start once a business is approved and records visits.') ?>
  <?php else: ?>
  <div class="perf-highlights">
    <div class="perf-hl">
      <span class="perf-hl-ico"><?= icon('chart', 18) ?></span>
      <div><small>Highest earner</small><b><?= $leader ? e($leader['name']) : 'No fees yet' ?></b><span><?= $leader ? e(money($leader['fees'])) . ' · ' . $leader['entries'] . ' entr' . ($leader['entries'] === 1 ? 'y' : 'ies') : 'Fees appear once vehicles exit' ?></span></div>
    </div>
    <div class="perf-hl">
      <span class="perf-hl-ico is-gain"><?= icon('arrow', 18) ?></span>
      <div><small>Biggest gain</small><b><?= $gainer ? e($gainer['name']) : 'No gain yet' ?></b><span><?= $gainer ? '<em class="perf-change is-up">+' . e(money($gainer['fees'] - $gainer['prev_fees'])) . '</em> vs ' . e(strtolower($prevLabel)) : 'Compared with ' . e(strtolower($prevLabel)) ?></span></div>
    </div>
  </div>
  <div class="perf-legend" aria-hidden="true"><span><i class="k-now"></i><?= e($nowLabel) ?></span><span><i class="k-prev"></i><?= e($prevLabel) ?></span></div>
  <div class="perf-chart" aria-hidden="true">
    <div class="perf-y"><?php for ($g = 4; $g >= 0; $g--): ?><span style="bottom:<?= $g * 25 ?>%"><?= e($short($scale * $g / 4)) ?></span><?php endfor; ?></div>
    <div class="perf-scroll"><div class="perf-cols">
      <?php foreach ($rows as $i => $r): $diff = $r['fees'] - $r['prev_fees']; ?>
      <a class="perf-col<?= $leader && $i === 0 ? ' is-top' : '' ?>" href="<?= e(url('owner/business', ['id' => $r['id'], 'tab' => 'statistics'])) ?>" tabindex="-1">
        <span class="perf-plot">
          <span class="pb pb-now" style="height:<?= $pct($r['fees']) ?>%"></span><span class="pb pb-prev" style="height:<?= $pct($r['prev_fees']) ?>%"></span>
          <span class="perf-tip"><b><?= e($r['name']) ?></b>
            <span><i class="k-now"></i><?= e($nowLabel) ?> <strong><?= e(money($r['fees'])) ?></strong></span>
            <span><i class="k-prev"></i><?= e($prevLabel) ?> <strong><?= e(money($r['prev_fees'])) ?></strong></span>
            <span><?= $r['entries'] ?> entr<?= $r['entries'] === 1 ? 'y' : 'ies' ?><?= $r['change'] !== null ? ' · ' . ($r['change'] >= 0 ? '+' : '') . $r['change'] . '%' : '' ?></span></span>
        </span>
        <span class="perf-x"><b><?= $i + 1 ?>. <?= e($r['name']) ?></b><small><?= e(money($r['fees'])) ?></small>
          <?php if ($r['change'] === null): ?><small class="perf-change"><?= $r['fees'] > 0 ? 'New' : 'No data yet' ?></small>
          <?php else: ?><small class="perf-change <?= $diff >= 0 ? 'is-up' : 'is-down' ?>"><?= icon('arrow', 12) ?><?= $r['change'] >= 0 ? '+' : '' ?><?= $r['change'] ?>%</small><?php endif; ?></span>
      </a>
      <?php endforeach; ?>
    </div></div>
  </div>
  <div class="sr-only"><table><caption>Recorded fees per business, <?= e(strtolower($nowLabel)) ?> and <?= e(strtolower($prevLabel)) ?></caption>
    <thead><tr><th>Rank</th><th>Business</th><th><?= e($nowLabel) ?></th><th><?= e($prevLabel) ?></th><th>Entries</th><th>Change</th></tr></thead>
    <tbody><?php foreach ($rows as $i => $r): ?><tr><td><?= $i + 1 ?></td><th><a href="<?= e(url('owner/business', ['id' => $r['id'], 'tab' => 'statistics'])) ?>"><?= e($r['name']) ?></a></th><td><?= e(money($r['fees'])) ?></td><td><?= e(money($r['prev_fees'])) ?></td><td><?= $r['entries'] ?></td><td><?= $r['change'] === null ? 'No earlier data' : ($r['change'] >= 0 ? '+' : '') . $r['change'] . '%' ?></td></tr><?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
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

<?= partial('add_business_modal', ['open' => $openAdd]) ?>
