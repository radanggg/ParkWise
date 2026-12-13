<?php /** A customer's ID and driver's license from sign-up, with Verify / Reject. @var array $u the user; int $applicationId optional: return to this owner application */ $applicationId = (int)($applicationId ?? 0); ?>
<section class="panel"><div class="panel-head"><div><h2>Identity</h2><p class="muted small">Valid ID and driver's license given at sign-up. Check that they match the account name.</p></div><?= badge(['verified' => 'Verified', 'pending' => 'Waiting for check', 'rejected' => 'Rejected', 'none' => 'Not added'][$u['id_status']] ?? '', ['verified' => 'green', 'pending' => 'amber', 'rejected' => 'red'][$u['id_status']] ?? 'grey') ?></div><div class="panel-body">
  <?php if (!$u['id_file'] && !$u['license_file']): ?><p class="muted">This account has not added an ID yet.</p><?php else: ?>
  <dl class="info"><div><dt>Email confirmed</dt><dd><?= $u['email_verified_at'] ? e(when($u['email_verified_at'])) : '<span class="muted">Not yet</span>' ?></dd></div>
    <div><dt>Valid ID</dt><dd><?= e($u['id_type'] ?? '') ?> <?php if ($u['id_file']): ?>· <a target="_blank" href="<?= e(url('document', ['kind' => 'identity', 'which' => 'id', 'id' => $u['id']])) ?>">Open file</a><?php endif; ?></dd></div>
    <div><dt>Driver's License</dt><dd><?= e($u['license_no'] ?? '') ?> <?php if ($u['license_file']): ?>· <a target="_blank" href="<?= e(url('document', ['kind' => 'identity', 'which' => 'license', 'id' => $u['id']])) ?>">Open file</a><?php endif; ?></dd></div>
    <?php if ($u['id_note']): ?><div><dt>Rejected because</dt><dd><?= e($u['id_note']) ?></dd></div><?php endif; ?></dl>
  <?php if ($u['id_status'] !== 'verified'): ?><form class="form" method="post" action="<?= e(url('admin/account/identity')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><?php if ($applicationId): ?><input type="hidden" name="application_id" value="<?= $applicationId ?>"><?php endif; ?>
    <?= field('reason', 'Reason (required to reject)', '', ['attrs' => 'maxlength="300"']) ?>
    <div class="actions"><button class="btn btn-primary btn-sm" name="decision" value="verify"><?= icon('check', 15) ?>Verify Identity</button><button class="btn btn-danger btn-sm" name="decision" value="reject">Reject</button></div></form><?php endif; ?>
  <?php endif; ?>
</div></section>
