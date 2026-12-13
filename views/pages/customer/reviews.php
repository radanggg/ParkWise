<?php /** @var array $toReview, $reviews, $lots, $years; bool $filtered */ ?>
<?= page_header('Reviews and Rates', 'Rate your paid visits and keep track of what you said about each business.') ?>
<?php if ($toReview): ?><section class="panel"><div class="panel-head"><h2>Rate Your Visits</h2><span class="muted small"><?= count($toReview) ?> paid visit<?= count($toReview) === 1 ? '' : 's' ?> without a review</span></div>
  <ul class="rows"><?php foreach ($toReview as $s): ?><li><span class="tile-icon tile-icon-sm"><?= icon('building', 17) ?></span><div class="grow"><b><?= e($s['lot_name']) ?></b><small><span class="plate"><?= e($s['plate_number']) ?></span> · <?= e(when($s['time_out'], 'M j, Y g:i A')) ?> · <?= e(money($s['total_amount'])) ?></small></div><a class="btn btn-primary btn-sm" href="<?= e(url('lot', ['id' => $s['lot_id'], 'visit' => $s['id']])) ?>#reviews"><?= icon('star', 15) ?>Write Review</a></li><?php endforeach; ?></ul></section><?php endif; ?>

<section class="panel">
  <div class="panel-head"><div><h2>Your Reviews</h2><p class="muted small"><?= count($reviews) ?> review<?= count($reviews) === 1 ? '' : 's' ?><?= $filtered ? ' in this period' : '' ?></p></div></div>
  <form class="history-search history-search-inline" method="get" action="index.php"><input type="hidden" name="r" value="customer/reviews">
    <?= partial('period_filter', ['years' => $years, 'filtered' => $filtered, 'clear' => 'customer/reviews']) ?>
  </form>
  <?php if (!$reviews): ?><?= empty_state($filtered ? 'No reviews in this period' : 'No reviews yet', $filtered ? 'Try another day, month or year.' : 'Reviews you write while signed in appear here.') ?>
  <?php else: ?>
  <div class="review-cards">
    <?php foreach ($reviews as $r): $l = $lots[$r['lot_id']] ?? null; ?>
    <article class="review-card">
      <?php if ($l): ?>
      <a class="review-card-biz" href="<?= e(url('lot', ['id' => $r['lot_id']])) ?>">
        <img src="<?= e($l['image']) ?>" alt="" loading="lazy">
        <div><b><?= e($l['name']) ?></b>
          <small><?= icon('pin', 13) ?><?= e($l['address']) ?> · <?= e($l['area']) ?></small>
          <small><?= $l['rating'] !== null ? '★ ' . e(number_format((float)$l['rating'], 1)) . ' from ' . (int)$l['review_count'] . ' review' . ((int)$l['review_count'] === 1 ? '' : 's') : 'No rating yet' ?> · <?= e(lot_rate_label($l)) ?></small>
        </div>
      </a>
      <?php endif; ?>
      <div class="review-card-body">
        <div class="feed-rating"><?= stars((int)$r['rating']) ?><b><?= (int)$r['rating'] ?>.0</b><span class="muted small"><?= e(when($r['created_at'], 'M j, Y')) ?></span></div>
        <?= review_scores($r) ?>
        <p>“<?= nl2br(e($r['comment'])) ?>”</p>
        <?php if ($r['plate_number']): ?><small class="muted">Visit: <span class="plate"><?= e($r['plate_number']) ?></span> · <?= e(when($r['time_in'], 'M j, Y')) ?><?= $r['total_amount'] !== null ? ' · ' . e(money($r['total_amount'])) : '' ?></small><?php endif; ?>
      </div>
      <div class="tile-foot"><?= badge('Published', 'green') ?><a class="btn btn-light btn-sm" href="<?= e(url('lot', ['id' => $r['lot_id'], 'visit' => $r['session_id']])) ?>#reviews">Edit Review</a></div>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
