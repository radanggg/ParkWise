<section class="auth-card"><h1>Log in</h1>
  <form class="form" method="post" action="<?= e(url('login/submit')) ?>"><?= csrf_field() ?>
    <?= field('email', 'Email address', '', ['type' => 'email', 'required' => true, 'attrs' => 'autocomplete="username" autofocus']) ?>
    <?= field('password', 'Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password"']) ?>
    <button class="btn btn-primary btn-block">Log in</button>
  </form>
  <p class="muted">New to ParkWise? <a href="<?= e(url('register')) ?>">Create an account</a></p>
  <p class="muted small">Forgot your password? Ask the ParkWise administrator to reset it.</p>
</section>
