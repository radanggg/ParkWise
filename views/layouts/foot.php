<?php // Confirmation modal for forms with data-confirm (see confirm_attrs() and app.js). ?>
<dialog id="confirmDialog" class="modal modal-sm confirm-modal" aria-labelledby="confirmTitle" aria-describedby="confirmText">
  <div class="confirm-head">
    <span class="confirm-icon" aria-hidden="true"><?php foreach (['alert', 'out', 'calendar', 'clock', 'flag', 'check', 'x', 'user', 'building'] as $i): ?><span data-confirm-icon="<?= $i ?>" hidden><?= icon($i, 22) ?></span><?php endforeach; ?></span>
    <div><h2 id="confirmTitle">Are you sure?</h2><p id="confirmText"></p></div>
  </div>
  <dl class="confirm-summary" data-confirm-list hidden></dl>
  <div class="actions"><button type="button" class="btn" data-close>Cancel</button><button type="button" class="btn btn-danger" data-ok>Confirm</button></div>
</dialog>
<?php foreach ($scripts ?? [] as $src): ?><script src="<?= e($src) ?>" defer></script>
<?php endforeach; ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php if (!empty($pageScript)): ?><script src="<?= e(asset($pageScript)) ?>" defer></script><?php endif; ?>
</body>
</html>
