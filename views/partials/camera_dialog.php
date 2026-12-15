<?php
/**
 * The camera pop-up shared by every live photo (ID cards, a guard's profile picture). app.js opens it from a
 * [data-shot] slot; data-cam-shape="face" on the slot shows a round guide, uses the front camera and crops a square.
 */
if (!empty($GLOBALS['pw_camera_dialog'])) {
    return;
}
$GLOBALS['pw_camera_dialog'] = true;
?>
<dialog class="modal cam-pop" id="idCamera" aria-labelledby="idCamTitle" data-id-camera>
  <div class="modal-head"><h2 id="idCamTitle" data-cam-title>Take a Photo</h2><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="cam-stage">
    <video data-cam-video playsinline muted autoplay></video>
    <div class="cam-guide" aria-hidden="true"></div>
    <p class="cam-msg" data-cam-msg role="status">Starting the camera…</p>
  </div>
  <p class="hint" data-cam-hint>Fit the whole card inside the frame. Avoid glare and shadows.</p>
  <div class="form-actions cam-actions">
    <button type="button" class="btn" data-cam-switch hidden>Switch Camera</button>
    <button type="button" class="btn btn-primary" data-cam-shoot disabled><?= icon('camera', 16) ?>Capture</button>
  </div>
</dialog>
