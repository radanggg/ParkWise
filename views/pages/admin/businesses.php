<?php $counts = array_count_values(array_column($lots, 'approval_status')); ?>
<?= page_header('Businesses', 'Review registrations and monitor every parking business on the platform.', '<a class="btn btn-light" href="' . e(url('admin/map')) . '">' . icon('map') . 'Platform map</a>') ?>
<nav class="tabs" aria-label="Approval status"><?php foreach (['' => 'All', 'Pending' => 'Pending', 'Approved' => 'Approved', 'Rejected' => 'Rejected', 'Suspended' => 'Suspended'] as $k => $l): ?><a href="<?= e(url('admin/businesses', ['status' => $k, 'q' => query('q')])) ?>" <?= query('status') === $k ? 'class="active" aria-current="page"' : '' ?>><?= $l ?><?php if ($k !== '' && query('status') === '' && !empty($counts[$k])): ?> <span class="tab-count"><?= $counts[$k] ?></span><?php endif; ?></a><?php endforeach; ?></nav>
<section class="panel"><form class="filters" method="get" action="index.php"><input type="hidden" name="r" value="admin/businesses"><input type="hidden" name="status" value="<?= e(query('status')) ?>"><div class="field grow"><label for="q">Business, address or owner</label><input id="q" name="q" value="<?= e(query('q')) ?>"></div><div class="filter-actions"><button class="btn btn-primary">Search</button><a class="btn" href="<?= e(url('admin/businesses')) ?>">Clear</a></div></form></section>
<?php if (!$lots): ?><section class="panel"><?= empty_state('No businesses match', 'Try another status or search.') ?></section><?php else: ?>
<div class="card-grid">
  <?php foreach ($lots as $l): ?>
    <article class="biz-card">
      <div class="biz-photo"><img src="<?= e($l['image']) ?>" alt="<?= e($l['name']) ?>" loading="lazy"><span class="photo-chip tone-<?= e(['Approved' => 'green', 'Pending' => 'amber'][$l['approval_status']] ?? 'red') ?>"><?= e($l['approval_status']) ?></span></div>
      <div class="biz-body">
        <div class="biz-title"><h3><a href="<?= e(url('admin/business', ['id' => $l['id']])) ?>"><?= e($l['name']) ?></a></h3><?= state_badge($l) ?></div>
        <ul class="biz-meta">
          <li><?= icon('user', 15) ?><span>Owner: <b><?= e($l['owner_name']) ?></b></span></li>
          <li><?= icon('pin', 15) ?><span><?= e($l['address']) ?>, <?= e($l['area']) ?></span></li>
          <li><?= icon('clock', 15) ?><span>Registered <?= e(when($l['created_at'], 'M j, Y')) ?></span></li>
        </ul>
        <?= occupancy($l) ?>
        <div class="biz-foot"><span class="biz-price"><?= e(rate_short($l)) ?></span><a class="btn btn-<?= $l['approval_status'] === 'Pending' ? 'primary' : 'light' ?> btn-sm" href="<?= e(url('admin/business', ['id' => $l['id']])) ?>"><?= $l['approval_status'] === 'Pending' ? 'Review' : 'View' ?></a></div>
      </div>
    </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
