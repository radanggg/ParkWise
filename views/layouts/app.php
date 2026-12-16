<?php
$me = current_user();
$role = current_role();
$groups = navigation($role);
$otherRoles = array_values(array_diff($me['roles'], [$role]));
// The sidebar is an icon rail that expands while pointed at. On phones the menu button opens it as a drawer.
$pinned = false;
$unread = unread_count(uid());
$bare = !empty($bare); // full-width pages without padding, such as the map on Find Parking
// A guard signed in at the gate by name has the guard terminal only: no profile or account menu.
$gate = gate_lot() ? db_value('SELECT name FROM parking_lots WHERE id = ?', [gate_lot()]) : null;
// Guards work from one screen, the terminal: no sidebar. Their bell checks for new alerts and shows them as pop-ups.
$noNav = $role === 'guard';
require __DIR__ . '/head.php';
?>
<body class="app role-<?= e($role) ?><?= $pinned ? ' nav-pinned' : '' ?><?= $bare ? ' is-bare' : '' ?><?= $noNav ? ' no-sidebar' : '' ?>"<?= $noNav ? ' data-notif-live="' . e(url('notifications/poll')) . '"' : '' ?><?= is_customer() ? ' data-saved-account="' . e(json_encode(favorite_ids(uid()))) . '"' : '' ?>>
<a class="skip" href="#main">Skip to content</a>
<?php if (!$noNav): ?>
<aside class="sidebar" id="sidebar" aria-label="Main menu">
  <div class="sidebar-head">
    <a class="brand" href="<?= e(url(ROLE_HOME[$role])) ?>" title="ParkWise home"><span class="brand-mark">P</span><span class="brand-text">park<b>wise</b></span></a>
  </div>
  <nav class="side-nav" aria-label="Main">
    <?php foreach ($groups as [$heading, $items]): if (!$items) continue; ?>
      <div class="nav-group">
        <p class="nav-heading"><span><?= e($heading) ?></span></p>
        <?php foreach ($items as $it): if (!empty($it['children'])): $sub = 'sub-' . md5(json_encode($it['params'])); ?>
          <div class="nav-tree<?= $it['open'] ? ' is-open' : '' ?>" data-nav-tree>
            <div class="nav-tree-row">
              <a class="nav-link<?= $it['active'] ? ' active' : '' ?>" href="<?= e(url($it['route'], $it['params'])) ?>" title="<?= e($it['label']) ?>">
                <span class="nav-ico"><?= icon($it['icon']) ?></span><span class="nav-label"><?= e($it['label']) ?></span></a>
              <button type="button" class="nav-tree-toggle" data-nav-tree-toggle aria-expanded="<?= $it['open'] ? 'true' : 'false' ?>" aria-controls="<?= $sub ?>" aria-label="<?= e($it['label']) ?> pages"><?= icon('chevron', 15) ?></button>
            </div>
            <div class="nav-sub" id="<?= $sub ?>"><div class="nav-sub-inner">
              <?php foreach ($it['children'] as $c): ?><a class="nav-sublink<?= $c['active'] ? ' active' : '' ?>" href="<?= e(url($c['route'], $c['params'])) ?>" <?= $c['active'] ? 'aria-current="page"' : '' ?>><?= icon($c['icon'], 15) ?><span><?= e($c['label']) ?></span></a><?php endforeach; ?>
            </div></div>
          </div>
        <?php continue; endif; ?>
          <a class="nav-link<?= $it['active'] ? ' active' : '' ?>" href="<?= e(url($it['route'], $it['params'] ?? [])) ?>" title="<?= e($it['label']) ?>" <?= $it['active'] ? 'aria-current="page"' : '' ?>>
            <span class="nav-ico"><?= icon($it['icon']) ?></span><span class="nav-label"><?= e($it['label']) ?></span>
            <?php if (!empty($it['badge'])): ?><span class="nav-badge" aria-label="<?= (int)$it['badge'] ?> new"><?= $it['badge'] > 99 ? '99+' : (int)$it['badge'] ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </nav>
</aside>
<div class="scrim" data-toggle-nav></div>
<?php endif; ?>
<div class="app-main">
  <header class="topbar">
    <?php if (!$noNav): ?><button class="icon-btn nav-toggle" type="button" data-toggle-nav aria-controls="sidebar" aria-label="Open the menu"><?= icon('menu', 19) ?></button><?php endif; ?>
    <a class="brand brand-compact" href="<?= e(url(ROLE_HOME[$role])) ?>"><span class="brand-mark">P</span><?php if ($noNav): ?><span class="brand-text">park<b>wise</b></span><?php endif; ?></a>
    <span class="spacer"></span>
    <?= partial('notification_menu', ['items' => recent_notifications(uid(), 15), 'unread' => $unread]) ?>
    <details class="menu">
      <summary><?= avatar($me, 'avatar avatar-sm') ?><span class="menu-name"><b><?= e($me['full_name']) ?></b><?php if (count($me['roles']) > 1): ?><small class="menu-mode"><?= e(ROLE_LABELS[$role]) ?> mode</small><?php endif; ?></span><?= icon('chevron', 16) ?></summary>
      <div class="menu-panel">
        <div class="menu-who"><b><?= e($me['full_name']) ?></b><small><?= e($gate ? 'Guard at ' . $gate : ($me['email'] ?? ROLE_LABELS[$role])) ?></small></div><hr>
        <?php if (!$gate): ?><a href="<?= e(url('profile')) ?>"><?= icon('user') ?>View Profile</a><?php endif; ?>
        <?php if ($otherRoles): ?><hr><p class="menu-caption">Using <?= e(ROLE_LABELS[$role]) ?> mode · Switch to</p><?php endif; ?>
        <?php foreach ($otherRoles as $r): ?>
          <form method="post" action="<?= e(url('role/switch')) ?>"><?= csrf_field() ?><input type="hidden" name="role" value="<?= e($r) ?>"><button><?= icon('users') ?><?= e(ROLE_LABELS[$r]) ?> mode</button></form>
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
    <?= $content ?>
  </main>
</div>
<?= partial('flashes') ?>
<?php require __DIR__ . '/foot.php'; ?>
