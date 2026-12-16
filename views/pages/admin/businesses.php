<?= page_header('Business Management') ?>
<?php $n = array_column(db_all('SELECT approval_status, COUNT(*) n FROM parking_lots WHERE removed_at IS NULL GROUP BY approval_status'), 'n', 'approval_status'); $removed = (int)db_value('SELECT COUNT(*) FROM parking_lots WHERE removed_at IS NOT NULL'); ?>
<?= tab_nav(array_map(static fn($k, $t) => ['label' => $t[0], 'url' => url('admin/businesses', ['status' => $k, 'q' => query('q')]), 'active' => query('status') === $k, 'icon' => $t[1],
    'count' => (int)($k === '' ? array_sum($n) : ($k === 'removed' ? $removed : ($n[$k] ?? 0))), 'tone' => $t[2]],
  ['', 'Pending', 'Approved', 'Rejected', 'Suspended', 'removed'],
  [['All', 'building', null], ['Pending', 'clock', 'amber'], ['Approved', 'check', 'green'], ['Rejected', 'x', 'red'], ['Suspended', 'lock', 'grey'], ['Removed', 'x', 'grey']]), 'Approval status') ?>
<section class="panel"><form class="filters" method="get" action="index.php"><input type="hidden" name="r" value="admin/businesses"><input type="hidden" name="status" value="<?= e(query('status')) ?>"><div class="field grow"><label for="q">Business, Address or Owner</label><input id="q" name="q" value="<?= e(query('q')) ?>"></div><div class="filter-actions"><button class="btn btn-primary">Search</button><a class="btn" href="<?= e(url('admin/businesses')) ?>">Clear</a></div></form></section>
<?php if (!$lots): ?><section class="panel"><?= empty_state('No results', 'Adjust the filters and try again.') ?></section><?php else: ?>
<?= partial('parking_map', ['mapData' => $mapData, 'class' => 'map-short']) ?>
<div class="card-grid">
  <?php foreach ($lots as $l): ?>
    <article class="biz-card">
      <div class="biz-photo"><img src="<?= e($l['image']) ?>" alt="<?= e($l['name']) ?>" loading="lazy"><span class="photo-chip tone-<?= e($l['removed_at'] ? 'red' : (['Approved' => 'green', 'Pending' => 'amber'][$l['approval_status']] ?? 'red')) ?>"><?= e($l['removed_at'] ? 'Removed' : $l['approval_status']) ?></span></div>
      <div class="biz-body">
        <div class="biz-title"><h3><a href="<?= e(url('admin/business', ['id' => $l['id']])) ?>"><?= e($l['name']) ?></a></h3><?= state_badge($l) ?></div>
        <ul class="biz-meta">
          <li><?= icon('user', 15) ?><span>Owner: <b><?= e($l['owner_name']) ?></b></span></li>
          <li><?= icon('pin', 15) ?><span><?= e($l['address']) ?>, <?= e($l['area']) ?></span></li>
          <li><?= icon('clock', 15) ?><span>Registered <?= e(when($l['created_at'], 'M j, Y')) ?></span></li>
        </ul>
        <?= occupancy($l) ?>
        <div class="biz-foot"><span class="biz-price"><?= e(lot_rate_label($l)) ?></span><a class="btn btn-<?= $l['approval_status'] === 'Pending' ? 'primary' : 'light' ?> btn-sm" href="<?= e(url('admin/business', ['id' => $l['id']])) ?>"><?= $l['approval_status'] === 'Pending' ? 'Review' : 'View' ?></a></div>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
