<?php
/**
 * Write or edit a review of one paid visit in a pop-up (Reviews and Rates). Posts to customer/review and comes back here.
 * @var string $id dialog id; array $visit lot_id, session id (id), lot_name, time_out, plate_number, total_amount, receipt_no; ?array $review existing review
 */
$review = $review ?? null;
$rating = (int)($review['rating'] ?? 0);
$labels = [1 => 'Poor', 2 => 'Fair', 3 => 'Good', 4 => 'Very Good', 5 => 'Excellent'];
?>
<dialog class="modal review-pop" id="<?= e($id) ?>" aria-labelledby="<?= e($id) ?>-title">
  <form method="post" action="<?= e(url('customer/review')) ?>"><?= csrf_field() ?>
    <input type="hidden" name="from" value="reviews">
    <input type="hidden" name="lot_id" value="<?= (int)$visit['lot_id'] ?>">
    <input type="hidden" name="session_id" value="<?= (int)$visit['id'] ?>">
    <div class="review-pop-head">
      <div><p class="eyebrow"><?= $review ? 'Update Feedback' : 'Verified Paid Visit' ?></p><h2 id="<?= e($id) ?>-title"><?= $review ? 'Edit Review' : 'Write Review' ?></h2></div>
      <button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button>
    </div>
    <div class="review-pop-body">
      <div class="review-pop-visit">
        <div><b><?= e($visit['lot_name']) ?></b><small><?= e(when($visit['time_out'] ?? $visit['time_in'] ?? null, 'M j, Y')) ?> · Plate <?= e((string)$visit['plate_number']) ?><?= isset($visit['total_amount']) && $visit['total_amount'] !== null ? ' · ' . e(money($visit['total_amount'])) : '' ?></small></div>
        <?php if (!empty($visit['receipt_no'])): ?><span class="review-pop-receipt"><?= e($visit['receipt_no']) ?></span><?php endif; ?>
      </div>
      <fieldset class="star-pick">
        <legend>Overall Experience <span class="req">*</span></legend>
        <div class="star-pick-row">
          <?php for ($n = 5; $n >= 1; $n--): ?>
            <input type="radio" id="<?= e($id) ?>-s<?= $n ?>" name="rating" value="<?= $n ?>" <?= $rating === $n ? 'checked' : '' ?> required>
            <label for="<?= e($id) ?>-s<?= $n ?>" title="<?= $n ?>.0 — <?= $labels[$n] ?>"><?= icon('star', 22) ?><span class="sr-only"><?= $n ?> star<?= $n === 1 ? '' : 's' ?></span></label>
          <?php endfor; ?>
        </div>
      </fieldset>
      <div class="review-pop-scores">
        <p class="review-pop-label">What stood out? <span class="muted">(optional scores)</span></p>
        <div class="review-pop-grid">
          <?php foreach (REVIEW_CATEGORIES as $k => $label): $v = (int)($review["rating_$k"] ?? 0); ?>
            <label><span><?= e($label) ?><small><?= e(REVIEW_CATEGORY_HINTS[$k]) ?></small></span>
              <select name="rating_<?= $k ?>"><option value="">—</option><?php for ($n = 5; $n >= 1; $n--): ?><option value="<?= $n ?>" <?= $v === $n ? 'selected' : '' ?>><?= $n ?> ★</option><?php endfor; ?></select></label>
          <?php endforeach; ?>
        </div>
      </div>
      <label class="review-pop-comment"><span class="review-pop-label">Comments <span class="req">*</span></span>
        <textarea name="comment" rows="3" minlength="5" maxlength="1000" required placeholder="Share details about entry, lighting, the guard or space between slots"><?= e((string)($review['comment'] ?? '')) ?></textarea></label>
    </div>
    <div class="review-pop-foot"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary"><?= $review ? 'Save Changes' : 'Submit Review' ?></button></div>
  </form>
</dialog>
