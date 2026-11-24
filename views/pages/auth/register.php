<?php $intent = old('intent', query('intent')) === 'owner' ? 'owner' : 'customer'; ?>
<section class="auth-card"><h1>Create account</h1>
  <form class="form" method="post" action="<?= e(url('register/submit')) ?>"><?= csrf_field() ?>
    <?= field('intent', 'I want to', $intent, ['options' => ['customer' => 'Find parking', 'owner' => 'Register a parking business']]) ?>
    <p class="hint">Owners start with a customer account, then submit documents for verification. Guard accounts are created by parking owners.</p>
    <?= field('full_name', 'Full name', '', ['required' => true, 'attrs' => 'autocomplete="name" minlength="2" maxlength="120"']) ?>
    <?= field('email', 'Email address', '', ['type' => 'email', 'required' => true, 'attrs' => 'autocomplete="email"']) ?>
    <?= field('phone', 'Contact number', '', ['type' => 'tel', 'optional' => true, 'attrs' => 'autocomplete="tel"']) ?>
    <?= field('password', 'Password', '', ['type' => 'password', 'required' => true, 'hint' => 'At least 8 characters with a letter and a number.', 'attrs' => 'autocomplete="new-password" minlength="8"']) ?>
    <?= field('password_confirm', 'Confirm password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password"']) ?>
    <button class="btn btn-primary btn-block">Create account</button>
  </form>
  <p class="muted">Already registered? <a href="<?= e(url('login')) ?>">Log in</a></p>
</section>
