<?php require __DIR__ . '/head.php'; $me = current_user(); $isLanding = !empty($landing); ?>
<body class="public<?= $isLanding ? ' landing' : '' ?>"<?= is_customer() ? ' data-saved-account="' . e(json_encode(favorite_ids(uid()))) . '"' : '' ?>>
<a class="skip" href="#main">Skip to content</a>
<header class="public-header"<?= $isLanding ? ' data-landing-header' : '' ?>><div class="wrap">
  <a class="brand" href="<?= e(url()) ?>"><span class="brand-mark">P</span><span class="brand-text">park<b>wise</b></span></a>
  <nav aria-label="Account">
    <?php if ($me): ?>
      <a class="btn btn-primary btn-sm" href="<?= e(url(ROLE_HOME[current_role()])) ?>">Open Dashboard</a>
    <?php else: ?>
      <a class="nav-signin" href="<?= e(url('login')) ?>">Sign In</a>
      <a class="btn btn-primary btn-sm" href="<?= e(url('signup')) ?>">Sign Up</a>
    <?php endif; ?>
  </nav>
</div></header>
<main id="main" class="<?= $isLanding ? 'landing-main' : 'wrap' ?>">
  <?php if ($isLanding): ?><div class="wrap flash-wrap"><?= partial('flashes') ?></div><?php else: ?><?= partial('flashes') ?><?php endif; ?>
  <?= $content ?>
</main>
<footer class="site-footer"><div class="wrap">
  <div class="site-footer-grid">
    <div class="site-footer-brand">
      <a class="brand" href="<?= e(url()) ?>"><span class="brand-mark">P</span><span class="brand-text">park<b>wise</b></span></a>
      <p>Live parking availability, reservations and gate management for parking businesses in Zamboanga City.</p>
      <p class="site-footer-place"><?= icon('pin', 15) ?>Zamboanga City, Philippines</p>
    </div>
    <nav aria-label="Drivers"><h2>Drivers</h2>
      <a href="<?= e(url('find')) ?>">Find Parking</a>
      <a href="<?= e(url('receipt/find')) ?>">Find My Receipt</a>
      <?php if (!$me): ?><a href="<?= e(url('signup')) ?>">Create an Account</a><a href="<?= e(url('login')) ?>">Sign In</a><?php endif; ?>
    </nav>
    <nav aria-label="Business owners"><h2>Business Owners</h2>
      <a href="<?= e(url($me ? 'apply' : 'signup')) ?>">Become an Owner</a>
      <a href="<?= e(url()) ?>#owners">How It Works</a>
      <?php if (!$me): ?><a href="<?= e(url('login')) ?>">Owner Sign In</a><?php endif; ?>
    </nav>
    <nav aria-label="Legal"><h2>Legal</h2>
      <a href="<?= e(url('terms')) ?>">Terms and Conditions</a>
      <a href="<?= e(url('terms')) ?>#privacy">Data Privacy Notice</a>
    </nav>
  </div>
  <div class="site-footer-bottom">
    <span>© <?= date('Y') ?> ParkWise. All rights reserved.</span>
    <span>Space counts are reported by each parking business and can change at any time.</span>
    <span class="site-footer-legal"><a href="<?= e(url('terms')) ?>">Terms</a><a href="<?= e(url('terms')) ?>#privacy">Privacy</a></span>
  </div>
</div></footer>
<?php require __DIR__ . '/foot.php'; ?>
