<?php
$pending = $app && $app['status'] === 'Pending';
$canApply = !$isOwner && (!$app || $app['status'] === 'Rejected');
$docHelp = ['Land Title' => 'The name on it must match your full name.', 'Business Permit' => 'A valid permit to operate a parking business.', 'Valid ID' => 'A government-issued ID with your photo.'];
$docIcons = ['Land Title' => 'file', 'Business Permit' => 'building', 'Valid ID' => 'user'];
?>
<section class="feature-hero">
  <div class="feature-hero-copy">
    <p class="eyebrow eyebrow-light">For parking owners</p>
    <h1>Your parking space deserves more drivers.</h1>
    <p>Join ParkWise as a verified owner. Show live availability and your rates, assign guards to record every entry and exit, and keep revenue and activity in one place.</p>
    <ul class="check-list">
      <li><?= icon('check', 16) ?>Drivers see your free spaces before they arrive</li>
      <li><?= icon('check', 16) ?>Guards record entries and exits with just a plate number</li>
      <li><?= icon('check', 16) ?>Revenue, receipts and activity logs, ready when you need them</li>
    </ul>
    <?php if ($isOwner): ?><a class="btn btn-white btn-lg" href="<?= e(url('owner/businesses')) ?>">Open My Parking Businesses →</a>
    <?php elseif ($canApply): ?><a class="btn btn-white btn-lg" href="#apply"><?= $app ? 'Apply again' : 'Start your application' ?> →</a><?php endif; ?>
  </div>
  <ol class="feature-steps" aria-label="How approval works">
    <li class="<?= $app || $isOwner ? 'done' : 'current' ?>"><span>1</span><div><b>Submit documents</b><small>Land title, business permit and a valid ID</small></div></li>
    <li class="<?= $isOwner ? 'done' : ($pending ? 'current' : '') ?>"><span>2</span><div><b>Super Admin verifies</b><small>Each document is checked by hand</small></div></li>
    <li class="<?= $isOwner ? 'done' : '' ?>"><span>3</span><div><b>Add your businesses</b><small>Your customer account stays as it is</small></div></li>
  </ol>
</section>

<?php if ($isOwner): ?>
  <div class="alert alert-green"><span>Your account is already an owner account. Manage your businesses from <a href="<?= e(url('owner/businesses')) ?>">My Parking Businesses</a>.</span></div>
<?php endif; ?>

<?php if ($app && !$isOwner): ?>
<section class="panel">
  <div class="panel-head"><div><h2>Your application</h2><p class="muted small"><?= e($app['business_name']) ?> · submitted <?= e(when($app['created_at'], 'M j, Y')) ?></p></div><?= status_badge($app['status']) ?></div>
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
  <div class="panel-head"><div><h2><?= $app ? 'Apply again' : 'Owner application' ?></h2><p class="muted small">All three documents are required. Files stay private to you and the Super Admin.</p></div></div>
  <div class="panel-body">
    <form class="form" method="post" action="<?= e(url('customer/apply/submit')) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
      <fieldset class="form-section"><header><h3><span class="step-no">1</span>Business details</h3></header>
        <div class="form-grid"><?= field('business_name', 'Parking business name', '', ['required' => true, 'attrs' => 'maxlength="150"']) ?><?= field('phone', 'Contact number', $user['phone'], ['type' => 'tel', 'required' => true]) ?></div>
      </fieldset>
      <fieldset class="form-section"><header><h3><span class="step-no">2</span>Ownership documents</h3><p>JPG, PNG or PDF, up to 8 MB each.</p></header>
        <div class="doc-grid">
          <?php foreach (DOCUMENT_LABELS as $i => $label): ?>
            <div class="doc-card doc-upload <?= form_error("doc_$i") ? 'has-error' : '' ?>">
              <span class="doc-icon"><?= icon($docIcons[$label], 20) ?></span>
              <div class="grow form">
                <div><b><?= e($label) ?></b><small><?= e($docHelp[$label]) ?></small></div>
                <?= field("doc_$i", 'File', '', ['type' => 'file', 'required' => true, 'attrs' => 'accept=".jpg,.jpeg,.png,.pdf"']) ?>
                <?= field("doc_name_$i", 'Name shown on the document', $label === 'Business Permit' ? '' : $user['full_name'], ['attrs' => 'maxlength="120"']) ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <fieldset class="form-section"><header><h3><span class="step-no">3</span>Confirm</h3></header>
        <div class="form-grid"><?= field('password', 'Your password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password"', 'hint' => 'Confirms that you are the account holder.']) ?></div>
      </fieldset>
      <div class="form-actions"><button class="btn btn-primary btn-lg">Submit application</button></div>
    </form>
  </div>
</section>
<?php endif; ?>
