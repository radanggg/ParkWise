<?php /** @var string $email */ ?>
<section class="auth-card code-card">
  <span class="code-icon"><?= icon('check', 24) ?></span>
  <h1>Confirm your email</h1>
  <p class="muted">Enter the 6-digit code we sent to <b class="strong"><?= e($email) ?></b>. It expires in <?= CODE_MINUTES ?> minutes.</p>
  <form class="form" method="post" action="<?= e(url('verify/submit')) ?>"><?= csrf_field() ?>
    <?= field('code', 'Code', '', ['required' => true, 'class' => 'code-field', 'attrs' => 'inputmode="numeric" autocomplete="one-time-code" maxlength="7" pattern="[0-9 ]{6,7}" placeholder="000000" autofocus']) ?>
    <button class="btn btn-primary btn-block btn-lg">Confirm Email</button>
  </form>
  <form class="code-resend" method="post" action="<?= e(url('verify/resend')) ?>"><?= csrf_field() ?><span class="muted small">No code? Check your spam folder, or</span> <button class="link-btn">send a new code</button></form>
</section>
