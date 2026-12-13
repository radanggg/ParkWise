<?php
/**
 * Name change requests. Names cannot be edited by their owners because they must match the person's ID, so a change
 * comes here with a supporting document. Approving replaces the account's name; rejecting needs a reason.
 * @var array $list; bool $all
 */
$tones = ['Pending' => 'amber', 'Approved' => 'green', 'Rejected' => 'red'];
$idText = ['verified' => 'ID verified', 'pending' => 'ID waiting for check', 'rejected' => 'ID rejected', 'none' => 'no ID on file'];
?>
<?= page_header('Name Changes', 'People asking to correct or change the name on their account. Check that the new name matches the attached document exactly. Approving a request backed by a valid ID also makes that ID the one on file.') ?>
<nav class="tabs"><a href="<?= e(url('admin/names')) ?>" <?= $all ? '' : 'class="active"' ?>>To Check</a><a href="<?= e(url('admin/names', ['tab' => 'all'])) ?>" <?= $all ? 'class="active"' : '' ?>>All Requests</a></nav>
<section class="panel">
  <form class="filters filters-compact" method="get" action="index.php"><input type="hidden" name="r" value="admin/names"><?php if ($all): ?><input type="hidden" name="tab" value="all"><?php endif; ?>
    <div class="field grow"><label for="q">Name or Email</label><input id="q" name="q" value="<?= e(query('q')) ?>"></div>
    <div class="filter-actions"><button class="btn btn-primary">Apply</button><a class="btn" href="<?= e(url('admin/names', $all ? ['tab' => 'all'] : [])) ?>">Clear</a></div></form>
  <?php if (!$list['rows']): ?><?= empty_state($all ? 'No name change requests yet' : 'Nothing to check', $all ? '' : 'New name change requests appear here.') ?><?php else: ?>
  <ul class="vehicle-checks">
    <?php foreach ($list['rows'] as $n): $new = trim(implode(' ', array_filter([$n['first_name'], $n['middle_name'], $n['last_name']]))); ?>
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
  <?= pager($list) ?><?php endif; ?>
</section>
