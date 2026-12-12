<section class="auth-split auth-split-wide">
  <div class="auth-aside">
    <p class="eyebrow eyebrow-light">For drivers and parking owners</p>
    <h2>Keep your parking in one place.</h2>
    <p class="auth-aside-lead">An account lets you reserve a space, keep your vehicles and parking history together, and get alerts when your car enters or leaves.</p>
    <p class="auth-aside-note">You can still find parking without one. <a href="<?= e(url('find')) ?>">Find Parking</a></p>
  </div>
  <div class="auth-main">
    <h1>Create an Account</h1>
    <form class="form" method="post" action="<?= e(url('signup/submit')) ?>" enctype="multipart/form-data"<?= confirm_attrs(['title' => 'Create your ParkWise account?', 'tone' => 'primary', 'icon' => 'user', 'ok' => 'Create Account',
      'text' => 'Check that these details are yours. We will email you a code to confirm your address. Creating the account confirms that you agree to the ParkWise Terms and Conditions and Data Privacy Notice.',
      'summary' => ['Name' => 'first_name middle_name last_name', 'Email' => 'email', 'Contact Number' => 'phone', 'Valid ID' => 'id_type', "Driver's License" => 'license_no']]) ?>><?= csrf_field() ?>
      <?= partial('name_fields', ['values' => []]) ?>
      <div class="form-grid">
        <?= field('email', 'Email Address', '', ['type' => 'email', 'required' => true, 'attrs' => 'autocomplete="email"']) ?>
        <?= field('phone', 'Contact Number', '', ['type' => 'tel', 'required' => true, 'attrs' => 'autocomplete="tel" placeholder="0917 123 4567"']) ?>
        <?= field('password', 'Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password" minlength="8"']) ?>
        <?= field('password_confirm', 'Confirm Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password"']) ?>
      </div>
      <p class="hint pw-hint">Use at least 8 characters, with a letter and a number. We will email you a code to confirm your address.</p>
      <fieldset class="form-section identity-section"><header><h3>Your Identity</h3><p>A valid ID and your driver's license keep ParkWise free of fake accounts. Only you and the ParkWise administrator can see them.</p></header>
        <div class="form-grid">
          <?= field('id_type', 'Valid ID', '', ['required' => true, 'options' => ['' => 'Choose the ID type'] + array_combine(ID_TYPES, ID_TYPES)]) ?>
          <?= field('id_file', 'Photo of the ID', '', ['type' => 'file', 'required' => true, 'attrs' => 'accept=".jpg,.jpeg,.png,.pdf"']) ?>
          <?= field('license_no', "Driver's License Number", '', ['required' => true, 'attrs' => 'maxlength="20" placeholder="N01-23-456789" autocapitalize="characters" autocomplete="off"']) ?>
          <?= field('license_file', "Photo of the Driver's License", '', ['type' => 'file', 'required' => true, 'attrs' => 'accept=".jpg,.jpeg,.png,.pdf"']) ?>
        </div>
        <p class="hint">JPG, PNG or PDF, up to 8 MB each.</p>
      </fieldset>
      <?= partial('terms_agree') ?>
      <button class="btn btn-primary btn-block btn-lg">Create Account</button>
    </form>
    <p class="muted center">Already have an account? <a href="<?= e(url('login')) ?>">Sign In</a></p>
  </div>
</section>
