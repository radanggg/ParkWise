<?php require __DIR__ . '/head.php'; $me = current_user(); $isLanding = !empty($landing); ?>
<body class="public<?= $isLanding ? ' landing' : '' ?>"<?= is_customer() ? ' data-saved-account="' . e(json_encode(favorite_ids(uid()))) . '"' : '' ?>>
<a class="skip" href="#main">Skip to content</a>
<header class="public-header"><div class="wrap">
  <a class="brand" href="<?= e(url()) ?>"><span class="brand-mark">P</span><span class="brand-text">park<b>wise</b></span></a>
  <nav aria-label="Main">
    <a class="hide-sm" href="<?= e(url('find')) ?>">Find Parking</a>
    <?php if ($isLanding): ?><a class="hide-md" href="#how-it-works">How it works</a><?php endif; ?>
    <?php if ($me): ?>
      <a class="btn btn-primary btn-sm" href="<?= e(url(ROLE_HOME[current_role()])) ?>">Open Dashboard</a>
    <?php else: ?>
      <a href="<?= e(url('login')) ?>">Sign In</a>
      <a class="hide-sm" href="<?= e(url('signup')) ?>">Sign Up</a>
      <a class="btn btn-primary btn-sm" href="<?= e(url('register')) ?>">List Your Parking</a>
    <?php endif; ?>
  </nav>
</div></header>
<main id="main" class="<?= $isLanding ? 'landing-main' : 'wrap' ?>">
  <?php if ($isLanding): ?><div class="wrap flash-wrap"><?= partial('flashes') ?></div><?php else: ?><?= partial('flashes') ?><?php endif; ?>
  <?= $content ?>
</main>
<footer class="public-footer"><div class="wrap">
  <a class="brand" href="<?= e(url()) ?>"><span class="brand-mark">P</span><span class="brand-text">park<b>wise</b></span></a>
  <span>Walk-in parking, organized. For drivers, parking owners and guards.</span>
  <span class="footer-links"><a href="<?= e(url('receipt/find')) ?>">Find My Receipt</a><?php if (!$me): ?><a href="<?= e(url('signup')) ?>">Create a driver account</a><?php endif; ?><a href="<?= e(url('register')) ?>">Register your parking business</a></span>
</div></footer>
<?php require __DIR__ . '/foot.php'; ?>
