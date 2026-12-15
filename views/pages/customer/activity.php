<?php
/**
 * History, like a browser history: every review, parking visit and reservation of the customer, newest first and
 * grouped by day, with a kind filter, a search box and the day/month/year filter. Business names open their profile.
 * @var array $days date => items, $years; string $kind; int $count; bool $more, $filtered
 */
$today = date('Y-m-d');
$dayTitle = static fn(string $d): string => match ($d) {
    $today => 'Today',
    date('Y-m-d', strtotime('-1 day')) => 'Yesterday',
    default => date('l, F j, Y', strtotime($d)),
};
$resTone = ['Pending' => 'amber', 'Confirmed' => 'blue', 'Completed' => 'green', 'Cancelled' => 'grey', 'No-show' => 'red'];
$lotLink = static fn(array $i): string => '<a class="strong" href="' . e(url('lot', ['id' => $i['lot_id']])) . '" data-profile="' . (int)$i['lot_id'] . '">' . e($i['lot_name']) . '</a>';
?>
<?= page_header('History', 'Everything you did on ParkWise, day by day: your reviews, parking visits and reservations.',
  '<a class="btn" href="' . e(url('customer/reviews')) . '">' . icon('back') . 'Reviews and Rates</a>') ?>

<section class="rv-card" aria-labelledby="historyHeading">
  <div class="rv-head">
    <div>
      <div class="rv-title"><h2 id="historyHeading">Your Activity</h2></div>
      <p class="muted small"><?= $count ?> item<?= $count === 1 ? '' : 's' ?><?= $filtered ? ' matching your filters' : '' ?><?= $more ? ' (the newest ' . $count . ' are shown; narrow the date to see older ones)' : '' ?></p>
    </div>
  </div>
  <form class="rv-filter act-filter" method="get" action="index.php">
    <input type="hidden" name="r" value="customer/reviews"><input type="hidden" name="view" value="history">
    <div class="segmented segmented-4 act-kinds" role="radiogroup" aria-label="Show">
      <?php foreach (['' => ['All', 'clock']] + ACTIVITY_KINDS as $k => [$label, $ic]): ?>
        <label><input type="radio" name="kind" value="<?= e($k) ?>" <?= $kind === $k ? 'checked' : '' ?> data-autosubmit><span><?= icon($ic, 15) ?><?= e($label) ?></span></label>
      <?php endforeach; ?>
    </div>
    <?= partial('search_filter', ['id' => 'asearch', 'label' => 'Search your history', 'placeholder' => 'Search business, plate, receipt or code', 'route' => 'customer/reviews',
      'clearParams' => ['view' => 'history'], 'years' => $years, 'filtered' => $filtered]) ?>
  </form>

  <?php if (!$days): ?>
    <div class="rv-empty">
      <span class="rv-empty-icon"><?= icon('clock', 22) ?></span>
      <h3><?= $filtered ? 'Nothing matches' : 'No history yet' ?></h3>
      <p><?= $filtered ? 'Try another word, kind or date.' : 'Your reviews, parking visits and reservations appear here as you use ParkWise.' ?></p>
      <?= $filtered ? '<a class="btn btn-primary btn-sm" href="' . e(url('customer/reviews', ['view' => 'history'])) . '">Show Everything</a>' : '<a class="btn btn-outline btn-sm" href="' . e(url('find')) . '">Find Parking</a>' ?>
    </div>
  <?php else: ?>
  <div class="act-days">
    <?php foreach ($days as $day => $items): ?>
    <section class="act-day" aria-label="<?= e($dayTitle($day)) ?>">
      <h3><?= e($dayTitle($day)) ?></h3>
      <ul class="act-list">
        <?php foreach ($items as $i): ?>
        <li class="act-item act-<?= e($i['kind']) ?>">
          <time datetime="<?= e(str_replace(' ', 'T', $i['at'])) ?>"><?= e(date('g:i A', strtotime($i['at']))) ?></time>
          <span class="act-icon"><?= icon(ACTIVITY_KINDS[$i['kind']][1], 16) ?></span>
          <div class="grow">
          <?php if ($i['kind'] === 'review'): ?>
            <p>Rated <?= $lotLink($i) ?> <span class="rv-stars"><?= stars((int)$i['rating']) ?></span></p>
            <small class="act-sub">“<?= e(mb_strimwidth($i['comment'], 0, 140, '…')) ?>”</small>
          <?php elseif ($i['kind'] === 'visit'): ?>
            <p>Parked at <?= $lotLink($i) ?> <?= $i['status'] === 'Active' ? badge('Parked now', 'blue') : ($i['is_paid'] ? badge('Paid', 'green') : badge($i['status'], 'grey')) ?></p>
            <small class="act-sub"><?= e($i['vehicle_type']) ?> <?= e($i['plate_number']) ?><?= $i['time_out'] ? ' · out ' . e(when($i['time_out'], 'g:i A')) : '' ?><?= $i['is_paid'] ? ' · ' . e(money($i['total_amount'])) : '' ?><?= $i['receipt_no'] ? ' · Receipt #' . e($i['receipt_no']) : '' ?></small>
          <?php else: ?>
            <p>Reserved at <?= $lotLink($i) ?> <?= badge($i['status'], $resTone[$i['status']] ?? 'grey') ?></p>
            <small class="act-sub">Code <?= e($i['code']) ?> · <?= e($i['vehicle_type']) ?> <?= e($i['plate_number']) ?> · arrival <?= e(when($i['arrival_at'], 'M j, g:i A')) ?></small>
          <?php endif; ?>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<dialog class="modal lot-profile" id="lotProfile" aria-label="Business details" data-profile-dialog></dialog>
