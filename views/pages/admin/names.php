<?php
/**
 * Change requests the administrator decides: a person's name (it must match their ID, so it comes with a supporting
 * document) and the locked details of a published business (name, type, slots, rates, hours, location). Approving
 * applies the change; rejecting needs a reason. Both kinds are listed together, or one kind with ?kind=.
 * @var ?array $names paginate result, null when hidden; array $business; bool $all; string $kind
 */
$tones = ['Pending' => 'amber', 'Approved' => 'green', 'Rejected' => 'red'];
$idText = ['verified' => 'ID verified', 'pending' => 'ID waiting for check', 'rejected' => 'ID rejected', 'none' => 'no ID on file'];
$keep = array_filter(['tab' => $all ? 'all' : null, 'kind' => $kind ?: null]);
$pendingNames = (int)db_value("SELECT COUNT(*) FROM name_change_requests WHERE status = 'Pending'");
$pendingLots = (int)db_value("SELECT COUNT(*) FROM lot_change_requests WHERE status = 'Pending'");
?>
<?= page_header('Change Requests', '', '', 'names') ?>
<?= tab_nav([
  ['label' => 'To Check', 'url' => url('admin/names', array_filter(['kind' => $kind ?: null])), 'active' => !$all, 'icon' => 'clock', 'count' => $pendingNames + $pendingLots, 'tone' => 'amber'],
  ['label' => 'All Requests', 'url' => url('admin/names', array_filter(['tab' => 'all', 'kind' => $kind ?: null])), 'active' => $all, 'icon' => 'list'],
], 'Change requests') ?>
<section class="panel">
  <form class="filters" method="get" action="index.php"><input type="hidden" name="r" value="admin/names"><?php if ($all): ?><input type="hidden" name="tab" value="all"><?php endif; ?>
    <div class="field grow"><label for="q">Name, Business or Email</label><input id="q" name="q" value="<?= e(query('q')) ?>"></div>
    <div class="field"><label for="kind">Kind</label><select id="kind" name="kind" data-autosubmit><option value="">All kinds</option><?php foreach (CHANGE_KINDS as $k => [$l]): ?><option value="<?= $k ?>"<?= $kind === $k ? ' selected' : '' ?>><?= e($l) ?> (<?= $k === 'name' ? $pendingNames : $pendingLots ?> waiting)</option><?php endforeach; ?></select></div>
    <div class="filter-actions"><button class="btn btn-primary">Apply</button><a class="btn" href="<?= e(url('admin/names', $all ? ['tab' => 'all'] : [])) ?>">Clear</a></div></form>
</section>

