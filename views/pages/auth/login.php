<section class="auth-split">
  <div class="auth-aside">
    <p class="eyebrow eyebrow-light">Welcome back</p>
    <h2>Walk-in parking, organized.</h2>
    <ul class="check-list"><li><?= icon('check', 16) ?>Drivers keep saved parking, vehicles and history</li><li><?= icon('check', 16) ?>Owners manage businesses, guards and reports</li><li><?= icon('check', 16) ?>Guards record entries and exits by plate number</li></ul>
    <p class="auth-aside-note">Just looking for parking? You don't need an account. <a href="<?= e(url('find')) ?>">Find Parking</a></p>
  </div>
  <div class="auth-main">
    <h1>Sign In</h1>
    <form class="form" method="post" action="<?= e(url('login/submit')) ?>"><?= csrf_field() ?>
      <?= field('email', 'Email Address', '', ['type' => 'email', 'required' => true, 'attrs' => 'autocomplete="username" autofocus']) ?>
      <?= field('password', 'Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password"']) ?>
      <button class="btn btn-primary btn-block btn-lg">Sign In</button>
    </form>
    <p class="muted center">New here? <a href="<?= e(url('signup')) ?>">Create a driver account</a> · <a href="<?= e(url('register')) ?>">Register Your Business</a></p>
    <p class="muted small center">Forgot your password? Contact your administrator.</p>
  </div>
</section>
