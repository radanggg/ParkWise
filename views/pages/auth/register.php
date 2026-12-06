<section class="auth-split auth-split-wide">
  <div class="auth-aside">
    <p class="eyebrow eyebrow-light">For parking owners</p>
    <h2>List your parking business on ParkWise.</h2>
    <ul class="check-list"><li><?= icon('check', 16) ?>Drivers see your free spaces live</li><li><?= icon('check', 16) ?>Guards record entries and exits by plate number</li><li><?= icon('check', 16) ?>Revenue reports for every location</li></ul>
    <p class="auth-aside-note">Looking for parking? <a href="<?= e(url('find')) ?>">Find Parking</a> needs no account, or <a href="<?= e(url('signup')) ?>">create a driver account</a>. Already a driver on ParkWise? Sign in and choose Become an Owner.</p>
  </div>
  <div class="auth-main">
    <h1>Register Your Business</h1>
    <form class="form register-form" method="post" action="<?= e(url('register/submit')) ?>" enctype="multipart/form-data"<?= confirm_attrs(['title' => 'Create your account and apply?', 'tone' => 'primary', 'icon' => 'building', 'ok' => 'Create Account and Apply',
      'text' => 'Your application and documents go to the ParkWise administrator for review. Creating the account confirms that the documents are genuine and that you agree to the Terms and Conditions and Data Privacy Notice.',
      'summary' => ['Name' => 'first_name middle_name last_name', 'Email' => 'email', 'Contact Number' => 'phone', 'Business' => 'business_name', 'Account' => '=Business owner, after approval']]) ?>><?= csrf_field() ?>
      <fieldset class="form-section"><header><h3>Account Information</h3></header>
        <?= partial('name_fields', ['values' => []]) ?>
        <div class="form-grid">
          <?= field('email', 'Email Address', '', ['type' => 'email', 'required' => true, 'attrs' => 'autocomplete="email"']) ?>
          <?= field('phone', 'Contact Number', '', ['type' => 'tel', 'required' => true, 'attrs' => 'autocomplete="tel"']) ?>
          <?= field('password', 'Password', '', ['type' => 'password', 'required' => true, 'hint' => 'Minimum 8 characters, including a letter and a number.', 'attrs' => 'autocomplete="new-password" minlength="8"']) ?>
          <?= field('password_confirm', 'Confirm Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password"']) ?>
        </div>
      </fieldset>

      <fieldset class="form-section">
        <header><h3>Business Application</h3><p>Reviewed by the Super Admin before owner access is granted.</p></header>
        <?= field('business_name', 'Business Name', '', ['required' => true, 'attrs' => 'maxlength="150"']) ?>
        <div class="legend">Ownership Documents <span class="req" aria-hidden="true">*</span> <span class="hint">JPG, PNG or PDF, up to 8 MB each</span></div>
        <?= partial('application_documents', ['applicant' => '']) ?>
      </fieldset>

      <?= partial('terms_agree') ?>
      <button class="btn btn-primary btn-block btn-lg">Create Account and Submit Application</button>
    </form>
    <p class="muted center">Already registered? <a href="<?= e(url('login')) ?>">Sign In</a></p>
  </div>
</section>
