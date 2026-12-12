<?php
/** Messages after an action (signed in, saved, removed...) as pop-up notices at the bottom of the screen. app.js shows and hides them. */
$tones = ['success' => ['green', 'check'], 'sticky' => ['blue', 'info'], 'warning' => ['amber', 'alert'], 'error' => ['red', 'alert'], 'info' => ['blue', 'info']];
?>
<div class="toasts" data-toasts aria-live="polite">
<?php foreach (take_flashes() as $f): [$tone, $ico] = $tones[$f['type']] ?? ['blue', 'info']; ?>
  <div class="toast toast-<?= $tone ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>" data-toast="<?= $f['type'] === 'sticky' ? 0 : ($f['type'] === 'error' ? 9000 : 5000) ?>">
    <span class="toast-icon"><?= icon($ico, 16) ?></span><span class="toast-text"><?= e($f['message']) ?></span>
    <button type="button" class="toast-close" aria-label="Dismiss"><?= icon('x', 15) ?></button>
  </div>
<?php endforeach; ?>
</div>
