<?php
$me = current_user();
$role = current_role();
$unread = unread_count(uid());
$active = nav_parent(CURRENT_ROUTE);
$otherRoles = array_values(array_diff($me['roles'], [$role]));
require __DIR__ . '/head.php';
?>
<body class="app role-<?= e($role) ?>">
<a class="skip" href="#main">Skip to content</a>
<aside class="sidebar" id="sidebar">
  <a class="brand" href="<?= e(url(ROLE_HOME[$role])) ?>"><span class="brand-mark">P</span>park<b>wise</b></a>
  <nav aria-label="Main">
    <?php foreach (navigation($role) as [$r, $label, $ico]): ?>
      <a href="<?= e(url($r)) ?>" <?= $active === $r ? 'class="active" aria-current="page"' : '' ?>><?= icon($ico) ?><?= e($label) ?></a>
    <?php endforeach; ?>
    <?php if ($role === 'customer' && !in_array('owner', $me['roles'], true)): ?>
      <a href="<?= e(url('customer/apply')) ?>" <?= $active === 'customer/apply' ? 'class="active" aria-current="page"' : '' ?>><?= icon('building') ?>Become an Owner</a>
    <?php endif; ?>
  </nav>
  <form method="post" action="<?= e(url('logout')) ?>" class="sidebar-foot"><?= csrf_field() ?><button><?= icon('out') ?>Log out</button></form>
</aside>
<div class="scrim" data-toggle-nav></div>
<div class="app-main">
  <header class="topbar">
    <button class="icon-btn nav-toggle" type="button" data-toggle-nav aria-controls="sidebar" aria-label="Open menu"><?= icon('menu', 22) ?></button>
    <a class="brand brand-compact" href="<?= e(url(ROLE_HOME[$role])) ?>"><span class="brand-mark">P</span>park<b>wise</b></a>
    <span class="spacer"></span>
    <a class="icon-btn" href="<?= e(url('notifications')) ?>" aria-label="Notifications<?= $unread ? ", $unread unread" : '' ?>"><?= icon('bell', 20) ?><?php if ($unread): ?><i class="dot"><?= $unread > 99 ? '99+' : $unread ?></i><?php endif; ?></a>
    <details class="menu">
      <summary><span class="avatar"><?= e(initials($me['full_name'])) ?></span><span class="menu-name"><b><?= e($me['full_name']) ?></b><small><?= e(ROLE_LABELS[$role]) ?></small></span><?= icon('chevron', 16) ?></summary>
      <div class="menu-panel">
        <a href="<?= e(url('profile')) ?>"><?= icon('user') ?>My profile</a>
        <?php foreach ($otherRoles as $r): ?>
          <form method="post" action="<?= e(url('role/switch')) ?>"><?= csrf_field() ?><input type="hidden" name="role" value="<?= e($r) ?>"><button><?= icon('users') ?>Switch to <?= e(ROLE_LABELS[$r]) ?></button></form>
        <?php endforeach; ?>
        <form method="post" action="<?= e(url('logout')) ?>"><?= csrf_field() ?><button><?= icon('out') ?>Log out</button></form>
      </div>
    </details>
  </header>
  <main id="main">
    <?php if ($me['status'] === 'Warned'): ?>
      <div class="alert alert-amber"><span><b>Account warning:</b> <?= e($me['status_reason'] ?: 'Contact the administrator.') ?></span></div>
    <?php endif; ?>
    <?= partial('flashes') ?>
    <?= $content ?>
  </main>
</div>
<?php require __DIR__ . '/foot.php'; ?>
