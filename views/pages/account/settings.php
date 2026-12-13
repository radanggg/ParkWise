<?php
/**
 * Settings for every account, as expandable sections under a profile banner: personal information (the name is shown but
 * locked, because it has to match the verified ID), password, notifications, identity (customers) and account roles.
 * ?tab= opens a section, so each form returns to its own section. The search box and Expand All work in app.js.
 * @var array $user, $tabs, $categories, $optOuts; ?array $nameRequest; string $tab
 */
$isCustomer = in_array('customer', $user['roles'], true);
$roles = array_values(array_filter($user['roles'], static fn($r) => isset(ROLE_LABELS[$r])));
$enabled = count(array_diff(array_keys($categories), $optOuts));
$idLabel = ['verified' => 'Verified', 'pending' => 'Waiting for the administrator', 'rejected' => 'Not accepted, upload again', 'none' => 'Not added yet'][$user['id_status']] ?? '';
$idTone = ['verified' => 'green', 'pending' => 'amber', 'rejected' => 'red'][$user['id_status']] ?? 'grey';
$hasErrors = static fn(array $names) => (bool)array_filter($names, static fn($n) => form_error($n) !== null);
$open = static fn(string $k) => $tab === $k;
$canRename = can_request_name_change($user);
$pendingName = $nameRequest && $nameRequest['status'] === 'Pending';
$nameFields = ['first_name', 'middle_name', 'last_name', 'name_reason', 'name_doc_type', 'name_doc_file'];
$section = static function (string $key, string $icon, string $title, string $summary, string $hint, string $keywords, bool $isOpen, string $body): string {
    return '<article class="acc' . ($isOpen ? ' is-open' : '') . '" id="sec-' . $key . '" data-acc data-keywords="' . e($keywords) . '">'
        . '<button type="button" class="acc-head" data-acc-toggle aria-expanded="' . ($isOpen ? 'true' : 'false') . '" aria-controls="body-' . $key . '">'
        . '<span class="acc-ico">' . icon($icon, 20) . '</span>'
        . '<span class="acc-title"><b>' . e($title) . '</b><small>' . $summary . '</small></span>'
        . '<span class="acc-hint">' . $hint . '</span><span class="acc-chev">' . icon('chevron', 16) . '</span></button>'
        . '<div class="acc-body" id="body-' . $key . '"><div class="acc-inner"><div class="acc-content">' . $body . '</div></div></div></article>';
};
$eye = '<button type="button" class="pass-eye" data-pass-eye aria-label="Show password">' . icon('eye', 16) . '</button>';
?>
<section class="set-hero" aria-label="Account overview">
  <div class="set-hero-main">
    <span class="set-hero-avatar"><?= e(initials($user['full_name'])) ?></span>
    <div class="set-hero-text">
      <h1><?= e($user['full_name']) ?><?php if ($user['id_status'] === 'verified'): ?><span class="set-hero-check" title="Verified ID"><?= icon('verified', 18) ?></span><?php endif; ?></h1>
      <p><?= e((string)$user['email']) ?></p>
      <div class="set-hero-pills">
        <?php foreach ($roles as $r): ?><span class="set-pill"><i></i><?= e(ROLE_LABELS[$r]) ?></span><?php endforeach; ?>
        <span class="set-pill <?= $user['status'] === 'Active' ? 'is-green' : 'is-amber' ?>"><i></i><?= e($user['status']) ?></span>
      </div>
    </div>
  </div>
  <div class="set-hero-meta">
    <div><small>Member Since</small><b><?= e(when($user['created_at'], 'M Y')) ?></b></div>
    <div><small>Last Sign-In</small><b><?= $user['last_login_at'] ? e(when($user['last_login_at'], 'M j, g:i A')) : '—' ?></b></div>
  </div>
</section>

<div class="set-bar">
  <div><h2>Account &amp; Portal Settings</h2><p class="muted small">Click any section below to open it and update your details.</p></div>
  <div class="set-tools">
    <label class="set-search"><?= icon('search', 16) ?><span class="sr-only">Search settings</span>
      <input type="search" placeholder="Search settings..." data-settings-search autocomplete="off"></label>
    <button type="button" class="btn btn-sm btn-outline" data-acc-all>Expand All</button>
  </div>
</div>

<div class="set-nomatch" data-settings-nomatch hidden>
  <span class="rv-empty-icon"><?= icon('search', 20) ?></span>
  <h3>No matching settings found</h3>
  <p class="muted small">Try searching for email, password, notifications or ID.</p>
  <button type="button" class="btn btn-primary btn-sm" data-settings-clear>Clear Search</button>
