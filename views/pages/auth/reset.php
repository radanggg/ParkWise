<?php /** @var string $email */ ?>
<section class="auth-card code-card">
  <span class="code-icon"><?= icon('shield', 24) ?></span>
  <h1>Set a new password</h1>
  <p class="muted">Enter the code sent to <b class="strong"><?= e($email) ?></b>, then choose a new password.</p>
  <form class="form" method="post" action="<?= e(url('password/reset/submit')) ?>"><?= csrf_field() ?>
    <?= field('code', 'Code', '', ['required' => true, 'class' => 'code-field', 'attrs' => 'inputmode="numeric" autocomplete="one-time-code" maxlength="7" pattern="[0-9 ]{6,7}" placeholder="000000" autofocus']) ?>
    <?= field('new_password', 'New Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password" minlength="8"']) ?>
    <?= field('confirm_password', 'Confirm New Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password"']) ?>
    <p class="hint pw-hint">Use at least 8 characters, with a letter and a number.</p>
    <button class="btn btn-primary btn-block btn-lg">Change Password</button>
  </form>
  <form class="code-resend" method="post" action="<?= e(url('password/forgot/send')) ?>"><?= csrf_field() ?><input type="hidden" name="email" value="<?= e($email) ?>"><span class="muted small">No code?</span> <button class="link-btn">send a new code</button> <span class="muted small">or</span> <a class="small" href="<?= e(url('password/forgot')) ?>">use another email</a></form>
</section>
