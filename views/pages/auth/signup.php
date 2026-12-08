<section class="auth-split auth-split-wide">
  <div class="auth-aside">
    <p class="eyebrow eyebrow-light">For drivers and parking owners</p>
    <h2>Keep your parking in one place.</h2>
    <ul class="check-list"><li><?= icon('check', 16) ?>Saved parking on every device</li><li><?= icon('check', 16) ?>Parking history and receipts for your vehicles</li><li><?= icon('check', 16) ?>Review a visit without typing the receipt</li><li><?= icon('check', 16) ?>Entry and exit alerts</li></ul>
    <p class="auth-aside-note">An account is optional. Find Parking, saved parking, Find My Receipt and reviews all work without one. <a href="<?= e(url('find')) ?>">Find Parking</a></p>
  </div>
  <div class="auth-main">
    <h1>Create an Account</h1>
    <form class="form" method="post" action="<?= e(url('signup/submit')) ?>"<?= confirm_attrs(['title' => 'Create your ParkWise account?', 'tone' => 'primary', 'icon' => 'user', 'ok' => 'Create Account',
      'text' => 'Check that these details are yours. Creating the account confirms that you agree to the ParkWise Terms and Conditions and Data Privacy Notice.',
      'summary' => ['Name' => 'first_name middle_name last_name', 'Email' => 'email', 'Contact Number' => 'phone', 'Account' => '=Customer account (owners choose Become an Owner later)']]) ?>><?= csrf_field() ?>
      <?= partial('name_fields', ['values' => []]) ?>
      <div class="form-grid">
        <?= field('email', 'Email Address', '', ['type' => 'email', 'required' => true, 'attrs' => 'autocomplete="email"']) ?>
        <?= field('phone', 'Contact Number', '', ['type' => 'tel', 'optional' => true, 'attrs' => 'autocomplete="tel"']) ?>
        <?= field('password', 'Password', '', ['type' => 'password', 'required' => true, 'hint' => 'Minimum 8 characters, including a letter and a number.', 'attrs' => 'autocomplete="new-password" minlength="8"']) ?>
        <?= field('password_confirm', 'Confirm Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password"']) ?>
      </div>
      <p class="note"><?= icon('info', 16) ?>Parking you saved on this device moves into your account.</p>
      <?= partial('terms_agree') ?>
      <button class="btn btn-primary btn-block btn-lg">Create Account</button>
    </form>
    <p class="muted center">Already have an account? <a href="<?= e(url('login')) ?>">Sign In</a></p>
    <p class="muted small center">Own a parking business? Create this account, then choose Become an Owner.</p>
  </div>
</section>
