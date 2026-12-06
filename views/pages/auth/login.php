<section class="auth-split">
  <div class="auth-aside">
    <p class="eyebrow eyebrow-light">For owners and guards</p>
    <h2>Run your parking from one place.</h2>
    <ul class="check-list"><li><?= icon('check', 16) ?>Owners manage businesses, guards and reports</li><li><?= icon('check', 16) ?>Guards record entries and exits by plate number</li><li><?= icon('check', 16) ?>Drivers see your free spaces live</li></ul>
    <p class="auth-aside-note">Looking for parking? Drivers don't need an account. <a href="<?= e(url('find')) ?>">Find Parking</a></p>
  </div>
  <div class="auth-main">
    <h1>Sign In</h1>
    <form class="form" method="post" action="<?= e(url('login/submit')) ?>"><?= csrf_field() ?>
      <?= field('email', 'Email Address', '', ['type' => 'email', 'required' => true, 'attrs' => 'autocomplete="username" autofocus']) ?>
      <?= field('password', 'Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password"']) ?>
      <button class="btn btn-primary btn-block btn-lg">Sign In</button>
    </form>
    <p class="muted center">Own a parking business? <a href="<?= e(url('register')) ?>">Register Your Business</a></p>
    <p class="muted small center">Forgot your password? Contact your administrator.</p>
  </div>
</section>
