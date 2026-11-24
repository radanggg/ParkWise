<?= page_header('My Profile') ?>
<div class="columns columns-even">
  <div>
    <section class="panel"><div class="panel-head"><h2>Personal information</h2></div><div class="panel-body">
      <form class="form" method="post" action="<?= e(url('profile/save')) ?>"><?= csrf_field() ?>
        <?= field('full_name', 'Full name', $user['full_name'], ['required' => true]) ?>
        <?= field('email', 'Email address', $user['email'], ['type' => 'email', 'required' => true]) ?>
        <?= field('email_password', 'Current password', '', ['type' => 'password', 'hint' => 'Needed only when changing your email.', 'attrs' => 'autocomplete="current-password"']) ?>
        <?= field('phone', 'Contact number', $user['phone'], ['type' => 'tel', 'optional' => true]) ?>
        <div><button class="btn btn-primary">Save changes</button></div>
      </form></div></section>
  </div>
  <div>
    <section class="panel"><div class="panel-head"><h2>Account</h2><?= status_badge($user['status']) ?></div><div class="panel-body"><dl class="info">
      <div><dt>Account type</dt><dd><?= e(implode(', ', array_map(static fn($r) => ROLE_LABELS[$r], $user['roles']))) ?></dd></div>
      <div><dt>Member since</dt><dd><?= e(when($user['created_at'], 'M j, Y')) ?></dd></div></dl></div></section>
    <section class="panel"><div class="panel-head"><h2>Change password</h2></div><div class="panel-body"><?= partial('password_form') ?></div></section>
    <?php if ($categories): ?><section class="panel"><div class="panel-head"><h2>Notifications</h2></div><div class="panel-body">
      <form class="form" method="post" action="<?= e(url('profile/notifications')) ?>"><?= csrf_field() ?>
        <div><?php foreach ($categories as $k => $l): ?><label class="check"><input type="checkbox" name="enabled[]" value="<?= e($k) ?>" <?= in_array($k, $optOuts, true) ? '' : 'checked' ?>><?= e($l) ?></label><?php endforeach; ?></div>
        <p class="hint">Account and approval notices are always sent.</p>
        <div><button class="btn btn-primary">Save preferences</button></div>
      </form></div></section><?php endif; ?>
  </div>
</div>
