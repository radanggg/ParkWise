<?php foreach (take_flashes() as $f): $tone = ['success' => 'green', 'sticky' => 'blue', 'warning' => 'amber', 'error' => 'red'][$f['type']] ?? 'blue'; ?>
  <div class="alert alert-<?= $tone ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>" <?= $f['type'] === 'success' ? 'data-autohide' : '' ?>>
    <span><?= e($f['message']) ?></span><button type="button" class="alert-close" aria-label="Dismiss"><?= icon('x', 16) ?></button>
  </div>
<?php endforeach; ?>
