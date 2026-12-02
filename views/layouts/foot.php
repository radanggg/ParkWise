<dialog id="confirmDialog" class="modal modal-sm" aria-labelledby="confirmText">
  <p id="confirmText"></p>
  <div class="actions"><button type="button" class="btn" data-close>Cancel</button><button type="button" class="btn btn-danger" data-ok>Confirm</button></div>
</dialog>
<?php foreach ($scripts ?? [] as $src): ?><script src="<?= e($src) ?>" defer></script>
<?php endforeach; ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php if (!empty($pageScript)): ?><script src="<?= e(asset($pageScript)) ?>" defer></script><?php endif; ?>
</body>
</html>
