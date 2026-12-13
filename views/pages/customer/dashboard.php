<?php
/** Customer dashboard: greeting, what needs attention, figures, and a feed of reviews and rates around the places they park. */
$hour = (int)date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$reviewCard = static function (array $r, bool $mine): string {
    $out = '<article class="feed-card"><header><div><a class="strong" href="' . e(url('lot', ['id' => $r['lot_id']])) . '#reviews">' . e($r['lot_name']) . '</a>'
        . '<small>' . e($r['area']) . ' · ★ ' . e(number_format((float)$r['lot_rating'], 1)) . ' from ' . (int)$r['lot_reviews'] . ' review' . ((int)$r['lot_reviews'] === 1 ? '' : 's') . '</small></div>'
        . ($mine ? '<span class="badge badge-blue">You park here</span>' : '') . '</header>'
        . '<div class="feed-rating">' . stars((int)$r['rating']) . '<b>' . (int)$r['rating'] . '.0</b><span class="muted small">' . e(when($r['created_at'], 'M j, Y')) . '</span></div>'
        . '<p>' . e(mb_strimwidth((string)$r['comment'], 0, 220, '…')) . '</p>' . review_scores($r)
        . '<footer class="muted small">' . e($r['reviewer_name']) . '</footer></article>';
    return $out;
};
?>
<section class="welcome welcome-lg">
  <div class="welcome-copy">
    <p class="eyebrow eyebrow-light"><?= e(date('l, F j')) ?></p>
    <h1><?= e($greet) ?>, <?= e($user['first_name']) ?>.</h1>
    <p>Find a space, reserve ahead, and keep every visit and receipt in one place.</p>
    <div class="welcome-actions">
      <a class="btn btn-white" href="<?= e(url('find')) ?>"><?= icon('search') ?>Find Parking</a>
      <a class="btn btn-outline-light" href="<?= e(url('customer/reservations')) ?>"><?= icon('calendar') ?>My Reservations</a>
      <a class="btn btn-outline-light" href="<?= e(url('customer/vehicles')) ?>"><?= icon('car') ?>My Vehicles</a>
    </div>
  </div>
  <form class="welcome-search" method="get" action="index.php" role="search">
    <input type="hidden" name="r" value="find">
    <label class="sr-only" for="dashQ">Search parking</label>
    <input id="dashQ" name="q" placeholder="Where are you going?">
    <button class="btn btn-white"><?= icon('search') ?>Search</button>
  </form>
