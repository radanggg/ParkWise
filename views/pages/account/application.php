<?php
/**
 * Where an owner application stands, and the form: a first application from a customer (Become an Owner), or a new
 * one after a rejection. No ID is uploaded here: the valid ID and driver's license from sign-up identify the owner.
 */
$pending = $app && $app['status'] === 'Pending';
$canApply = !$app || $app['status'] === 'Rejected';
$isCustomer ??= false;
$idStatus = $user['id_status'] ?? 'none';
$idReady = in_array($idStatus, ['pending', 'verified'], true);
$idLabel = ['verified' => ['Verified', 'green'], 'pending' => ['Waiting for check', 'amber'], 'rejected' => ['Rejected', 'red'], 'none' => ['Not added', 'grey']][$idStatus] ?? ['Not added', 'grey'];
?>
<section class="feature-hero">
  <div class="feature-hero-copy">
    <p class="eyebrow eyebrow-light"><?= $isCustomer ? 'For parking owners' : 'Owner application' ?></p>
    <h1><?= $pending ? 'Your application is being reviewed.' : ($app ? 'Your application needs changes.' : ($isCustomer ? 'Your parking space deserves more drivers.' : 'Apply for owner access.')) ?></h1>
    <p><?= $pending ? 'The administrator checks the ID you gave at sign-up. You will get a notification when it is decided.'
      : ($app ? 'Read the reason below, fix it, and apply again.' : 'No new ID needed: the valid ID from your sign-up confirms who you are. After approval you add your parking businesses, each with its own documents.') ?></p>
    <?php if ($canApply): ?><a class="btn btn-white btn-lg" href="#apply"><?= $app ? 'Apply Again' : 'Start Application' ?> →</a><?php endif; ?>
  </div>
  <ol class="feature-steps" aria-label="How approval works">
    <li class="<?= $app ? 'done' : 'current' ?>"><span>1</span><div><b>Apply</b><small>Your contact number and password</small></div></li>
    <li class="<?= $pending ? 'current' : '' ?>"><span>2</span><div><b>Verification</b><small>The Super Admin checks your sign-up ID</small></div></li>
    <li><span>3</span><div><b>Add Your Businesses</b><small>Each with its registration, clearances and FSIC</small></div></li>
  </ol>
</section>

<?php if ($app): ?>
<section class="panel">
  <div class="panel-head"><div><h2>Application Status</h2><p class="muted small">Submitted <?= e(when($app['created_at'], 'M j, Y')) ?></p></div><?= status_badge($app['status']) ?></div>
  <?php if ($app['rejection_reason']): ?><div class="panel-body"><div class="alert alert-red"><span><b>Reason:</b> <?= e($app['rejection_reason']) ?></span></div></div><?php endif; ?>
</section>
<?php endif; ?>

<?php if ($canApply): ?>
<section class="panel" id="apply">
  <div class="panel-head"><div><h2><?= $app ? 'Apply Again' : 'Owner Application' ?></h2><p class="muted small">Business documents are attached later, to each business you add.</p></div></div>
  <div class="panel-body">
    <form class="form" method="post" action="<?= e(url('apply/submit')) ?>"><?= csrf_field() ?>
      <fieldset class="form-section"><header><h3><span class="step-no">1</span>Your Identity</h3><p>The valid ID and driver's license from your sign-up are used. Only you and the ParkWise administrator see them.</p></header>
        <div class="doc-card <?= form_error('identity') ? 'has-error' : '' ?>">
          <span class="doc-icon"><?= icon('user', 20) ?></span>
          <div class="grow"><b><?= e($user['id_type'] ?: 'Valid ID') ?></b><small><?= $user['license_no'] ? "Driver's license " . e($user['license_no']) : "No driver's license on file" ?></small>
            <?php if ($error = form_error('identity')): ?><small class="field-error"><?= e($error) ?></small><?php endif; ?></div>
          <div class="doc-card-side"><?= badge($idLabel[0], $idLabel[1]) ?><?php if (!$idReady): ?><a href="<?= e(url('settings', ['tab' => 'identity'])) ?>">Open Settings</a><?php endif; ?></div>
        </div>
      </fieldset>
      <fieldset class="form-section"><header><h3><span class="step-no">2</span>Contact</h3></header>
        <div class="form-grid"><?= field('phone', 'Contact Number', $user['phone'], ['type' => 'tel', 'required' => true]) ?></div>
      </fieldset>
      <fieldset class="form-section"><header><h3><span class="step-no">3</span>Confirmation</h3></header>
        <div class="form-grid"><?= field('password', 'Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password"']) ?></div>
      </fieldset>
      <div class="form-actions"><button class="btn btn-primary btn-lg" <?= $idReady ? '' : 'disabled' ?>>Submit Application</button></div>
      <?php if (!$idReady): ?><p class="muted small center">Add your valid ID under Settings first.</p><?php endif; ?>
    </form>
  </div>
</section>
<?php endif; ?>
