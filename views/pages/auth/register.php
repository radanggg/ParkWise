<?php $intent = old('intent', query('intent')) === 'owner' ? 'owner' : 'customer'; $isOwner = $intent === 'owner'; ?>
<section class="auth-split auth-split-wide">
  <div class="auth-aside">
    <p class="eyebrow eyebrow-light">Join ParkWise</p>
    <h2>One account for drivers and parking owners.</h2>
    <ul class="check-list"><li><?= icon('check', 16) ?>Live parking availability</li><li><?= icon('check', 16) ?>Verified customer reviews</li><li><?= icon('check', 16) ?>Owner registration with document verification</li></ul>
  </div>
  <div class="auth-main">
    <h1>Create Account</h1>
    <form class="form register-form" method="post" action="<?= e(url('register/submit')) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
      <fieldset class="segmented" aria-label="Account type">
        <label><input type="radio" name="intent" value="customer" <?= $isOwner ? '' : 'checked' ?> data-intent><span><?= icon('search', 16) ?>Find Parking</span></label>
        <label><input type="radio" name="intent" value="owner" <?= $isOwner ? 'checked' : '' ?> data-intent><span><?= icon('building', 16) ?>Register a Business</span></label>
      </fieldset>

      <fieldset class="form-section"><header><h3>Account Information</h3></header>
        <?= partial('name_fields', ['values' => []]) ?>
        <div class="form-grid">
          <?= field('email', 'Email Address', '', ['type' => 'email', 'required' => true, 'attrs' => 'autocomplete="email"']) ?>
          <?= field('phone', 'Contact Number', '', ['type' => 'tel', 'required' => $isOwner, 'optional' => !$isOwner, 'attrs' => 'autocomplete="tel" data-owner-required']) ?>
          <?= field('password', 'Password', '', ['type' => 'password', 'required' => true, 'hint' => 'Minimum 8 characters, including a letter and a number.', 'attrs' => 'autocomplete="new-password" minlength="8"']) ?>
          <?= field('password_confirm', 'Confirm Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password"']) ?>
        </div>
      </fieldset>

      <fieldset class="form-section owner-only" data-owner-section <?= $isOwner ? '' : 'disabled hidden' ?>>
        <header><h3>Business Application</h3><p>Reviewed by the Super Admin before owner access is granted.</p></header>
        <?= field('business_name', 'Business Name', '', ['required' => true, 'attrs' => 'maxlength="150"']) ?>
        <div class="legend">Ownership Documents <span class="req" aria-hidden="true">*</span> <span class="hint">JPG, PNG or PDF, up to 8 MB each</span></div>
        <?= partial('application_documents', ['applicant' => '']) ?>
      </fieldset>

      <button class="btn btn-primary btn-block btn-lg" data-submit-label><?= $isOwner ? 'Create Account and Submit Application' : 'Create Account' ?></button>
    </form>
    <p class="muted center">Already registered? <a href="<?= e(url('login')) ?>">Sign In</a></p>
  </div>
</section>
