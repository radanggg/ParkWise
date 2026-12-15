<?php
/**
 * Customer dashboard: greeting, what needs attention, figures, and a feed of the latest reviews and rates of the
 * businesses the customer recently parked at or reserved. The sidebar leads everywhere else.
 * @var array $user, $feed, $cityFeed, $engagedAt, $parkedNow, $vehicles, $upcoming, $toReview; int $visits, $savedCount
 */
$hour = (int)date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$post = static function (array $r, ?array $engaged) use ($user): string {
    $mine = (int)($r['user_id'] ?? 0) === (int)$user['id'];
    $out = '<article class="feed-post"><header class="feed-post-head"><span class="avatar avatar-sm">' . e(initials($r['reviewer_name'])) . '</span>'
        . '<div class="grow"><p><b>' . ($mine ? 'You' : e($r['reviewer_name'])) . '</b> rated <a class="strong" href="' . e(url('lot', ['id' => $r['lot_id']])) . '#reviews">' . e($r['lot_name']) . '</a></p>'
        . '<small class="muted">' . e($r['area']) . ' · ' . e(ago($r['created_at'])) . '</small></div>'
        . '<div class="feed-post-stars" aria-label="' . (int)$r['rating'] . ' out of 5">' . stars((int)$r['rating']) . '</div></header>';
    if (trim((string)$r['comment']) !== '') {
        $out .= '<p class="feed-post-text">' . e(mb_strimwidth((string)$r['comment'], 0, 320, '…')) . '</p>';
    }
    $out .= review_scores($r) . '<footer class="feed-post-foot"><span>★ ' . e(number_format((float)$r['lot_rating'], 1)) . ' · ' . (int)$r['lot_reviews'] . ' review' . ((int)$r['lot_reviews'] === 1 ? '' : 's') . '</span>';
    if ($engaged) {
        $out .= '<span class="feed-post-tag">' . icon('pin', 13) . ((int)$engaged['visits'] > 0 ? 'You parked here · ' : 'You reserved here · ') . e(when($engaged['last_at'], 'M j')) . '</span>';
    }
    return $out . '</footer></article>';
};
?>
<section class="welcome welcome-lg welcome-plain has-scene">
  <div class="welcome-copy">
    <p class="eyebrow eyebrow-light"><?= e(date('l, F j')) ?></p>
    <h1><?= e($greet) ?>, <?= e($user['first_name']) ?>.</h1>
    <p><?= $parkedNow ? 'Your vehicle is parked right now. Its time is running below.' : ($upcoming ? 'You have a reservation coming up. Details are below.' : 'Here is what drivers are saying about the places you park.') ?></p>
  </div>
  <?= partial('greeting_scene') ?>
