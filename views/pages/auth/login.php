<section class="auth-split">
  <div class="auth-aside">
    <p class="eyebrow eyebrow-light">Welcome back</p>
    <h2>Park smarter with live availability.</h2>
    <ul class="check-list"><li><?= icon('check', 16) ?>See open spaces before you drive</li><li><?= icon('check', 16) ?>Keep your parking history and receipts</li><li><?= icon('check', 16) ?>Manage businesses and guards in one place</li></ul>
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
