<section class="profile-hero">
  <span class="avatar avatar-xl"><?= e(initials($user['full_name'])) ?></span>
  <div class="grow">
    <h1><?= e($user['full_name']) ?></h1>
    <p><?= e($user['email']) ?><?= $user['phone'] ? ' · ' . e($user['phone']) : '' ?></p>
    <div class="chips-inline"><?php foreach ($user['roles'] as $r): ?><?= badge(ROLE_LABELS[$r], 'blue') ?><?php endforeach; ?><?= status_badge($user['status']) ?></div>
  </div>
  <dl class="profile-facts"><div><dt>Member since</dt><dd><?= e(when($user['created_at'], 'M Y')) ?></dd></div><div><dt>Last login</dt><dd><?= e(when($user['last_login_at'], 'M j, g:i A')) ?></dd></div></dl>
</section>
<div class="columns columns-even">
  <section class="panel"><div class="panel-head"><div><h2>Personal information</h2><p class="muted small">Shown to guards on receipts and to the administrator.</p></div></div><div class="panel-body">
    <form class="form" method="post" action="<?= e(url('profile/save')) ?>"><?= csrf_field() ?>
      <?= field('full_name', 'Full name', $user['full_name'], ['required' => true]) ?>
      <div class="form-grid">
        <?= field('email', 'Email address', $user['email'], ['type' => 'email', 'required' => true]) ?>
        <?= field('phone', 'Contact number', $user['phone'], ['type' => 'tel', 'optional' => true]) ?>
      </div>
      <?= field('email_password', 'Current password', '', ['type' => 'password', 'hint' => 'Needed only when you change your email.', 'attrs' => 'autocomplete="current-password"']) ?>
      <div class="form-actions"><button class="btn btn-primary">Save changes</button></div>
    </form></div></section>
  <div>
    <section class="panel"><div class="panel-head"><div><h2>Password</h2><p class="muted small">Changing it signs out your other devices.</p></div></div><div class="panel-body"><?= partial('password_form') ?></div></section>
    <?php if ($categories): ?><section class="panel"><div class="panel-head"><div><h2>Notifications</h2><p class="muted small">Account and approval notices are always sent.</p></div></div><div class="panel-body">
      <form class="form" method="post" action="<?= e(url('profile/notifications')) ?>"><?= csrf_field() ?>
        <div class="toggle-list"><?php foreach ($categories as $k => $l): ?><label class="switch"><input type="checkbox" name="enabled[]" value="<?= e($k) ?>" <?= in_array($k, $optOuts, true) ? '' : 'checked' ?>><span class="switch-track" aria-hidden="true"></span><span><?= e($l) ?></span></label><?php endforeach; ?></div>
        <div class="form-actions"><button class="btn btn-primary">Save preferences</button></div>
      </form></div></section><?php endif; ?>
  </div>
</div>
