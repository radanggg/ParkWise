<?php
/** @var array $app, $history; ?array $applicant the account; its sign-up ID stands in for an owner ID */
$pending = $app['status'] === 'Pending';
$problem = $applicant ? owner_identity_problem($applicant) : 'The applicant no longer has an account.';
?>
<a class="crumb" href="<?= e(url('admin/applications')) ?>"><?= icon('back', 16) ?>Owner Applications</a>
<?= page_header($app['applicant_name'], 'Owner application · identity check', status_badge($app['status'])) ?>
<div class="columns"><div>
<?php if ($applicant): ?><?= partial('admin_identity', ['u' => $applicant, 'applicationId' => (int)$app['id']]) ?>
<?php else: ?><section class="panel"><?= empty_state('No account', 'The applicant deleted their account.') ?></section><?php endif; ?>
<section class="panel"><div class="panel-head"><h2>What Comes Next</h2></div><div class="panel-body"><p class="muted">After approval the owner adds each parking business with its own <?= count(LOT_DOCUMENTS) ?> documents (<?= e(implode(', ', array_keys(LOT_DOCUMENTS))) ?>). You verify those on the business page before drivers can see it.</p></div></section>
</div>
<div><section class="panel"><div class="panel-head"><h2>Applicant</h2></div><div class="panel-body"><dl class="info"><div><dt>Email</dt><dd><?= e($app['email']) ?></dd></div><div><dt>Contact Number</dt><dd><?= e($app['phone']) ?></dd></div><div><dt>Submitted</dt><dd><?= e(when($app['created_at'])) ?></dd></div></dl><?php if ($app['user_id']): ?><a href="<?= e(url('admin/account', ['id' => $app['user_id']])) ?>">View Account</a><?php endif; ?></div></section>
<?php if ($pending): ?><section class="panel"><div class="panel-head"><h2>Decision</h2></div><div class="panel-body"><p><?= $problem ? e($problem) : 'The applicant\'s ID is verified. You can approve.' ?></p><form class="form" method="post" action="<?= e(url('admin/application/decide')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$app['id'] ?>"><?= field('reason', 'Reason (required to reject)', '', ['type' => 'textarea', 'rows' => 3, 'id' => 'decision']) ?><div class="actions"><button class="btn btn-primary" name="decision" value="approve" <?= $problem ? 'disabled' : '' ?>>Approve Application</button><button class="btn btn-danger" name="decision" value="reject">Reject Application</button></div></form></div></section><?php endif; ?>
<section class="panel"><div class="panel-head"><h2>Decision History</h2></div><?= partial('history', ['rows' => $history]) ?></section></div></div>
