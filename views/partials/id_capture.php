<?php
/**
 * Live camera photos of the driver's license, front and back (IDENTITY_FILES).
 * Each slot opens the camera pop-up (app.js, data-id-capture) or, without a usable camera, a file picker; either way the
 * photo is put into the slot's hidden file input as a JPEG (app.js resizes and re-encodes a picked file).
 * @var ?array $user the account, when photos may already be on file (Settings); null at sign-up
 */
$user ??= null;
$titles = ['license' => ["Driver's License", 'Front'], 'license_back' => ["Driver's License", 'Back']];
?>
<div class="id-capture" data-id-capture>
  <div class="alert alert-amber" data-cam-unsupported hidden><span><?= icon('phone', 16) ?> <b>This device cannot open a camera here.</b> <span data-cam-unsupported-text>Use Upload Photo to add clear photos of your license instead.</span></span></div>
  <noscript><div class="alert alert-amber"><span><?= icon('info', 16) ?> Turn on JavaScript to take the license photos with your camera.</span></div></noscript>
  <div class="id-shots">
    <?php foreach (IDENTITY_FILES as $k => [$field, $label]): $onFile = $user && $user[$field]; $err = form_error($field); [$card, $side] = $titles[$k]; ?>
    <div class="id-shot<?= $err ? ' has-error' : '' ?><?= $onFile ? ' is-on-file' : '' ?>" data-shot data-label="<?= e(ucfirst($label)) ?>"<?= $onFile ? '' : ' data-required' ?>>
      <input type="file" name="<?= e($field) ?>" accept="image/jpeg,image/png,image/webp" hidden data-shot-input>
      <div class="id-shot-frame">
        <img alt="" data-shot-preview hidden>
        <span class="id-shot-empty" data-shot-empty><?= icon('idcard', 26) ?><b><?= e($side) ?></b></span>
      </div>
      <div class="id-shot-info">
        <b><?= e($card) ?> · <?= e($side) ?></b>
        <small data-shot-status><?= $onFile ? 'On file. Retake to replace it.' : 'Not taken yet' ?></small>
        <?php if ($err): ?><p class="field-error"><?= e($err) ?></p><?php endif; ?>
      </div>
      <button type="button" class="btn btn-sm" data-shot-take><?= icon('camera', 15) ?><span data-shot-take-label><?= $onFile ? 'Retake' : 'Take Photo' ?></span></button>
      <button type="button" class="btn btn-sm btn-light" data-shot-upload><?= icon('upload', 15) ?>Upload Photo</button>
    </div>
    <?php endforeach; ?>
  </div>
  <p class="hint">Hold the license flat, in good light, with every word readable. Take the photos with your camera, or upload clear photos (JPG or PNG).</p>
</div>
<?= partial('camera_dialog') ?>
