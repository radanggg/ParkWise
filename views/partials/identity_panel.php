<?php
/** A customer's driver's license (their valid ID) in Settings: status, files, and a form to replace them. With $bare, only the body (for the Settings accordion). @var array $user; bool $bare */
$bare = !empty($bare);
$tone = ['verified' => 'green', 'pending' => 'amber', 'rejected' => 'red', 'none' => 'grey'][$user['id_status']] ?? 'grey';
$label = ['verified' => 'Verified', 'pending' => 'Waiting for check', 'rejected' => 'Upload again', 'none' => 'Not added'][$user['id_status']] ?? '';
?>
<?php if (!$bare): ?><section class="panel" id="identity">
  <div class="panel-head"><div><h2>Identity</h2><p class="muted small">Your driver's license, which is your valid ID. Only you and the ParkWise administrator can see them.</p></div><?= badge($label, $tone) ?></div>
  <div class="panel-body"><?php endif; ?>
    <?php if ($user['id_status'] === 'rejected' && $user['id_note']): ?><div class="alert alert-red"><span><b>Not accepted:</b> <?= e($user['id_note']) ?> Take new photos below.</span></div><?php endif; ?>
    <?php if ($user['license_file']): ?>
      <ul class="identity-files">
        <li><?= icon('car', 16) ?><span><b>Driver's License <?= e($user['license_no']) ?></b><?= partial('identity_links', ['u' => $user, 'keys' => ['license', 'license_back']]) ?></span></li>
      </ul>
    <?php endif; ?>
    <form class="form" method="post" action="<?= e(url('profile/identity')) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
      <?= field('license_no', "Driver's License Number", $user['license_no'], ['required' => true, 'attrs' => 'maxlength="20" placeholder="N01-23-456789" autocapitalize="characters"']) ?>
      <?= partial('id_capture', ['user' => $user]) ?>
      <div class="form-actions"><button class="btn btn-primary">Save Identity</button></div>
    </form>
<?php if (!$bare): ?>  </div>
</section><?php endif; ?>
