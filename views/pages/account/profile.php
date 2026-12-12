<section class="profile-hero">
  <span class="avatar avatar-xl"><?= e(initials($user['full_name'])) ?></span>
  <div class="grow">
    <h1><?= e($user['full_name']) ?></h1>
    <p><?= e($user['email']) ?><?= $user['phone'] ? ' · ' . e($user['phone']) : '' ?></p>
    <div class="chips-inline"><?php foreach ($user['roles'] as $r): ?><?= badge(ROLE_LABELS[$r], 'blue') ?><?php endforeach; ?><?= status_badge($user['status']) ?></div>
  </div>
  <dl class="profile-facts"><div><dt>Member Since</dt><dd><?= e(when($user['created_at'], 'M Y')) ?></dd></div><div><dt>Last Login</dt><dd><?= e(when($user['last_login_at'], 'M j, g:i A')) ?></dd></div></dl>
</section>
<div class="columns columns-even">
  <section class="panel"><div class="panel-head"><h2>Personal Information</h2></div><div class="panel-body">
    <form class="form" method="post" action="<?= e(url('profile/save')) ?>"><?= csrf_field() ?>
      <?= partial('name_fields', ['values' => ['first' => $user['first_name'], 'middle' => $user['middle_name'], 'last' => $user['last_name']]]) ?>
      <div class="form-grid">
        <?= field('email', 'Email Address', $user['email'], ['type' => 'email', 'required' => true]) ?>
        <?= field('phone', 'Contact Number', $user['phone'], in_array('customer', $user['roles'], true) ? ['type' => 'tel', 'required' => true] : ['type' => 'tel', 'optional' => true]) ?>
      </div>
      <?= field('email_password', 'Current Password', '', ['type' => 'password', 'hint' => 'Required to change your email address.', 'attrs' => 'autocomplete="current-password"']) ?>
      <div class="form-actions"><button class="btn btn-primary">Save Changes</button></div>
    </form></div></section>
  <div>
    <section class="panel"><div class="panel-head"><h2>Password</h2></div><div class="panel-body"><?= partial('password_form') ?></div></section>
    <?php if ($categories): ?><section class="panel"><div class="panel-head"><h2>Notification Preferences</h2></div><div class="panel-body">
      <form class="form" method="post" action="<?= e(url('profile/notifications')) ?>"><?= csrf_field() ?>
        <div class="toggle-list"><?php foreach ($categories as $k => $l): ?><label class="switch"><input type="checkbox" name="enabled[]" value="<?= e($k) ?>" <?= in_array($k, $optOuts, true) ? '' : 'checked' ?>><span class="switch-track" aria-hidden="true"></span><span><?= e($l) ?></span></label><?php endforeach; ?></div>
        <div class="form-actions"><button class="btn btn-primary">Save Preferences</button></div>
      </form></div></section><?php endif; ?>
  </div>
</div>
<?php if (in_array('customer', $user['roles'], true)): ?><?= partial('identity_panel', ['user' => $user]) ?><?php endif; ?>
