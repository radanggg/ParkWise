<?php
/**
 * Where an owner application stands, its documents, and the form: a first application from a customer
 * (Become an Owner), or a corrected one after a rejection.
 */
$pending = $app && $app['status'] === 'Pending';
$canApply = !$app || $app['status'] === 'Rejected';
$docIcons = ['Land Title' => 'file', 'Business Permit' => 'building', 'Valid ID' => 'user'];
$isCustomer ??= false;
?>
<section class="feature-hero">
  <div class="feature-hero-copy">
    <p class="eyebrow eyebrow-light"><?= $isCustomer ? 'For parking owners' : 'Owner application' ?></p>
    <h1><?= $pending ? 'Your application is being reviewed.' : ($app ? 'Your application needs changes.' : ($isCustomer ? 'Your parking space deserves more drivers.' : 'Apply for owner access.')) ?></h1>
    <p><?= $pending ? 'The Super Admin checks your documents. You will get a notification when it is decided.'
      : ($app ? 'Correct the details below and send the documents again.' : 'Publish live availability, assign guards, and track revenue across your locations.') ?></p>
    <?php if ($canApply): ?><a class="btn btn-white btn-lg" href="#apply"><?= $app ? 'Apply Again' : 'Start Application' ?> →</a><?php endif; ?>
  </div>
  <ol class="feature-steps" aria-label="How approval works">
    <li class="<?= $app ? 'done' : 'current' ?>"><span>1</span><div><b>Submit Documents</b><small>Land title, business permit, valid ID</small></div></li>
    <li class="<?= $pending ? 'current' : '' ?>"><span>2</span><div><b>Verification</b><small>Reviewed by the Super Admin</small></div></li>
    <li><span>3</span><div><b>Owner Access</b><small><?= $isCustomer ? 'Your customer account is kept' : 'Add your parking businesses and guards' ?></small></div></li>
  </ol>
</section>

<?php if ($app): ?>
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
  <div class="panel-head"><div><h2><?= $app ? 'Apply Again' : 'Owner Application' ?></h2><p class="muted small">All documents are required.</p></div></div>
  <div class="panel-body">
    <form class="form" method="post" action="<?= e(url('apply/submit')) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
      <fieldset class="form-section"><header><h3><span class="step-no">1</span>Business Information</h3></header>
        <div class="form-grid"><?= field('business_name', 'Business Name', $app['business_name'] ?? '', ['required' => true, 'attrs' => 'maxlength="150"']) ?><?= field('phone', 'Contact Number', $user['phone'], ['type' => 'tel', 'required' => true]) ?></div>
      </fieldset>
      <fieldset class="form-section"><header><h3><span class="step-no">2</span>Ownership Documents</h3><p>JPG, PNG or PDF, up to 8 MB each.</p></header>
        <?= partial('application_documents', ['applicant' => $user['full_name']]) ?>
      </fieldset>
      <fieldset class="form-section"><header><h3><span class="step-no">3</span>Confirmation</h3></header>
        <div class="form-grid"><?= field('password', 'Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password"']) ?></div>
      </fieldset>
      <div class="form-actions"><button class="btn btn-primary btn-lg">Submit Application</button></div>
    </form>
  </div>
</section>
<?php endif; ?>
