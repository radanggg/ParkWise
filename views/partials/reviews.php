<?php if (!$reviews): ?><?= empty_state('No reviews yet') ?><?php endif; ?>
<?php foreach ($reviews as $r): ?><article class="review"><header><?= stars((int)$r['rating']) ?><b class="strong"><?= e($r['reviewer_name']) ?></b><span class="muted small"><?= e(when($r['created_at'], 'M j, Y')) ?></span></header><?= review_scores($r) ?><p><?= nl2br(e($r['comment'])) ?></p></article><?php endforeach; ?>
