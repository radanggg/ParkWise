<?php
/**
 * How a parking fee is paid, inside the exit form or the later "payment received" form: Cash with the amount handed
 * over (the change shows as it is typed), GCash, or not paid yet. The server checks the amount against the final fee.
 * @var float $fee the fee shown to the guard; bool $allowUnpaid; string $id suffix for unique ids
 */
$min = number_format($fee, 2, '.', '');
?>
<fieldset class="pay-fields" data-pay data-fee="<?= e($min) ?>">
  <legend>Payment</legend>
  <div class="segmented pay-methods" role="radiogroup" aria-label="Payment method">
    <label><input type="radio" name="pay_method" value="Cash" checked><span><?= icon('money', 16) ?>Cash</span></label>
    <label><input type="radio" name="pay_method" value="GCash"><span><?= icon('phone', 16) ?>GCash</span></label>
    <?php if ($allowUnpaid): ?><label><input type="radio" name="pay_method" value="Not paid yet"><span><?= icon('clock', 16) ?>Not paid yet</span></label><?php endif; ?>
  </div>
  <div class="pay-cash" data-pay-cash>
    <label for="received<?= e($id) ?>">Amount received</label>
    <input class="pay-amount" id="received<?= e($id) ?>" name="amount_received" type="number" inputmode="decimal" min="<?= e($min) ?>" max="100000" step="0.01" required placeholder="<?= e($min) ?>" autocomplete="off">
    <p class="pay-change">Change <output name="change_shown" for="received<?= e($id) ?>" data-pay-change>—</output></p>
  </div>
</fieldset>
