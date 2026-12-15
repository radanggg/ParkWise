<?php
/**
 * Live camera photos of the valid ID and the driver's license, front and back (IDENTITY_FILES).
 * There is no file picker: each slot opens the camera pop-up (app.js, data-id-capture), and the photo is put into the
 * slot's hidden file input as a JPEG. Without a usable camera the person is asked to continue on their phone.
 * @var ?array $user the account, when photos may already be on file (Settings); null at sign-up
 */
$user ??= null;
$titles = ['id' => ['Valid ID', 'Front'], 'id_back' => ['Valid ID', 'Back'], 'license' => ["Driver's License", 'Front'], 'license_back' => ["Driver's License", 'Back']];
?>
<div class="id-capture" data-id-capture>
  <div class="alert alert-amber" data-cam-unsupported hidden><span><?= icon('phone', 16) ?> <b>This device cannot open a camera here.</b> <span data-cam-unsupported-text>Open ParkWise on your phone to take the ID photos. They must be taken live, not uploaded.</span></span></div>
  <noscript><div class="alert alert-amber"><span><?= icon('info', 16) ?> Turn on JavaScript to take the ID photos with your camera.</span></div></noscript>
  <div class="id-shots">
    <?php foreach (IDENTITY_FILES as $k => [$field, $label]): $onFile = $user && $user[$field]; $err = form_error($field); [$card, $side] = $titles[$k]; ?>
    <div class="id-shot<?= $err ? ' has-error' : '' ?><?= $onFile ? ' is-on-file' : '' ?>" data-shot data-label="<?= e(ucfirst($label)) ?>"<?= $onFile ? '' : ' data-required' ?>>
      <input type="file" name="<?= e($field) ?>" accept="image/jpeg" hidden data-shot-input>
      <div class="id-shot-frame">
        <img alt="" data-shot-preview hidden>
        <span class="id-shot-empty" data-shot-empty><?= icon($k === 'id' || $k === 'id_back' ? 'idcard' : 'car', 26) ?><b><?= e($side) ?></b></span>
      </div>
      <div class="id-shot-info">
        <b><?= e($card) ?> · <?= e($side) ?></b>
        <small data-shot-status><?= $onFile ? 'On file. Retake to replace it.' : 'Not taken yet' ?></small>
        <?php if ($err): ?><p class="field-error"><?= e($err) ?></p><?php endif; ?>
      </div>
      <button type="button" class="btn btn-sm" data-shot-take><?= icon('camera', 15) ?><span data-shot-take-label><?= $onFile ? 'Retake' : 'Take Photo' ?></span></button>
    </div>
    <?php endforeach; ?>
  </div>
  <p class="hint">Hold each card flat inside the frame, in good light, with every word readable. Photos are taken live with your camera; files cannot be uploaded.</p>
</div>
<?php if (empty($GLOBALS['pw_id_camera'])): $GLOBALS['pw_id_camera'] = true; ?>
<dialog class="modal cam-pop" id="idCamera" aria-labelledby="idCamTitle" data-id-camera>
  <div class="modal-head"><h2 id="idCamTitle" data-cam-title>Take a Photo</h2><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="cam-stage">
    <video data-cam-video playsinline muted autoplay></video>
    <div class="cam-guide" aria-hidden="true"></div>
    <p class="cam-msg" data-cam-msg role="status">Starting the camera…</p>
  </div>
  <p class="hint">Fit the whole card inside the frame. Avoid glare and shadows.</p>
  <div class="form-actions cam-actions">
    <button type="button" class="btn" data-cam-switch hidden>Switch Camera</button>
    <button type="button" class="btn btn-primary" data-cam-shoot disabled>Capture</button>
  </div>
</dialog>
<?php endif; ?>