</section>
<?php if (in_array($user['id_status'], ['none', 'rejected'], true)): ?><div class="alert alert-amber"><span><?= icon('user', 16) ?> <b><?= $user['id_status'] === 'rejected' ? 'Please upload your ID again.' : 'Add your valid ID and driver\'s license.' ?></b> They confirm you are a real driver.</span><a class="btn btn-sm" href="<?= e(url('settings', ['tab' => 'identity'])) ?>">Open Settings</a></div><?php endif; ?>
<?php foreach ($parkedNow as $s): ?><div class="alert alert-blue"><span><?= icon('car', 16) ?> <b><?= e($s['plate_number']) ?></b> is parked at <b><?= e($s['lot_name']) ?></b> since <?= e(when($s['time_in'], 'g:i A')) ?> (<span data-since="<?= strtotime($s['time_in']) ?>"><?= e(duration_label($s['time_in'])) ?></span>).</span></div><?php endforeach; ?>
<?php foreach ($upcoming as $r): $arrival = strtotime($r['arrival_at']); ?><div class="alert alert-blue"><span><?= icon('calendar', 16) ?> Reservation <b><?= e($r['code']) ?></b> at <b><?= e($r['lot_name']) ?></b> for <span class="plate"><?= e($r['plate_number']) ?></span>, <?= e(when($r['arrival_at'], 'M j, g:i A')) ?> · <span class="countdown"><?= $arrival > time() ? 'arrive in' : 'held for' ?> <b data-until="<?= $arrival > time() ? $arrival : strtotime($r['expires_at']) ?>"><?= e(countdown_label(($arrival > time() ? $arrival : strtotime($r['expires_at'])) - time())) ?></b></span></span><a href="<?= e(url('customer/reservation', ['id' => $r['id']])) ?>">View</a></div><?php endforeach; ?>
<?= stats([
  ['Parking Visits', (string)$visits, 'From your vehicles', '', 'clock'],
  ['Vehicles', (string)count($vehicles), $vehicles ? 'Default: ' . $vehicles[0]['plate_number'] : 'Register one under My Vehicles', '', 'car'],
  ['Saved Parking', (string)$savedCount, 'On every device', '', 'heart'],
  ['To Review', (string)count($toReview), 'Paid visits without a review', '', 'star'],
]) ?>
<div class="columns">
  <section class="feed-column" aria-labelledby="feedHeading">
    <div class="feed-column-head">
      <h2 id="feedHeading"><?= $feed || !$cityFeed ? 'Reviews From Your Places' : 'Recently Reviewed in Zamboanga City' ?></h2>
      <p class="muted small"><?= $engagedAt ? 'The latest reviews and rates of the businesses you recently parked at or reserved.' : 'Park with a verified vehicle or make a reservation, and reviews of those businesses will show here.' ?></p>
    </div>
    <?php if ($feed): ?>
      <div class="feed-stream"><?php foreach ($feed as $r): ?><?= $post($r, $engagedAt[$r['lot_id']] ?? null) ?><?php endforeach; ?></div>
    <?php elseif ($cityFeed): ?>
      <div class="feed-stream"><?php foreach ($cityFeed as $r): ?><?= $post($r, null) ?><?php endforeach; ?></div>
    <?php else: ?>
      <section class="panel"><?= empty_state($engagedAt ? 'No reviews of your places yet' : 'No reviews yet', $engagedAt ? 'Be the first: rate a paid visit under Reviews and Rates.' : 'Reviews appear here as drivers rate their visits.') ?></section>
    <?php endif; ?>
  </section>
  <div>
    <?php if ($toReview): ?>
    <section class="panel"><div class="panel-head"><h2>Rate Your Visits</h2><a href="<?= e(url('customer/reviews')) ?>">View All</a></div>
      <ul class="rows"><?php foreach ($toReview as $s): ?><li><span class="tile-icon tile-icon-sm"><?= icon('star', 17) ?></span><div class="grow"><b><?= e($s['lot_name']) ?></b><small><span class="plate"><?= e($s['plate_number']) ?></span> · <?= e(when($s['time_out'], 'M j, g:i A')) ?></small></div><a class="btn btn-light btn-sm" href="<?= e(url('lot', ['id' => $s['lot_id'], 'visit' => $s['id']])) ?>#reviews">Rate</a></li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>
    <section class="panel"><div class="panel-head"><h2>My Vehicles</h2><a href="<?= e(url('customer/vehicles')) ?>">Manage</a></div>
      <?php if (!$vehicles): ?><?= empty_state('No vehicles yet', 'Register your vehicle to see its parking history.', '<a class="btn btn-primary btn-sm" href="' . e(url('customer/vehicles')) . '">Add Vehicle</a>') ?><?php else: ?>
      <ul class="rows"><?php foreach ($vehicles as $v): ?><li><span class="tile-icon tile-icon-sm"><?= icon(VEHICLE_ICONS[$v['vehicle_type']] ?? 'car', 18) ?></span><div class="grow"><span class="plate"><?= e($v['plate_number']) ?></span><small><?= e(trim(($v['color'] ?? '') . ' ' . ($v['make_model'] ?: $v['vehicle_type']))) ?></small></div><?= $v['is_default'] ? badge('Default', 'blue') : '' ?></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
  </div>
</div>
