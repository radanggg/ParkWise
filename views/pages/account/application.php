<?php
$pending = $app && $app['status'] === 'Pending';
$canApply = !$isOwner && (!$app || $app['status'] === 'Rejected');
$docIcons = ['Land Title' => 'file', 'Business Permit' => 'building', 'Valid ID' => 'user'];
?>
<section class="feature-hero">
  <div class="feature-hero-copy">
    <p class="eyebrow eyebrow-light">For parking owners</p>
    <h1>Your parking space deserves more drivers.</h1>
    <p>Publish live availability, assign guards, and track revenue across all your locations.</p>
    <ul class="check-list">
      <li><?= icon('check', 16) ?>Drivers see your free spaces before they arrive</li>
      <li><?= icon('check', 16) ?>Guards record entries and exits with just a plate number</li>
      <li><?= icon('check', 16) ?>Revenue, receipts and activity logs, ready when you need them</li>
    </ul>
    <?php if ($isOwner): ?><a class="btn btn-white btn-lg" href="<?= e(url('owner/businesses')) ?>">Open My Parking Businesses →</a>
    <?php elseif ($canApply): ?><a class="btn btn-white btn-lg" href="#apply"><?= $app ? 'Apply again' : 'Start your application' ?> →</a><?php endif; ?>
  </div>
  <ol class="feature-steps" aria-label="How approval works">
    <li class="<?= $app || $isOwner ? 'done' : 'current' ?>"><span>1</span><div><b>Submit Documents</b><small>Land title, business permit, valid ID</small></div></li>
    <li class="<?= $isOwner ? 'done' : ($pending ? 'current' : '') ?>"><span>2</span><div><b>Verification</b><small>Reviewed by the Super Admin</small></div></li>
    <li class="<?= $isOwner ? 'done' : '' ?>"><span>3</span><div><b>Owner Access</b><small>Customer account is retained</small></div></li>
  </ol>
</section>

<?php if ($isOwner): ?>
  <div class="alert alert-green"><span>Owner access is active. Go to <a href="<?= e(url('owner/businesses')) ?>">My Parking Businesses</a>.</span></div>
<?php endif; ?>

<?php if ($app && !$isOwner): ?>
<section class="panel">
  <div class="panel-head"><div><h2>Application Status</h2><p class="muted small"><?= e($app['business_name']) ?> · submitted <?= e(when($app['created_at'], 'M j, Y')) ?></p></div><?= status_badge($app['status']) ?></div>
  <?php if ($app['rejection_reason']): ?><div class="panel-body"><div class="alert alert-red"><span><b>Reason:</b> <?= e($app['rejection_reason']) ?></span></div></div><?php endif; ?>
  <div class="doc-grid panel-body">
    <?php foreach ($docs as $d): ?>
      <article class="doc-card">
        <span class="doc-icon"><?= icon($docIcons[$d['doc_type']] ?? 'file', 20) ?></span>
        <div class="grow"><b><?= e($d['doc_type']) ?></b><small><?= e($d['file_name']) ?></small><?php if ($d['reject_reason']): ?><small class="field-error"><?= e($d['reject_reason']) ?></small><?php endif; ?></div>
        <div class="doc-card-side"><?= status_badge($d['status']) ?><?php if ($d['file_path']): ?><a target="_blank" href="<?= e(url('document', ['id' => $d['id']])) ?>">View</a><?php endif; ?></div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($canApply): ?>
<section class="panel" id="apply">
  <div class="panel-head"><div><h2><?= $app ? 'Reapply' : 'Owner Application' ?></h2><p class="muted small">All documents are required.</p></div></div>
  <div class="panel-body">
    <form class="form" method="post" action="<?= e(url('customer/apply/submit')) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
      <fieldset class="form-section"><header><h3><span class="step-no">1</span>Business Information</h3></header>
        <div class="form-grid"><?= field('business_name', 'Business Name', '', ['required' => true, 'attrs' => 'maxlength="150"']) ?><?= field('phone', 'Contact Number', $user['phone'], ['type' => 'tel', 'required' => true]) ?></div>
      </fieldset>
      <fieldset class="form-section"><header><h3><span class="step-no">2</span>Ownership Documents</h3><p>JPG, PNG or PDF, up to 8 MB each.</p></header>
        <?= partial('application_documents', ['applicant' => $user['full_name']]) ?>
      </fieldset>
      <fieldset class="form-section"><header><h3><span class="step-no">3</span>Confirmation</h3></header>
        <div class="form-grid"><?= field('password', 'Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password"', 'hint' => '']) ?></div>
      </fieldset>
      <div class="form-actions"><button class="btn btn-primary btn-lg">Submit Application</button></div>
    </form>
  </div>
</section>
<?php endif; ?>
