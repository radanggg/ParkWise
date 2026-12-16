<?php
/** A guard takes a live profile picture before the terminal opens (and can retake it later). @var array $user */
$has = (bool)$user['photo'];
$err = form_error('photo');
?>
<section class="photo-step" data-photo-capture>
  <div class="photo-step-card">
    <p class="eyebrow">Parking Guard · <?= e($user['full_name']) ?></p>
    <h1><?= $has ? 'Change Your Profile Picture' : 'Take Your Profile Picture' ?></h1>
    <p class="muted"><?= $has ? 'Take a new photo with the camera, or upload one. It replaces your current picture.' : 'Before you start, take a clear photo of your face. Owners see it on your guard profile, so they know who is on duty.' ?></p>
    <div class="alert alert-amber" data-cam-unsupported hidden><span><?= icon('phone', 16) ?> <b>This device cannot open a camera here.</b> <span data-cam-unsupported-text>Use Upload Photo to add a clear photo of your face instead.</span></span></div>
    <form method="post" action="<?= e(url('guard/photo/save')) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
      <div class="photo-shot<?= $err ? ' has-error' : '' ?>" data-shot data-required data-cam-shape="face" data-label="Profile picture" data-missing="Take or upload your profile picture.">
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" hidden data-shot-input>
        <div class="photo-ring">
          <img alt="" data-shot-preview<?= $has ? ' src="' . e(url('photo', ['id' => $user['id'], 'v' => substr(md5((string)$user['photo']), 0, 8)])) . '"' : ' hidden' ?>>
          <span class="photo-empty" data-shot-empty<?= $has ? ' hidden' : '' ?>><?= icon('user', 46) ?></span>
        </div>
        <div class="id-shot-info"><small data-shot-status><?= $has ? 'Current picture' : 'No picture yet' ?></small><?php if ($err): ?><p class="field-error"><?= e($err) ?></p><?php endif; ?></div>
        <button type="button" class="btn" data-shot-take><?= icon('camera', 16) ?><span data-shot-take-label><?= $has ? 'Retake' : 'Open Camera' ?></span></button>
        <button type="button" class="btn btn-light" data-shot-upload><?= icon('upload', 16) ?>Upload Photo</button>
      </div>
      <div class="photo-step-actions">
        <?php if ($has): ?><a class="btn" href="<?= e(url('guard/dashboard')) ?>">Cancel</a><?php endif; ?>
        <button class="btn btn-primary btn-lg"><?= $has ? 'Save Picture' : 'Save and Continue' ?></button>
      </div>
    </form>
    <?php if (!$has): ?><form method="post" action="<?= e(url('logout')) ?>" class="photo-step-out"><?= csrf_field() ?><button class="link-btn">Sign out</button></form><?php endif; ?>
  </div>
</section>
<?= partial('camera_dialog') ?>