</div>

<div class="acc-stack">
<?php
// 1. Personal information: the name is locked; email and contact number can change.
ob_start(); ?>
  <form class="form" method="post" action="<?= e(url('profile/save')) ?>" data-acc-form><?= csrf_field() ?>
    <div class="locked-name">
      <div class="locked-fields">
        <?php foreach (['First Name' => $user['first_name'], 'Middle Name' => (string)$user['middle_name'], 'Last Name' => $user['last_name']] as $l => $v): ?>
        <div class="field"><label><?= e($l) ?></label><div class="locked-input" aria-readonly="true"><span><?= e($v !== '' ? $v : '—') ?></span><?= icon('lock', 14) ?></div></div>
        <?php endforeach; ?>
      </div>
      <div class="locked-note"><?= icon('verified', 15) ?><span><?= $isCustomer
        ? 'Your name has to match your verified ID, so you cannot edit it yourself.'
        : 'Your name is tied to your verified identity, so you cannot edit it yourself.' ?><?= $canRename ? ' To correct or change it, send a request with a supporting document.' : '' ?></span>
        <?php if ($canRename && !$pendingName): ?><button type="button" class="btn btn-sm btn-outline" data-open="nameDialog"><?= icon('idcard', 15) ?>Request Name Change</button><?php endif; ?></div>
      <?php if ($pendingName): ?>
      <div class="name-req is-pending"><?= icon('clock', 18) ?><span class="grow"><b>Name change waiting for the administrator</b>
        <small>To <b><?= e(trim($nameRequest['first_name'] . ' ' . $nameRequest['middle_name'] . ' ' . $nameRequest['last_name'])) ?></b> · <?= e($nameRequest['document_type']) ?> · sent <?= e(when($nameRequest['created_at'], 'M j, Y')) ?></small></span>
        <button class="btn btn-sm" form="cancelNameForm">Cancel Request</button></div>
      <?php elseif ($nameRequest && $nameRequest['status'] === 'Rejected'): ?>
      <div class="name-req is-rejected"><?= icon('alert', 18) ?><span class="grow"><b>Your last name change was not approved</b><small><?= e((string)$nameRequest['review_note']) ?> You can send a new request.</small></span></div>
      <?php elseif ($nameRequest && $nameRequest['status'] === 'Approved' && strtotime((string)$nameRequest['reviewed_at']) > time() - 14 * 86400): ?>
      <div class="name-req is-approved"><?= icon('check', 18) ?><span class="grow"><b>Name change approved</b><small>Changed from <?= e($nameRequest['old_name']) ?> on <?= e(when($nameRequest['reviewed_at'], 'M j, Y')) ?>.</small></span></div>
      <?php endif; ?>
    </div>
    <div class="form-grid">
      <?= field('email', 'Email Address', $user['email'], ['type' => 'email', 'required' => true, 'attrs' => 'autocomplete="email" maxlength="160" data-email-was="' . e((string)$user['email']) . '"']) ?>
      <?= field('phone', 'Contact Number', $user['phone'], $isCustomer ? ['type' => 'tel', 'required' => true, 'attrs' => 'autocomplete="tel" placeholder="09XX XXX XXXX"'] : ['type' => 'tel', 'optional' => true, 'attrs' => 'autocomplete="tel" placeholder="09XX XXX XXXX"']) ?>
    </div>
    <div class="pass-wrap">
      <span class="email-badge" data-email-badge hidden>Required for email change</span>
      <?= field('email_password', 'Current Password', '', ['type' => 'password', 'hint' => 'Required only when you change your email address.', 'attrs' => 'autocomplete="current-password" placeholder="Enter your current password to confirm email changes"']) ?>
      <?= $eye ?>
    </div>
    <div class="acc-actions"><button type="reset" class="btn" data-acc-cancel>Cancel</button><button class="btn btn-primary">Save Changes</button></div>
  </form>
<?php
$phone = $user['phone'] ? e($user['phone']) : 'No contact number set';
echo $section('account', 'user', 'Personal Information', e($user['full_name']) . ' • ' . e((string)$user['email']) . ' • ' . $phone, 'Edit',
    'personal information name email address contact phone number profile', $open('account') || $hasErrors(['email', 'phone', 'email_password', ...$nameFields]), ob_get_clean());

