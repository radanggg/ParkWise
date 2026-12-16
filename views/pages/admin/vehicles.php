<?php /** @var array $list; bool $all */ ?>
<?= page_header('Vehicle Verification') ?>
<?= tab_nav([
  ['label' => 'To Check', 'url' => url('admin/vehicles'), 'active' => !$all, 'icon' => 'clock', 'count' => (int)db_value("SELECT COUNT(*) FROM vehicles WHERE proof = 'orcr' AND status = 'pending'"), 'tone' => 'amber'],
  ['label' => 'All OR/CR Registrations', 'url' => url('admin/vehicles', ['tab' => 'all']), 'active' => $all, 'icon' => 'car', 'count' => (int)db_value("SELECT COUNT(*) FROM vehicles WHERE proof = 'orcr'")],
], 'OR/CR registrations') ?>
<section class="panel">
  <form class="filters filters-compact" method="get" action="index.php"><input type="hidden" name="r" value="admin/vehicles"><?php if ($all): ?><input type="hidden" name="tab" value="all"><?php endif; ?>
    <div class="field grow"><label for="q">Plate or Customer</label><input id="q" name="q" value="<?= e(query('q')) ?>"></div>
    <div class="filter-actions"><button class="btn btn-primary">Apply</button><a class="btn" href="<?= e(url('admin/vehicles', $all ? ['tab' => 'all'] : [])) ?>">Clear</a></div></form>
  <?php if (!$list['rows']): ?><?= empty_state($all ? 'No OR/CR registrations yet' : 'Nothing to check', $all ? '' : 'New vehicle registrations appear here.') ?><?php else: ?>
  <ul class="vehicle-checks">
    <?php foreach ($list['rows'] as $v): ?>
    <li>
      <div class="vehicle-check-main">
        <span class="tile-icon tile-icon-sm"><?= icon(VEHICLE_ICONS[$v['vehicle_type']] ?? 'car', 18) ?></span>
        <div class="grow">
          <div class="res-past-title"><span class="plate"><?= e($v['plate_number']) ?></span> <b><?= e(trim($v['color'] . ' ' . ($v['make_model'] ?: $v['vehicle_type']))) ?></b>
            <?= badge(['verified' => 'Verified', 'pending' => 'Waiting for check', 'rejected' => 'Rejected'][$v['status']], ['verified' => 'green', 'pending' => 'amber', 'rejected' => 'red'][$v['status']]) ?></div>
          <small class="muted"><a href="<?= e(url('admin/account', ['id' => $v['user_id']])) ?>"><?= e($v['full_name']) ?></a> · ID <?= e(['verified' => 'verified', 'pending' => 'waiting for check', 'rejected' => 'rejected', 'none' => 'not added'][$v['id_status']] ?? '') ?> · sent <?= e(when($v['created_at'], 'M j, Y g:i A')) ?></small>
          <?php if ($v['review_note']): ?><small class="muted">Reason: <?= e($v['review_note']) ?></small><?php endif; ?>
        </div>
        <div class="doc-links">
          <a class="btn btn-light btn-sm" target="_blank" rel="noopener" href="<?= e(url('document', ['kind' => 'vehicle', 'which' => 'orcr', 'id' => $v['id']])) ?>"><?= icon('file', 15) ?>OR/CR</a>
          <?php if ($v['auth_letter_file']): ?><a class="btn btn-light btn-sm" target="_blank" rel="noopener" href="<?= e(url('document', ['kind' => 'vehicle', 'which' => 'letter', 'id' => $v['id']])) ?>"><?= icon('file', 15) ?>Authorization Letter</a><?php endif; ?>
        </div>
      </div>
      <?php if ($v['status'] === 'pending'): ?>
      <form class="vehicle-check-form" method="post" action="<?= e(url('admin/vehicle/decide')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
        <div class="field grow"><label for="reason<?= (int)$v['id'] ?>">Reason (required to reject)</label><input id="reason<?= (int)$v['id'] ?>" name="reason" maxlength="255" placeholder="e.g. The OR/CR photo is blurry"></div>
        <button class="btn btn-primary btn-sm" name="decision" value="verify"><?= icon('check', 15) ?>Verify</button>
        <button class="btn btn-danger btn-sm" name="decision" value="reject">Reject</button>
      </form>
      <?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
  <?= pager($list) ?><?php endif; ?>
</section>
