<form class="form" method="post" action="<?= e(url('profile/password')) ?>"><?= csrf_field() ?>
  <?= field('current_password', 'Current Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password"']) ?>
  <div class="form-grid">
    <?= field('new_password', 'New Password', '', ['type' => 'password', 'required' => true, 'hint' => 'Minimum 8 characters, including a letter and a number.', 'attrs' => 'autocomplete="new-password" minlength="8"']) ?>
    <?= field('confirm_password', 'Confirm New Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password"']) ?>
  </div>
  <div class="form-actions"><button class="btn btn-primary">Update Password</button></div>
</form>