// 2. Password.
ob_start(); ?>
  <form class="form" method="post" action="<?= e(url('profile/password')) ?>" data-acc-form><?= csrf_field() ?>
    <div class="pass-wrap"><?= field('current_password', 'Current Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password" placeholder="Enter your current password"']) ?><?= $eye ?></div>
    <div class="form-grid">
      <div class="pass-wrap"><?= field('new_password', 'New Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password" minlength="8" placeholder="Create a new password" data-pass-strength']) ?><?= $eye ?></div>
      <div class="pass-wrap"><?= field('confirm_password', 'Confirm New Password', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password" placeholder="Re-enter the new password"']) ?><?= $eye ?></div>
    </div>
    <p class="pass-help"><span>Minimum 8 characters, including a letter and a number.</span><b data-pass-strength-text aria-live="polite"></b></p>
    <div class="acc-actions"><button type="reset" class="btn" data-acc-cancel>Cancel</button><button class="btn btn-primary">Update Password</button></div>
  </form>
<?php
echo $section('security', 'lock', 'Password & Security', 'Change the password you use to sign in', 'Manage',
    'password security sign in login protection', $open('security') || $hasErrors(['current_password', 'new_password', 'confirm_password']), ob_get_clean());

// 3. Notifications.
if ($categories):
ob_start(); ?>
  <form method="post" action="<?= e(url('profile/notifications')) ?>"><?= csrf_field() ?>
    <ul class="notif-rows">
      <?php foreach ($categories as $k => $l): ?>
      <li><label class="switch switch-row"><span class="grow"><b><?= e($l) ?></b><small><?= e(NOTIFICATION_HINTS[$k] ?? '') ?></small></span>
        <input type="checkbox" name="enabled[]" value="<?= e($k) ?>" <?= in_array($k, $optOuts, true) ? '' : 'checked' ?>><span class="switch-track" aria-hidden="true"></span></label></li>
      <?php endforeach; ?>
    </ul>
    <div class="acc-actions acc-actions-split"><span class="muted small">Turned-off alerts no longer appear in the bell menu.</span><button class="btn btn-primary">Save Preferences</button></div>
  </form>
<?php
echo $section('notifications', 'bell', 'Notification Preferences', "$enabled of " . count($categories) . ' alert' . (count($categories) === 1 ? '' : 's') . ' turned on',
    '<span class="acc-count">' . $enabled . ' / ' . count($categories) . ' active</span>',
    'notification preferences alerts bell ' . strtolower(implode(' ', $categories)), $open('notifications'), ob_get_clean());
endif;

// 4. Identity (customers).
if ($isCustomer):
echo $section('identity', 'verified', 'Identity Verification', 'Valid ID and driver\'s license • ' . e($idLabel), badge($user['id_status'] === 'verified' ? 'Verified' : ($user['id_status'] === 'none' ? 'Not added' : ucfirst($user['id_status'])), $idTone),
    'identity verification valid id driver license upload', $open('identity') || $hasErrors(['id_type', 'license_no', 'id_file', 'license_file']),
    '<p class="muted small acc-lead">Only you and the ParkWise administrator can see these files.</p>' . partial('identity_panel', ['user' => $user, 'bare' => true]));
endif;

// 5. Account and roles (read only).
ob_start(); ?>
  <ul class="notif-rows">
    <li><span class="grow"><b>Account Type</b><small>What this account can use in ParkWise.</small></span><span class="chips-inline"><?php foreach ($roles as $r): ?><?= badge(ROLE_LABELS[$r], 'blue') ?><?php endforeach; ?></span></li>
    <li><span class="grow"><b>Account Status</b><small>Accounts are paused only by the ParkWise administrator.</small></span><?= badge($user['status'], $user['status'] === 'Active' ? 'green' : 'amber') ?></li>
    <?php if ($isCustomer && !array_intersect(['owner', 'applicant'], $user['roles'])): ?>
    <li><span class="grow"><b>Own a Parking Business?</b><small>Apply to list your parking business. You keep your customer access.</small></span><a class="btn btn-sm btn-outline" href="<?= e(url('apply')) ?>"><?= icon('building', 15) ?>Become an Owner</a></li>
    <?php endif; ?>
    <?php if (can_deactivate($user)): ?>
    <li class="danger-row"><span class="grow"><b>Deactivate Account</b><small>Turn off your ParkWise account for now<?= in_array('owner', $user['roles'], true) ? ', including your parking businesses' : '' ?>. Sign in again any time to turn it back on.</small></span>
      <button type="button" class="btn btn-sm btn-danger" data-open="deactivateDialog">Deactivate Account</button></li>
    <?php endif; ?>
  </ul>
<?php
echo $section('roles', 'shield', 'Account & Role', implode(' & ', array_map(static fn($r) => ROLE_LABELS[$r], $roles)) . ' • ' . e($user['status']), 'View',
    'account role type status owner customer become an owner deactivate turn off close', $open('roles') || $hasErrors(['deactivate_password']), ob_get_clean());
?>
</div>

<?php if (can_deactivate($user)): $owns = in_array('owner', $user['roles'], true); ?>
<dialog class="modal deactivate-pop" id="deactivateDialog" aria-labelledby="deactivateTitle"<?= form_error('deactivate_password') ? ' data-autoopen' : '' ?>>
  <form method="post" action="<?= e(url('profile/deactivate')) ?>"><?= csrf_field() ?>
    <div class="deactivate-head"><span class="deactivate-ico"><?= icon('alert', 18) ?></span><h2 id="deactivateTitle">Deactivate Account?</h2>
      <button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x', 16) ?></button></div>
    <div class="deactivate-body">
      <p>Deactivating <b><?= e($user['full_name']) ?></b> will:</p>
      <ul class="deactivate-list">
        <li>sign you out on every device;</li>
        <?php if (in_array('customer', $user['roles'], true)): ?><li>cancel your upcoming reservations;</li><?php endif; ?>
        <?php if ($owns): ?><li>hide your parking businesses from Find Parking, stop guard sign-ins there, and cancel the upcoming reservations at them (the drivers are told);</li><?php endif; ?>
        <li>keep your history, receipts and reviews.</li>
      </ul>
      <p class="muted small">Sign in again with your email and password any time to turn the account back on.</p>
      <?= field('deactivate_password', 'Enter your password to confirm', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password" placeholder="Your ParkWise password"']) ?>
    </div>
    <div class="deactivate-foot"><button type="button" class="btn" data-close>Keep Account Active</button><button class="btn btn-danger-solid">Confirm Deactivation</button></div>
  </form>
</dialog>
<?php endif; ?>

<?php if ($pendingName): ?>
<form id="cancelNameForm" method="post" action="<?= e(url('profile/name-request/cancel')) ?>"<?= confirm_attrs(['title' => 'Cancel name change?', 'text' => 'Your request and its document will be withdrawn. You can send a new one later.', 'ok' => 'Cancel Request']) ?>><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$nameRequest['id'] ?>"></form>
<?php elseif ($canRename): $nameErr = $hasErrors($nameFields); ?>
<dialog class="modal name-pop" id="nameDialog" aria-labelledby="nameTitle"<?= $nameErr ? ' data-autoopen' : '' ?>>
  <form method="post" action="<?= e(url('profile/name-request')) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
    <div class="deactivate-head"><span class="deactivate-ico name-ico"><?= icon('idcard', 18) ?></span><div class="grow"><p class="eyebrow">Sent to the administrator</p><h2 id="nameTitle">Request Name Change</h2></div>
      <button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x', 16) ?></button></div>
    <div class="deactivate-body">
      <p class="muted small">Type the name exactly as it appears on your document. The administrator checks the document before the new name replaces <b><?= e($user['full_name']) ?></b>. If you attach a valid ID, it becomes your ID on file once approved.</p>
      <div class="name-grid">
        <?= field('first_name', 'First Name', $user['first_name'], ['required' => true, 'id' => '-n', 'attrs' => 'maxlength="60" autocomplete="given-name"']) ?>
        <?= field('middle_name', 'Middle Name', (string)$user['middle_name'], ['optional' => true, 'id' => '-n', 'attrs' => 'maxlength="60" autocomplete="additional-name"']) ?>
        <?= field('last_name', 'Last Name', $user['last_name'], ['required' => true, 'id' => '-n', 'attrs' => 'maxlength="60" autocomplete="family-name"']) ?>
      </div>
      <?= field('name_doc_type', 'Supporting Document', '', ['required' => true, 'options' => ['' => 'Choose the document'] + array_combine(NAME_PROOF_TYPES, NAME_PROOF_TYPES)]) ?>
      <?= field('name_doc_file', 'Photo or Scan of the Document', '', ['type' => 'file', 'required' => true, 'hint' => 'JPG, PNG or PDF. Your name must be readable.', 'attrs' => 'accept=".jpg,.jpeg,.png,.pdf"']) ?>
      <?= field('name_reason', 'Reason', '', ['type' => 'textarea', 'rows' => 3, 'required' => true, 'attrs' => 'minlength="5" maxlength="500" placeholder="e.g. My name was misspelled at sign-up, or I changed my surname after marriage"']) ?>
    </div>
    <div class="deactivate-foot"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Send Request</button></div>
  </form>
</dialog>
<?php endif; ?>
