<?php require __DIR__ . '/head.php'; $me = current_user(); $isLanding = !empty($landing); $isMap = !empty($mapPage); // the guest Find Parking map fills the width ?>
<body class="public<?= $isLanding ? ' landing' : '' ?><?= $isMap ? ' map-page' : '' ?>"<?= is_customer() ? ' data-saved-account="' . e(json_encode(favorite_ids(uid()))) . '"' : '' ?>>
<a class="skip" href="#main">Skip to content</a>
<header class="public-header"<?= $isLanding ? ' data-landing-header' : '' ?>><div class="wrap">
  <a class="brand" href="<?= e(url()) ?>"><span class="brand-mark">P</span><span class="brand-text">park<b>wise</b></span></a>
  <?php if ($isMap): ?><nav class="public-links" aria-label="Guest"><a class="is-on" href="<?= e(url('find')) ?>" aria-current="page">Find Parking</a><a href="<?= e(url('receipt/find')) ?>">Find My Receipt</a></nav><?php endif; ?>
  <nav aria-label="Account">
    <?php if ($me): ?>
      <span class="nav-who"><?= avatar($me, 'avatar avatar-sm') ?><span><b><?= e($me['first_name']) ?></b><small><?= e(ROLE_LABELS[current_role()]) ?></small></span></span>
      <a class="btn btn-primary btn-sm" href="<?= e(url(ROLE_HOME[current_role()])) ?>">Open Dashboard</a>
    <?php else: ?>
      <a class="nav-signin" href="<?= e(url('login')) ?>">Sign In</a>
      <a class="btn btn-primary btn-sm" href="<?= e(url('signup')) ?>">Sign Up</a>
    <?php endif; ?>
  </nav>
</div></header>
<main id="main" class="<?= $isLanding ? 'landing-main' : ($isMap ? 'map-main' : 'wrap') ?>">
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
<?= partial('flashes') ?>
<?php require __DIR__ . '/foot.php'; ?>
