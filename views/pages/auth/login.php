<?php /** @var bool $asGuard show the guard sign-in; array $gateLots businesses a guard can sign in at */ ?>
<section class="auth-split">
  <div class="auth-aside">
    <p class="eyebrow eyebrow-light">Welcome back</p>
    <h2>Walk-in parking, organized.</h2>
    <ul class="check-list"><li><?= icon('check', 16) ?>Drivers keep saved parking, vehicles and history</li><li><?= icon('check', 16) ?>Owners manage businesses, guards and reports</li><li><?= icon('check', 16) ?>Guards sign in at the gate with their name</li></ul>
    <p class="auth-aside-note">Just looking for parking? You don't need an account. <a href="<?= e(url('find')) ?>">Find Parking</a></p>
  </div>
  <div class="auth-main">
    <h1>Sign In</h1>
    <nav class="auth-tabs" aria-label="Sign in as">
      <a href="<?= e(url('login')) ?>" class="<?= $asGuard ? '' : 'is-on' ?>" <?= $asGuard ? '' : 'aria-current="page"' ?>><?= icon('user', 17) ?>Account</a>
      <a href="<?= e(url('login', ['as' => 'guard'])) ?>" class="<?= $asGuard ? 'is-on' : '' ?>" <?= $asGuard ? 'aria-current="page"' : '' ?>><?= icon('shield', 17) ?>Parking Guard</a>
    </nav>
    <?php if (!$asGuard): ?>
      <form class="form" method="post" action="<?= e(url('login/submit')) ?>"><?= csrf_field() ?>
        <?= field('email', 'Email Address', '', ['type' => 'email', 'required' => true, 'attrs' => 'autocomplete="username" autofocus']) ?>
        <?= field('password', 'Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password"']) ?>
        <p class="forgot-link"><a href="<?= e(url('password/forgot')) ?>">Forgot password?</a></p>
        <button class="btn btn-primary btn-block btn-lg">Sign In</button>
      </form>
      <p class="muted center">New here? <a href="<?= e(url('signup')) ?>">Create an account</a></p>
    <?php else: ?>
      <p class="note"><?= icon('info', 16) ?>Choose the parking business where you work, type your name as the owner entered it, and enter the gate PIN the owner gave you. You can sign in from <?= GATE_EARLY_MINUTES ?> minutes before your shift.</p>
      <form class="form" method="post" action="<?= e(url('gate/signin')) ?>"><?= csrf_field() ?>
        <?= field('lot_id', 'Parking Business', '', ['required' => true, 'options' => ['' => $gateLots ? 'Choose the business' : 'No businesses yet'] + array_combine(array_column($gateLots, 'id'), array_map(static fn($l) => $l['name'] . ' · ' . $l['area'], $gateLots))]) ?>
        <?= field('guard_name', 'Your Name', '', ['required' => true, 'attrs' => 'autocomplete="name" maxlength="120" placeholder="First and last name"', 'hint' => 'For example: Pat Santos. Your middle name is optional.']) ?>
        <?= field('gate_pin', 'Gate PIN', '', ['type' => 'password', 'required' => true, 'fresh' => true, 'attrs' => 'inputmode="numeric" pattern="\d{4,6}" minlength="4" maxlength="6" autocomplete="off" placeholder="4 to 6 digits"']) ?>
        <button class="btn btn-primary btn-block btn-lg"><?= icon('shield', 18) ?>Open Guard Terminal</button>
      </form>
      <p class="muted small center">No PIN, or forgot it? Ask the business owner to set a new one.</p>
    <?php endif; ?>
  </div>
</section>
