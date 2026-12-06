<?= page_header('My Reviews') ?>
<?php if ($toReview): ?><section class="panel"><div class="panel-head"><h2>Rate Your Visits</h2><span class="muted small"><?= count($toReview) ?> paid visit<?= count($toReview) === 1 ? '' : 's' ?> without a review</span></div>
  <ul class="rows"><?php foreach ($toReview as $s): ?><li><span class="tile-icon tile-icon-sm"><?= icon('building', 17) ?></span><div class="grow"><b><?= e($s['lot_name']) ?></b><small><span class="plate"><?= e($s['plate_number']) ?></span> · <?= e(when($s['time_out'], 'M j, Y g:i A')) ?> · <?= e(money($s['total_amount'])) ?></small></div><a class="btn btn-primary btn-sm" href="<?= e(url('lot', ['id' => $s['lot_id'], 'visit' => $s['id']])) ?>#reviews"><?= icon('star', 15) ?>Write Review</a></li><?php endforeach; ?></ul></section><?php endif; ?>
<?php if (!$reviews): ?><section class="panel"><?= empty_state('No reviews yet', 'Reviews you write while signed in appear here.') ?></section>
<?php else: ?><div class="tile-grid"><?php foreach ($reviews as $r): ?>
  <article class="tile review-tile"><div class="tile-top"><?= stars((int)$r['rating']) ?><span class="muted small"><?= e(when($r['created_at'], 'M j, Y')) ?></span></div>
    <h3><a href="<?= e(url('lot', ['id' => $r['lot_id']])) ?>"><?= e($r['lot_name']) ?></a></h3><?= review_scores($r) ?><p>“<?= nl2br(e($r['comment'])) ?>”</p>
    <div class="tile-foot"><?= badge('Published', 'green') ?><a class="btn btn-light btn-sm" href="<?= e(url('lot', ['id' => $r['lot_id'], 'visit' => $r['session_id']])) ?>#reviews">Edit Review</a></div></article>
<?php endforeach; ?></div><?php endif; ?>
