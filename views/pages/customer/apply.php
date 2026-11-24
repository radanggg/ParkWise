<?= page_header('Become an Owner', 'Submit documents that prove you own the parking business. Your customer account stays as it is.') ?>
<?php if ($isOwner): ?><section class="panel"><?= empty_state('You are already an owner', '', '<a class="btn btn-primary" href="' . e(url('owner/businesses')) . '">My Parking Businesses</a>') ?></section>
<?php else: ?>
<?php if ($app): ?><section class="panel"><div class="panel-head"><h2>Application of <?= e(when($app['created_at'], 'M j, Y')) ?></h2><?= status_badge($app['status']) ?></div>
  <?php if ($app['rejection_reason']): ?><div class="panel-body"><p><b>Reason:</b> <?= e($app['rejection_reason']) ?></p></div><?php endif; ?>
  <ul class="rows"><?php foreach ($docs as $d): ?><li><div class="grow"><b><?= e($d['doc_type']) ?></b><small><?= e($d['file_name']) ?><?= $d['reject_reason'] ? ' · ' . e($d['reject_reason']) : '' ?></small></div><?= status_badge($d['status']) ?><?php if ($d['file_path']): ?><a target="_blank" href="<?= e(url('document', ['id' => $d['id']])) ?>">View</a><?php endif; ?></li><?php endforeach; ?></ul></section><?php endif; ?>
<?php if (!$app || $app['status'] === 'Rejected'): ?><section class="panel"><div class="panel-head"><h2><?= $app ? 'Apply again' : 'Application' ?></h2></div><div class="panel-body">
  <form class="form" method="post" action="<?= e(url('customer/apply/submit')) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
    <div class="form-grid"><?= field('business_name', 'Parking business name', '', ['required' => true, 'attrs' => 'maxlength="150"']) ?><?= field('phone', 'Contact number', $user['phone'], ['type' => 'tel', 'required' => true]) ?></div>
    <?php foreach (DOCUMENT_LABELS as $i => $label): ?><div class="form-grid"><?= field("doc_$i", $label, '', ['type' => 'file', 'required' => true, 'hint' => 'JPG, PNG or PDF, up to 8 MB.', 'attrs' => 'accept=".jpg,.jpeg,.png,.pdf"']) ?><?= field("doc_name_$i", 'Name shown on the document', $label === 'Business Permit' ? '' : $user['full_name'], ['attrs' => 'maxlength="120"']) ?></div><?php endforeach; ?>
    <?= field('password', 'Confirm your password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password"']) ?>
    <div><button class="btn btn-primary">Submit application</button></div>
  </form></div></section><?php endif; ?>
<?php endif; ?>
