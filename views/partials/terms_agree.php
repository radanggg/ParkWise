<?php /** The "I agree" checkbox of the sign-up forms, with the full Terms and Conditions in a dialog. */ $error = form_error('terms'); ?>
<div class="terms-agree<?= $error ? ' has-error' : '' ?>">
  <label class="check"><input type="checkbox" name="terms" value="1" required <?= old('terms') === '1' ? 'checked' : '' ?> data-terms-box>
    <span>I have read and agree to the <button type="button" class="link-btn" data-open="termsDialog">Terms and Conditions</button> and the <button type="button" class="link-btn" data-open="termsDialog" data-terms-jump="privacy">Data Privacy Notice</button> of ParkWise.</span></label>
  <?php if ($error): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
</div>
<dialog id="termsDialog" class="modal modal-terms" aria-labelledby="termsTitle">
  <div class="modal-head"><h2 id="termsTitle">Terms and Conditions</h2><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="modal-terms-body" data-terms-body><?= partial('terms_content') ?></div>
  <div class="actions"><a class="btn btn-light" href="<?= e(url('terms')) ?>" target="_blank" rel="noopener">Open in a New Tab</a><span class="spacer"></span><button type="button" class="btn" data-close>Close</button><button type="button" class="btn btn-primary" data-terms-agree><?= icon('check', 17) ?>I Agree</button></div>
</dialog>
