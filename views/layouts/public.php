<?php require __DIR__ . '/head.php'; $me = current_user(); ?>
<body class="public">
<a class="skip" href="#main">Skip to content</a>
<header class="public-header"><div class="wrap">
  <a class="brand" href="<?= e(url()) ?>"><span class="brand-mark">P</span>park<b>wise</b></a>
  <nav aria-label="Main">
    <a href="<?= e(url('find')) ?>">Find Parking</a>
    <?php if ($me): ?>
      <a class="btn btn-primary btn-sm" href="<?= e(url(ROLE_HOME[current_role()])) ?>">Open dashboard</a>
    <?php else: ?>
      <a href="<?= e(url('login')) ?>">Log in</a>
      <a class="btn btn-primary btn-sm" href="<?= e(url('register')) ?>">Create account</a>
    <?php endif; ?>
  </nav>
</div></header>
<main id="main" class="wrap">
  <?= partial('flashes') ?>
  <?= $content ?>
</main>
<footer class="public-footer"><div class="wrap"><span>ParkWise · Walk-in parking, organized.</span><a href="<?= e(url('register', ['intent' => 'owner'])) ?>">Register your parking business</a></div></footer>
<?php require __DIR__ . '/foot.php'; ?>
