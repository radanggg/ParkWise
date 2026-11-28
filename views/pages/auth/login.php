<section class="auth-split">
  <div class="auth-aside">
    <p class="eyebrow eyebrow-light">Welcome back</p>
    <h2>Park smarter with live availability.</h2>
    <ul class="check-list"><li><?= icon('check', 16) ?>See open spaces before you drive</li><li><?= icon('check', 16) ?>Keep your parking history and receipts</li><li><?= icon('check', 16) ?>Manage businesses and guards in one place</li></ul>
  </div>
  <div class="auth-main">
    <h1>Log in</h1>
    <p class="muted">Use the email of your ParkWise account.</p>
    <form class="form" method="post" action="<?= e(url('login/submit')) ?>"><?= csrf_field() ?>
      <?= field('email', 'Email address', '', ['type' => 'email', 'required' => true, 'attrs' => 'autocomplete="username" autofocus']) ?>
      <?= field('password', 'Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password"']) ?>
      <button class="btn btn-primary btn-block btn-lg">Log in</button>
    </form>
    <p class="muted center">New to ParkWise? <a href="<?= e(url('register')) ?>">Create an account</a></p>
    <p class="muted small center">Forgot your password? Ask the ParkWise administrator to reset it.</p>
  </div>
</section>
