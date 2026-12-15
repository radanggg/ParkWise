<?php
/**
 * Reviews and Rates, two cards one above the other: "Ready to Rate" (paid visits without a review) and "Your Reviews"
 * (the history, with a day/month/year filter). Writing and editing happen in a pop-up on this page.
 * @var array $pending, $reviews, $summary, $years; bool $filtered
 */
?>
<?= page_header('Reviews and Rates', 'Rate your paid visits and keep track of feedback shared with Zamboanga City parking businesses.',
  '<a class="btn" href="' . e(url('customer/reviews', ['view' => 'history'])) . '">' . icon('clock') . 'History</a>') ?>

<?php if ($pending): ?>
<section class="rv-card" aria-labelledby="readyHeading">
  <div class="rv-head">
    <div class="rv-title"><h2 id="readyHeading">Ready to Rate</h2><span class="rv-pill"><i aria-hidden="true"></i><?= count($pending) ?> visit<?= count($pending) === 1 ? '' : 's' ?> awaiting feedback</span></div>
    <span class="muted small">Verified paid visits</span>
  </div>
  <ul class="rv-rows">
    <?php foreach ($pending as $v): ?>
    <li class="rv-pending">
      <span class="rv-icon"><?= icon('star', 18) ?></span>
      <div class="grow"><b><?= e($v['lot_name']) ?></b>
        <small><?= e(when($v['time_out'], 'M j, Y')) ?> <i>•</i> Plate <strong><?= e($v['plate_number']) ?></strong> <i>•</i> <span class="rv-amount"><?= e(money($v['total_amount'])) ?></span><?= $v['area'] ? ' <i>•</i> ' . e($v['area']) : '' ?></small></div>
      <button type="button" class="btn btn-primary btn-sm" data-open="write-<?= (int)$v['id'] ?>"><?= icon('file', 14) ?>Write Review</button>
    </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<section class="rv-card" aria-labelledby="yourHeading">
  <div class="rv-head">
    <div>
      <div class="rv-title"><h2 id="yourHeading">Your Reviews</h2><?php if ((int)$summary['n']): ?><span class="rv-pill"><?= (int)$summary['n'] ?> review<?= (int)$summary['n'] === 1 ? '' : 's' ?> • <?= e(number_format((float)$summary['avg'], 1)) ?>★ avg given</span><?php endif; ?></div>
      <p class="muted small"><?= $filtered ? count($reviews) . ' review' . (count($reviews) === 1 ? '' : 's') . (query('q') !== '' ? ' matching "' . e(trim(query('q'))) . '"' : ' in the selected period') : 'Showing all ' . count($reviews) . ' review' . (count($reviews) === 1 ? '' : 's') . ' across Zamboanga City' ?></p>
    </div>
  </div>
  <form class="rv-filter" method="get" action="index.php"><input type="hidden" name="r" value="customer/reviews">
    <?= partial('search_filter', ['id' => 'rsearch', 'label' => 'Search your reviews', 'placeholder' => 'Search business name or review words', 'route' => 'customer/reviews', 'years' => $years, 'filtered' => $filtered]) ?>
  </form>
  <?php if (!$reviews): ?>
    <div class="rv-empty">
      <span class="rv-empty-icon"><?= icon('star', 22) ?></span>
      <h3><?= $filtered ? (query('q') !== '' ? 'No reviews match your search' : 'No reviews in this period') : 'No reviews yet' ?></h3>
      <p><?= $filtered ? 'Try another name, word, day, month or year, or switch back to see your full review history.' : 'After a paid parking visit in Zamboanga City, your ratings and comments appear here.' ?></p>
      <?= $filtered ? '<a class="btn btn-primary btn-sm" href="' . e(url('customer/reviews')) . '">View All Time</a>' : '<a class="btn btn-outline btn-sm" href="' . e(url('find')) . '">Find Parking to Visit</a>' ?>
    </div>
  <?php else: ?>
  <ul class="rv-rows">
    <?php foreach ($reviews as $r): ?>
    <li class="rv-review">
      <div class="rv-review-top">
        <div class="grow">
          <div class="rv-meta"><span class="rv-stars" aria-label="<?= (int)$r['rating'] ?> out of 5"><?= stars((int)$r['rating']) ?></span><b><?= (int)$r['rating'] ?>.0</b><i>•</i><span><?= e(when($r['created_at'], 'M j, Y')) ?></span><?php if ($r['receipt_no']): ?><span class="rv-receipt">Receipt #<?= e($r['receipt_no']) ?></span><?php endif; ?></div>
          <h3><a href="<?= e(url('lot', ['id' => $r['lot_id']])) ?>"><?= e($r['lot_name']) ?></a></h3>
          <p class="muted small">Brgy. <?= e($r['area']) ?><?= $r['plate_number'] ? ' • Plate ' . e($r['plate_number']) : '' ?></p>
        </div>
        <?php if ($r['plate_number']): ?><button type="button" class="btn btn-sm btn-outline" data-open="edit-<?= (int)$r['id'] ?>"><?= icon('file', 14) ?>Edit</button><?php endif; ?>
      </div>
      <?= review_scores($r) ?>
      <p class="rv-quote">“<?= nl2br(e($r['comment'])) ?>”</p>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>

<?php foreach ($pending as $v): ?><?= partial('review_dialog', ['id' => 'write-' . (int)$v['id'], 'visit' => $v]) ?><?php endforeach; ?>
<?php foreach ($reviews as $r): if (!$r['plate_number']) continue; ?>
  <?= partial('review_dialog', ['id' => 'edit-' . (int)$r['id'], 'review' => $r, 'visit' => ['id' => $r['session_id'], 'lot_id' => $r['lot_id'], 'lot_name' => $r['lot_name'],
    'time_out' => $r['time_out'], 'time_in' => $r['time_in'], 'plate_number' => $r['plate_number'], 'total_amount' => $r['total_amount'], 'receipt_no' => $r['receipt_no']]]) ?>
<?php endforeach; ?>
