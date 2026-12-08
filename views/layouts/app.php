<?php
$me = current_user();
$role = current_role();
$groups = navigation($role);
$otherRoles = array_values(array_diff($me['roles'], [$role]));
// The sidebar is an icon rail that expands while pointed at. Pinned open is remembered in a cookie so the page renders without a flash.
$pinned = ($_COOKIE['pw_sidebar'] ?? '') === 'pinned';
$unread = unread_count(uid());
$bare = !empty($bare); // full-width pages without padding, such as the map on Find Parking
// A guard signed in at the gate by name has the guard terminal only: no profile or account menu.
$gate = gate_lot() ? db_value('SELECT name FROM parking_lots WHERE id = ?', [gate_lot()]) : null;
require __DIR__ . '/head.php';
?>
<body class="app role-<?= e($role) ?><?= $pinned ? ' nav-pinned' : '' ?><?= $bare ? ' is-bare' : '' ?>"<?= is_customer() ? ' data-saved-account="' . e(json_encode(favorite_ids(uid()))) . '"' : '' ?>>
<a class="skip" href="#main">Skip to content</a>
<aside class="sidebar" id="sidebar" aria-label="Main menu">
  <div class="sidebar-head">
    <a class="brand" href="<?= e(url(ROLE_HOME[$role])) ?>" title="ParkWise home"><span class="brand-mark">P</span><span class="brand-text">park<b>wise</b></span></a>
  </div>
  <nav class="side-nav" aria-label="Main">
    <?php foreach ($groups as [$heading, $items]): if (!$items) continue; ?>
      <div class="nav-group">
        <p class="nav-heading"><span><?= e($heading) ?></span></p>
        <?php foreach ($items as $it): ?>
          <a class="nav-link<?= $it['active'] ? ' active' : '' ?>" href="<?= e(url($it['route'], $it['params'] ?? [])) ?>" title="<?= e($it['label']) ?>" <?= $it['active'] ? 'aria-current="page"' : '' ?>>
            <span class="nav-ico"><?= icon($it['icon']) ?></span><span class="nav-label"><?= e($it['label']) ?></span>
            <?php if (!empty($it['badge'])): ?><span class="nav-badge" aria-label="<?= (int)$it['badge'] ?> new"><?= $it['badge'] > 99 ? '99+' : (int)$it['badge'] ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-foot">
    <a class="side-profile" href="<?= e(url($gate ? 'guard/dashboard' : 'profile')) ?>" title="<?= $gate ? 'Guard terminal' : 'My profile' ?>"><span class="avatar"><?= e(initials($me['full_name'])) ?></span><span class="nav-label"><b><?= e($me['full_name']) ?></b><small><?= e($gate ? 'Guard at ' . $gate : ROLE_LABELS[$role]) ?></small></span></a>
    <?= logout_form('side-logout', '<span class="nav-ico">' . icon('out') . '</span><span class="nav-label">Sign Out</span>') ?>
  </div>
</aside>
<div class="scrim" data-toggle-nav></div>
<div class="app-main">
  <header class="topbar">
    <button class="icon-btn nav-toggle" type="button" data-toggle-nav aria-controls="sidebar" aria-pressed="<?= $pinned ? 'true' : 'false' ?>" aria-label="Keep the menu open" title="Keep the menu open"><?= icon('sidebar', 19) ?></button>
    <a class="brand brand-compact" href="<?= e(url(ROLE_HOME[$role])) ?>"><span class="brand-mark">P</span><span class="brand-text">park<b>wise</b></span></a>
    <div class="crumbs"><span><?= e(ROLE_LABELS[$role]) ?></span><b>/</b><strong><?= e($title) ?></strong></div>
    <span class="spacer"></span>
    <?= partial('notification_menu', ['items' => recent_notifications(uid(), 15), 'unread' => $unread]) ?>
    <details class="menu">
      <summary><span class="avatar avatar-sm"><?= e(initials($me['full_name'])) ?></span><span class="menu-name"><b><?= e($me['full_name']) ?></b><small><?= e(ROLE_LABELS[$role]) ?></small></span><?= icon('chevron', 16) ?></summary>
      <div class="menu-panel">
        <div class="menu-who"><b><?= e($me['full_name']) ?></b><small><?= e($gate ? 'Guard at ' . $gate : ($me['email'] ?? ROLE_LABELS[$role])) ?></small></div><hr>
        <?php if (!$gate): ?><a href="<?= e(url('profile')) ?>"><?= icon('user') ?>My Profile</a><?php endif; ?>
        <?php if ($otherRoles): ?><hr><p class="menu-caption">Switch Account</p><?php endif; ?>
        <?php foreach ($otherRoles as $r): ?>
          <form method="post" action="<?= e(url('role/switch')) ?>"><?= csrf_field() ?><input type="hidden" name="role" value="<?= e($r) ?>"><button><?= icon('users') ?><?= e(ROLE_LABELS[$r]) ?></button></form>
        <?php endforeach; ?>
        <hr>
        <?= logout_form('danger', icon('out') . 'Sign Out') ?>
      </div>
    </details>
  </header>
  <main id="main"<?= $bare ? ' class="main-bare"' : '' ?>>
    <?php if ($me['status'] === 'Warned'): ?>
      <div class="alert alert-amber"><span><b>Account warning:</b> <?= e($me['status_reason'] ?: 'Contact the administrator.') ?></span></div>
    <?php endif; ?>
    <?php if ($bare): ?><div class="flash-float"><?= partial('flashes') ?></div><?php else: ?><?= partial('flashes') ?><?php endif; ?>
    <?= $content ?>
  </main>
</div>
<?php require __DIR__ . '/foot.php'; ?>
