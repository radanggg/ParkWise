<?= page_header('My Reviews') ?>
<?php if ($reviewable): ?><section class="panel"><div class="panel-head"><h2>Pending Reviews</h2><span class="muted small"><?= count($reviewable) ?> business<?= count($reviewable) === 1 ? '' : 'es' ?></span></div><ul class="rows"><?php foreach ($reviewable as $l): ?><li><img class="row-thumb" src="<?= e($l['image']) ?>" alt=""><div class="grow"><b><?= e($l['name']) ?></b><small><?= e($l['address']) ?></small></div><a class="btn btn-primary btn-sm" href="<?= e(url('lot', ['id' => $l['id']])) ?>#reviews"><?= icon('star', 15) ?>Write Review</a></li><?php endforeach; ?></ul></section><?php endif; ?>
<?php if (!$reviews): ?><section class="panel"><?= empty_state('No reviews') ?></section>
<?php else: ?><div class="tile-grid"><?php foreach ($reviews as $r): ?>
  <article class="tile review-tile"><div class="tile-top"><?= stars((int)$r['rating']) ?><span class="muted small"><?= e(when($r['created_at'], 'M j, Y')) ?></span></div>
    <h3><a href="<?= e(url('lot', ['id' => $r['lot_id']])) ?>"><?= e($r['lot_name']) ?></a></h3><?= review_scores($r) ?><p>“<?= nl2br(e($r['comment'])) ?>”</p>
    <div class="tile-foot"><?= badge('Published', 'green') ?><a class="btn btn-light btn-sm" href="<?= e(url('lot', ['id' => $r['lot_id']])) ?>#reviews">Edit Review</a></div></article>
<?php endforeach; ?></div><?php endif; ?>
