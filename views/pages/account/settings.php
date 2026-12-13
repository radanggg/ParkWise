<?php
/**
 * Settings for every account: contact details, password, notifications and (customers) the valid ID. The name is shown but
 * locked: it has to match the verified ID. Tabs are links (?tab=), so each form returns to its own section.
 * @var array $user, $tabs, $categories, $optOuts; string $tab
 */
$tabIcons = ['account' => 'user', 'security' => 'lock', 'notifications' => 'bell', 'identity' => 'verified'];
$tabNotes = ['account' => 'Name, email and contact number', 'security' => 'Change your password', 'notifications' => 'What ParkWise tells you about', 'identity' => "Valid ID and driver's license"];
$isCustomer = in_array('customer', $user['roles'], true);
?>
<?= page_header('Settings', 'Manage your contact details, password and notifications.') ?>
<div class="settings">
  <nav class="settings-nav" aria-label="Settings sections">
    <?php foreach ($tabs as $k => $label): ?>
      <a href="<?= e(url('settings', $k === 'account' ? [] : ['tab' => $k])) ?>" <?= $tab === $k ? 'class="active" aria-current="page"' : '' ?>>
        <span class="settings-nav-ico"><?= icon($tabIcons[$k], 18) ?></span><span><b><?= e($label) ?></b><small><?= e($tabNotes[$k]) ?></small></span>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="settings-body">
  <?php if ($tab === 'account'): ?>
    <section class="panel">
      <div class="panel-head"><div><h2>Account Details</h2><p class="muted small">Your email and contact number can be changed at any time.</p></div></div>
      <div class="panel-body">
        <form class="form" method="post" action="<?= e(url('profile/save')) ?>"><?= csrf_field() ?>
          <div class="locked-name">
            <p class="locked-label"><?= icon('lock', 15) ?>Full Name</p>
            <div class="locked-fields">
              <div><small>First Name</small><b><?= e($user['first_name']) ?></b></div>
              <div><small>Middle Name</small><b><?= e((string)$user['middle_name'] ?: '—') ?></b></div>
              <div><small>Last Name</small><b><?= e($user['last_name']) ?></b></div>
            </div>
            <p class="muted small"><?= $isCustomer
              ? 'Your name has to match your verified ID, so it cannot be changed.'
              : 'Your name is tied to your verified identity, so it cannot be changed.' ?></p>
          </div>
          <div class="form-grid">
            <?= field('email', 'Email Address', $user['email'], ['type' => 'email', 'required' => true, 'attrs' => 'autocomplete="email" maxlength="160"']) ?>
            <?= field('phone', 'Contact Number', $user['phone'], $isCustomer ? ['type' => 'tel', 'required' => true, 'attrs' => 'autocomplete="tel"'] : ['type' => 'tel', 'optional' => true, 'attrs' => 'autocomplete="tel"']) ?>
          </div>
          <?= field('email_password', 'Current Password', '', ['type' => 'password', 'hint' => 'Needed only when you change your email address.', 'attrs' => 'autocomplete="current-password"']) ?>
          <div class="form-actions"><button class="btn btn-primary">Save Changes</button></div>
        </form>
      </div>
    </section>
  <?php elseif ($tab === 'security'): ?>
    <section class="panel">
      <div class="panel-head"><div><h2>Password</h2><p class="muted small">Use at least 8 characters with a letter and a number.</p></div></div>
      <div class="panel-body"><?= partial('password_form') ?></div>
    </section>
  <?php elseif ($tab === 'notifications'): ?>
    <section class="panel">
      <div class="panel-head"><div><h2>Notifications</h2><p class="muted small">Choose what appears in the bell menu.</p></div></div>
      <div class="panel-body">
        <form class="form" method="post" action="<?= e(url('profile/notifications')) ?>"><?= csrf_field() ?>
          <div class="toggle-list"><?php foreach ($categories as $k => $l): ?><label class="switch"><input type="checkbox" name="enabled[]" value="<?= e($k) ?>" <?= in_array($k, $optOuts, true) ? '' : 'checked' ?>><span class="switch-track" aria-hidden="true"></span><span><?= e($l) ?></span></label><?php endforeach; ?></div>
          <div class="form-actions"><button class="btn btn-primary">Save Preferences</button></div>
        </form>
      </div>
    </section>
  <?php else: ?>
    <?= partial('identity_panel', ['user' => $user]) ?>
  <?php endif; ?>
  </div>
</div>
