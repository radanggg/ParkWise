<form class="form" method="post" action="<?= e(url('profile/password')) ?>"><?= csrf_field() ?>
  <?= field('current_password', 'Current password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password"']) ?>
  <div class="form-grid">
    <?= field('new_password', 'New password', '', ['type' => 'password', 'required' => true, 'hint' => 'At least 8 characters with a letter and a number.', 'attrs' => 'autocomplete="new-password" minlength="8"']) ?>
    <?= field('confirm_password', 'Confirm new password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password"']) ?>
  </div>
  <div class="form-actions"><button class="btn btn-primary">Change password</button></div>
</form>