</section>
<?php if (in_array($user['id_status'], ['none', 'rejected'], true)): ?><div class="alert alert-amber"><span><?= icon('user', 16) ?> <b><?= $user['id_status'] === 'rejected' ? 'Please upload your ID again.' : 'Add your valid ID and driver\'s license.' ?></b> They confirm you are a real driver.</span><a class="btn btn-sm" href="<?= e(url('profile')) ?>#identity">Open Settings</a></div><?php endif; ?>
<?php foreach ($parkedNow as $s): ?><div class="alert alert-blue"><span><?= icon('car', 16) ?> <b><?= e($s['plate_number']) ?></b> is parked at <b><?= e($s['lot_name']) ?></b> since <?= e(when($s['time_in'], 'g:i A')) ?> (<span data-since="<?= strtotime($s['time_in']) ?>"><?= e(duration_label($s['time_in'])) ?></span>).</span></div><?php endforeach; ?>
<?php foreach ($upcoming as $r): $arrival = strtotime($r['arrival_at']); ?><div class="alert alert-blue"><span><?= icon('calendar', 16) ?> Reservation <b><?= e($r['code']) ?></b> at <b><?= e($r['lot_name']) ?></b> for <span class="plate"><?= e($r['plate_number']) ?></span>, <?= e(when($r['arrival_at'], 'M j, g:i A')) ?> · <span class="countdown"><?= $arrival > time() ? 'arrive in' : 'held for' ?> <b data-until="<?= $arrival > time() ? $arrival : strtotime($r['expires_at']) ?>"><?= e(countdown_label(($arrival > time() ? $arrival : strtotime($r['expires_at'])) - time())) ?></b></span></span><a href="<?= e(url('customer/reservation', ['id' => $r['id']])) ?>">View</a></div><?php endforeach; ?>
<?= stats([
  ['Parking Visits', (string)$visits, 'From your vehicles', '', 'clock'],
  ['Vehicles', (string)count($vehicles), $vehicles ? 'Default: ' . $vehicles[0]['plate_number'] : 'Register one under My Vehicles', '', 'car'],
  ['Saved Parking', (string)$savedCount, 'On every device', '', 'heart'],
  ['To Review', (string)count($toReview), 'Paid visits without a review', '', 'star'],
]) ?>
<div class="columns">
  <div>
    <section class="panel" aria-labelledby="feedMine">
      <div class="panel-head"><div><h2 id="feedMine">Reviews and Rates at Your Places</h2><p class="muted small"><?= $regulars ? 'What drivers say about the businesses you park at most.' : 'Park with a registered vehicle and the businesses you use will show here.' ?></p></div></div>
      <?php if ($regulars): ?><div class="panel-body regulars"><?php foreach ($regulars as $g): ?><a class="regular" href="<?= e(url('lot', ['id' => $g['lot_id']])) ?>"><?= icon('pin', 15) ?><b><?= e($g['name']) ?></b><small><?= (int)$g['visits'] ?> visit<?= (int)$g['visits'] === 1 ? '' : 's' ?> · last <?= e(when($g['last_visit'], 'M j')) ?></small></a><?php endforeach; ?></div><?php endif; ?>
      <?php if ($myPlaceReviews): ?><div class="feed"><?php foreach ($myPlaceReviews as $r): ?><?= $reviewCard($r, true) ?><?php endforeach; ?></div>
      <?php elseif ($regulars): ?><?= empty_state('No reviews of your places yet', 'Be the first: rate a paid visit from your parking history.') ?><?php endif; ?>
    </section>
    <section class="panel" aria-labelledby="feedRecent">
      <div class="panel-head"><div><h2 id="feedRecent">Recently Reviewed Parking</h2><p class="muted small">The latest ratings across Zamboanga City.</p></div><a href="<?= e(url('find', ['sort' => 'rating'])) ?>">Top rated</a></div>
      <?php if ($recentReviews): ?><div class="feed"><?php foreach ($recentReviews as $r): ?><?= $reviewCard($r, false) ?><?php endforeach; ?></div>
      <?php else: ?><?= empty_state('No reviews yet', 'Reviews appear here as drivers rate their visits.') ?><?php endif; ?>
    </section>
  </div>
  <div>
    <?php if ($toReview): ?>
    <section class="panel"><div class="panel-head"><h2>Rate Your Visits</h2><a href="<?= e(url('customer/reviews')) ?>">View All</a></div>
      <ul class="rows"><?php foreach ($toReview as $s): ?><li><span class="tile-icon tile-icon-sm"><?= icon('star', 17) ?></span><div class="grow"><b><?= e($s['lot_name']) ?></b><small><span class="plate"><?= e($s['plate_number']) ?></span> · <?= e(when($s['time_out'], 'M j, g:i A')) ?></small></div><a class="btn btn-light btn-sm" href="<?= e(url('lot', ['id' => $s['lot_id'], 'visit' => $s['id']])) ?>#reviews">Review</a></li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>
    <section class="panel"><div class="panel-head"><h2>My Vehicles</h2><a href="<?= e(url('customer/vehicles')) ?>">Manage</a></div>
      <?php if (!$vehicles): ?><?= empty_state('No vehicles yet', 'Register your vehicle to see its parking history here.', '<a class="btn btn-primary btn-sm" href="' . e(url('customer/vehicles')) . '">Add Vehicle</a>') ?><?php else: ?>
      <ul class="rows"><?php foreach ($vehicles as $v): ?><li><span class="tile-icon tile-icon-sm"><?= icon(VEHICLE_ICONS[$v['vehicle_type']] ?? 'car', 18) ?></span><div class="grow"><span class="plate"><?= e($v['plate_number']) ?></span><small><?= e(trim(($v['color'] ?? '') . ' ' . ($v['make_model'] ?: $v['vehicle_type']))) ?></small></div><?= $v['is_default'] ? badge('Default', 'blue') : '' ?></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
  </div>
</div>
