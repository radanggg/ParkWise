<section class="auth-split auth-split-wide">
  <div class="auth-aside">
    <p class="eyebrow eyebrow-light">For drivers and parking owners</p>
    <h2>Keep your parking in one place.</h2>
    <p class="auth-aside-lead">An account lets you reserve a space, keep your vehicles and parking history together, and get alerts when your car enters or leaves.</p>
    <p class="auth-aside-note">You can still find parking without one. <a href="<?= e(url('find')) ?>">Find Parking</a></p>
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
        <?= field('password', 'Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password" minlength="8"']) ?>
        <?= field('password_confirm', 'Confirm Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password"']) ?>
      </div>
      <p class="hint pw-hint">Use at least 8 characters, with a letter and a number.</p>
      <p class="note"><?= icon('info', 16) ?>Parking you saved on this device moves into your account.</p>
      <?= partial('terms_agree') ?>
      <button class="btn btn-primary btn-block btn-lg">Create Account</button>
    </form>
    <p class="muted center">Already have an account? <a href="<?= e(url('login')) ?>">Sign In</a></p>
  </div>
</section>