<?php if ($names !== null): ?>
<section class="panel chg-group">
  <div class="panel-head"><h2><?= icon('idcard', 18) ?>Account Names</h2><?php if ($pendingNames): ?><?= badge($pendingNames . ' waiting', 'amber') ?><?php endif; ?></div>
  <?php if (!$names['rows']): ?><?= empty_state($all ? 'No name change requests yet' : 'No name changes to check') ?><?php else: ?>
  <ul class="vehicle-checks">
    <?php foreach ($names['rows'] as $n): $new = trim(implode(' ', array_filter([$n['first_name'], $n['middle_name'], $n['last_name']]))); ?>
    <li>
      <div class="vehicle-check-main">
        <span class="tile-icon tile-icon-sm"><?= icon('idcard', 18) ?></span>
        <div class="grow">
          <div class="res-past-title name-change"><s><?= e($n['old_name']) ?></s><?= icon('arrow', 14) ?><b><?= e($new) ?></b> <?= badge($n['status'], $tones[$n['status']] ?? 'grey') ?></div>
          <small class="muted"><a href="<?= e(url('admin/account', ['id' => $n['user_id']])) ?>"><?= e($n['full_name']) ?></a> · <?= e(implode(', ', array_map(static fn($r) => ROLE_LABELS[$r] ?? $r, explode(',', (string)$n['roles'])))) ?> · <?= e($idText[$n['id_status']] ?? '') ?> · sent <?= e(when($n['created_at'], 'M j, Y g:i A')) ?></small>
          <p class="name-reason"><b>Reason:</b> <?= e($n['reason']) ?></p>
          <?php if ($n['review_note']): ?><small class="muted">Decision note: <?= e($n['review_note']) ?></small><?php endif; ?>
        </div>
        <div class="doc-links">
          <a class="btn btn-light btn-sm" target="_blank" rel="noopener" href="<?= e(url('document', ['kind' => 'name', 'id' => $n['id']])) ?>"><?= icon('file', 15) ?><?= e($n['document_type']) ?></a>
          <?php if ($n['id_status'] !== 'none'): ?><a class="btn btn-light btn-sm" target="_blank" rel="noopener" href="<?= e(url('document', ['kind' => 'identity', 'which' => 'id', 'id' => $n['user_id']])) ?>"><?= icon('user', 15) ?>ID on File</a><?php endif; ?>
        </div>
      </div>
      <?php if ($n['status'] === 'Pending'): ?>
      <form class="vehicle-check-form" method="post" action="<?= e(url('admin/name/decide')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
        <div class="field grow"><label for="reason<?= (int)$n['id'] ?>">Note (required to reject)</label><input id="reason<?= (int)$n['id'] ?>" name="reason" maxlength="255" placeholder="e.g. The name on the document does not match"></div>
        <button class="btn btn-primary btn-sm" name="decision" value="approve"><?= icon('check', 15) ?>Approve</button>
        <button class="btn btn-danger btn-sm" name="decision" value="reject">Reject</button>
      </form>
      <?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
  <?= pager($names) ?><?php endif; ?>
</section>
<?php endif; ?>

<?php if ($kind !== 'name'): ?>
<section class="panel chg-group">
  <div class="panel-head"><h2><?= icon('building', 18) ?>Business Details</h2><?php if ($pendingLots): ?><?= badge($pendingLots . ' waiting', 'amber') ?><?php endif; ?></div>
  <?php if (!$business): ?><?= empty_state($all ? 'No business change requests yet' : 'No business changes to check') ?><?php else: ?>
  <ul class="vehicle-checks">
    <?php foreach ($business as $c): ?>
    <li>
      <div class="vehicle-check-main">
        <span class="tile-icon tile-icon-sm"><?= icon('building', 18) ?></span>
        <div class="grow">
          <div class="res-past-title"><a class="strong" href="<?= e(url('admin/business', ['id' => $c['lot_id']])) ?>"><?= e($c['lot_name']) ?></a> <?= badge($c['status'], $tones[$c['status']] ?? 'grey') ?></div>
          <small class="muted"><a href="<?= e(url('admin/account', ['id' => $c['owner_id']])) ?>"><?= e($c['owner_name']) ?></a> · owner · sent <?= e(when($c['created_at'])) ?><?= $c['reviewer'] ? ' · decided by ' . e($c['reviewer']) : '' ?></small>
          <?= partial('lot_change_rows', ['rows' => $c['rows']]) ?>
          <?php if ($c['review_note']): ?><small class="muted">Decision note: <?= e($c['review_note']) ?></small><?php endif; ?>
        </div>
      </div>
      <?php if ($c['status'] === 'Pending'): ?>
      <form class="vehicle-check-form" method="post" action="<?= e(url('admin/business/change')) ?>"><?= csrf_field() ?><input type="hidden" name="request_id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="back" value="changes">
        <div class="field grow"><label for="creason<?= (int)$c['id'] ?>">Note (required to reject)</label><input id="creason<?= (int)$c['id'] ?>" name="reason" maxlength="300" placeholder="e.g. The new name does not match the permit"></div>
        <button class="btn btn-primary btn-sm" name="decision" value="approve"><?= icon('check', 15) ?>Approve</button>
        <button class="btn btn-danger btn-sm" name="decision" value="reject">Reject</button>
      </form>
      <?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>
<?php endif; ?>
