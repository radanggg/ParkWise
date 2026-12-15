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
$top = max(1, ...array_map(static fn($r) => $r['fees'], $rows ?: [['fees' => 0]]));
?>
<?= page_header('Dashboard', 'A summary of your parking businesses. Open a business for its details.', '<button type="button" class="btn btn-primary" data-open="addBusiness">' . icon('plus') . 'Add Parking Business</button>') ?>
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
      <p class="muted small">Ranked by recorded fees, <?= e(strtolower($performance['label'])) ?> so far (since <?= e(when($performance['from'], 'M j')) ?>), compared with the same days of the <?= $period === 'week' ? 'week' : ($period === 'month' ? 'month' : 'year') ?> before.</p></div>
    <nav class="seg-links" aria-label="Period">
      <?php foreach (PERFORMANCE_PERIODS as $k => [$label]): ?><a href="<?= e(url('owner/businesses', ['period' => $k])) ?>#perfTitle"<?= $period === $k ? ' class="is-on" aria-current="true"' : '' ?>><?= e(str_replace('This ', '', $label)) ?></a><?php endforeach; ?>
    </nav>
  </div>
  <?php if (!$rows): ?><?= empty_state('No approved businesses yet', 'Rankings start once a business is approved and records visits.') ?>
  <?php else: ?>
  <ol class="perf-list">
    <?php foreach ($rows as $i => $r): $up = $r['change'] !== null && $r['change'] >= 0; ?>
    <li class="<?= $i === 0 && $r['fees'] > 0 ? 'is-top' : '' ?>">
      <span class="perf-rank"><?= $i + 1 ?></span>
      <div class="perf-main">
        <div class="perf-name"><a class="strong" href="<?= e(url('owner/business', ['id' => $r['id'], 'tab' => 'statistics'])) ?>"><?= e($r['name']) ?></a><?php if ($i === 0 && $r['fees'] > 0): ?><span class="badge badge-green">Top performer</span><?php endif; ?></div>
        <span class="perf-bar" role="img" aria-label="<?= e(money($r['fees'])) ?>"><i style="width:<?= max(2, (int)round($r['fees'] / $top * 100)) ?>%"></i></span>
      </div>
      <div class="perf-figs">
        <b><?= e(money($r['fees'])) ?></b>
        <small><?= $r['entries'] ?> entr<?= $r['entries'] === 1 ? 'y' : 'ies' ?></small>
        <?php if ($r['change'] === null): ?><small class="perf-change">No earlier data</small>
        <?php else: ?><small class="perf-change <?= $up ? 'is-up' : 'is-down' ?>"><?= icon('arrow', 12) ?><?= $up ? '+' : '' ?><?= $r['change'] ?>% vs before</small><?php endif; ?>
      </div>
    </li>
    <?php endforeach; ?>
  </ol>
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
