<?php
/**
 * View Profile, opened from the account menu: the account as others know it, read only. Changes are made in Settings.
 * @var array $user, $figures [label, value, icon]
 */
$isCustomer = in_array('customer', $user['roles'], true);
$idState = ['verified' => ['Verified', 'green'], 'pending' => ['Waiting for check', 'amber'], 'rejected' => ['Upload again', 'red'], 'none' => ['Not added', 'grey']][$user['id_status']] ?? ['Not added', 'grey'];
?>
<section class="profile-hero">
  <span class="avatar avatar-xl"><?= e(initials($user['full_name'])) ?></span>
  <div class="grow">
    <h1><?= e($user['full_name']) ?><?php if ($user['id_status'] === 'verified'): ?> <span class="profile-verified" title="Name checked against a valid ID"><?= icon('verified', 18) ?></span><?php endif; ?></h1>
    <p><?= e((string)$user['email']) ?></p>
    <div class="chips-inline"><?php foreach ($user['roles'] as $r): ?><?= badge(ROLE_LABELS[$r], 'blue') ?><?php endforeach; ?><?= status_badge($user['status']) ?></div>
  </div>
  <dl class="profile-facts"><div><dt>Member Since</dt><dd><?= e(when($user['created_at'], 'M Y')) ?></dd></div><div><dt>Last Login</dt><dd><?= e(when($user['last_login_at'], 'M j, g:i A')) ?></dd></div></dl>
</section>

<?php if ($figures): ?>
<div class="profile-figures">
  <?php foreach ($figures as [$label, $value, $ico]): ?>
    <div class="profile-figure"><span class="tile-icon tile-icon-sm"><?= icon($ico, 17) ?></span><div><b><?= (int)$value ?></b><small><?= e($label) ?></small></div></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="columns columns-even">
  <section class="panel">
    <div class="panel-head"><h2>Personal Information</h2></div>
    <dl class="detail-list">
      <div><dt><?= icon('user', 16) ?>Full Name</dt><dd><?= e($user['full_name']) ?></dd></div>
      <div><dt><?= icon('mail', 16) ?>Email Address</dt><dd><?= e((string)$user['email'] ?: '—') ?></dd></div>
      <div><dt><?= icon('phone', 16) ?>Contact Number</dt><dd><?= e((string)$user['phone'] ?: '—') ?></dd></div>
      <div><dt><?= icon('calendar', 16) ?>Member Since</dt><dd><?= e(when($user['created_at'], 'F j, Y')) ?></dd></div>
    </dl>
  </section>
  <section class="panel">
    <div class="panel-head"><h2>Account</h2></div>
    <dl class="detail-list">
      <div><dt><?= icon('users', 16) ?>Account Type</dt><dd><?= e(implode(', ', array_map(static fn($r) => ROLE_LABELS[$r], $user['roles']))) ?></dd></div>
      <div><dt><?= icon('shield', 16) ?>Status</dt><dd><?= status_badge($user['status']) ?></dd></div>
      <?php if ($isCustomer): ?>
      <div><dt><?= icon('verified', 16) ?>Valid ID</dt><dd><?= badge($idState[0], $idState[1]) ?><?= $user['id_type'] ? ' <span class="muted small">' . e($user['id_type']) . '</span>' : '' ?></dd></div>
      <?php endif; ?>
      <div><dt><?= icon('clock', 16) ?>Last Login</dt><dd><?= e(when($user['last_login_at'], 'M j, Y g:i A')) ?></dd></div>
    </dl>
  </section>
</div>
