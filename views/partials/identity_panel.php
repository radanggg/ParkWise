<?php
/** A customer's valid ID and driver's license in Settings: status, files, and a form to replace them. With $bare, only the body (for the Settings accordion). @var array $user; bool $bare */
$bare = !empty($bare);
$tone = ['verified' => 'green', 'pending' => 'amber', 'rejected' => 'red', 'none' => 'grey'][$user['id_status']] ?? 'grey';
$label = ['verified' => 'Verified', 'pending' => 'Waiting for check', 'rejected' => 'Upload again', 'none' => 'Not added'][$user['id_status']] ?? '';
?>
<?php if (!$bare): ?><section class="panel" id="identity">
  <div class="panel-head"><div><h2>Identity</h2><p class="muted small">Your valid ID and driver's license. Only you and the ParkWise administrator can see them.</p></div><?= badge($label, $tone) ?></div>
  <div class="panel-body"><?php endif; ?>
    <?php if ($user['id_status'] === 'rejected' && $user['id_note']): ?><div class="alert alert-red"><span><b>Not accepted:</b> <?= e($user['id_note']) ?> Upload a new photo below.</span></div><?php endif; ?>
    <?php if ($user['id_file'] || $user['license_file']): ?>
      <ul class="identity-files">
        <?php if ($user['id_file']): ?><li><?= icon('user', 16) ?><span><b><?= e($user['id_type'] ?: 'Valid ID') ?></b><a target="_blank" href="<?= e(url('document', ['kind' => 'identity', 'which' => 'id', 'id' => $user['id']])) ?>">View file</a></span></li><?php endif; ?>
        <?php if ($user['license_file']): ?><li><?= icon('car', 16) ?><span><b>Driver's License <?= e($user['license_no']) ?></b><a target="_blank" href="<?= e(url('document', ['kind' => 'identity', 'which' => 'license', 'id' => $user['id']])) ?>">View file</a></span></li><?php endif; ?>
      </ul>
    <?php endif; ?>
    <form class="form" method="post" action="<?= e(url('profile/identity')) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
      <div class="form-grid">
        <?= field('id_type', 'Valid ID', $user['id_type'], ['required' => true, 'options' => ['' => 'Choose the ID type'] + array_combine(ID_TYPES, ID_TYPES)]) ?>
        <?= field('license_no', "Driver's License Number", $user['license_no'], ['required' => true, 'attrs' => 'maxlength="20" placeholder="N01-23-456789" autocapitalize="characters"']) ?>
        <?= field('id_file', $user['id_file'] ? 'Replace ID Photo' : 'Photo of the ID', '', ['type' => 'file', 'required' => !$user['id_file'], 'optional' => (bool)$user['id_file'], 'attrs' => 'accept=".jpg,.jpeg,.png,.pdf"']) ?>
        <?= field('license_file', $user['license_file'] ? 'Replace License Photo' : "Photo of the Driver's License", '', ['type' => 'file', 'required' => !$user['license_file'], 'optional' => (bool)$user['license_file'], 'attrs' => 'accept=".jpg,.jpeg,.png,.pdf"']) ?>
      </div>
      <div class="form-actions"><button class="btn btn-primary">Save Identity</button></div>
    </form>
<?php if (!$bare): ?>  </div>
</section><?php endif; ?>
