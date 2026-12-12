<section class="auth-card code-card">
  <span class="code-icon"><?= icon('shield', 24) ?></span>
  <h1>Forgot your password?</h1>
  <p class="muted">Enter the email of your account. We will send a 6-digit code to set a new password.</p>
  <form class="form" method="post" action="<?= e(url('password/forgot/send')) ?>"><?= csrf_field() ?>
    <?= field('email', 'Email Address', '', ['type' => 'email', 'required' => true, 'attrs' => 'autocomplete="email" autofocus']) ?>
    <button class="btn btn-primary btn-block btn-lg">Send Code</button>
  </form>
  <p class="muted small center">Remembered it? <a href="<?= e(url('login')) ?>">Sign In</a></p>
</section>
