<?php $intent = old('intent', query('intent')) === 'owner' ? 'owner' : 'customer'; ?>
<section class="auth-split">
  <div class="auth-aside">
    <p class="eyebrow eyebrow-light">Join ParkWise</p>
    <h2>One account for drivers and parking owners.</h2>
    <ul class="check-list"><li><?= icon('check', 16) ?>Find walk-in parking with live availability</li><li><?= icon('check', 16) ?>Review businesses after a paid visit</li><li><?= icon('check', 16) ?>Apply as an owner whenever you are ready</li></ul>
    <p class="auth-note">Guard accounts are created by parking owners.</p>
  </div>
  <div class="auth-main">
    <h1>Create account</h1>
    <form class="form" method="post" action="<?= e(url('register/submit')) ?>"><?= csrf_field() ?>
      <fieldset class="segmented" aria-label="I want to">
        <label><input type="radio" name="intent" value="customer" <?= $intent === 'customer' ? 'checked' : '' ?>><span><?= icon('search', 16) ?>Find parking</span></label>
        <label><input type="radio" name="intent" value="owner" <?= $intent === 'owner' ? 'checked' : '' ?>><span><?= icon('building', 16) ?>Register a business</span></label>
      </fieldset>
      <?= field('full_name', 'Full name', '', ['required' => true, 'attrs' => 'autocomplete="name" minlength="2" maxlength="120"']) ?>
      <div class="form-grid">
        <?= field('email', 'Email address', '', ['type' => 'email', 'required' => true, 'attrs' => 'autocomplete="email"']) ?>
        <?= field('phone', 'Contact number', '', ['type' => 'tel', 'optional' => true, 'attrs' => 'autocomplete="tel"']) ?>
        <?= field('password', 'Password', '', ['type' => 'password', 'required' => true, 'hint' => 'At least 8 characters with a letter and a number.', 'attrs' => 'autocomplete="new-password" minlength="8"']) ?>
        <?= field('password_confirm', 'Confirm password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password"']) ?>
      </div>
      <button class="btn btn-primary btn-block btn-lg">Create account</button>
    </form>
    <p class="muted center">Already registered? <a href="<?= e(url('login')) ?>">Log in</a></p>
  </div>
</section>
