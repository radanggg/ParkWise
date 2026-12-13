<?php
$photos = array_slice($images, 0, 5);
$names = amenities();
$has = static fn(string $code) => in_array($code, $lot['amenities'], true);
$phone = $lot['contact_phone'] ? '<a href="tel:' . e(preg_replace('/[^+\d]/', '', $lot['contact_phone'])) . '">' . e($lot['contact_phone']) . '</a>' : '<span class="muted">Not provided</span>';
$security = array_values(array_filter([$has('security') ? 'Security guard' : null, $has('cctv') ? 'CCTV' : null]));
$reportOpen = form_error('topic') || form_error('details');
$reservable = reservable_types($lot);
$canReserve = $reservable && !$isOwnLot && (!current_user() || is_customer());
// A customer reserves in the pop-up on this page; a guest signs in first and comes back with it open.
$reserveAttrs = $reserveForm ? 'type="button" data-reserve="' . $lot['id'] . '"' : 'href="' . e(url('reserve', ['lot' => $lot['id']])) . '"';
$reserveTag = $reserveForm ? 'button' : 'a';
?>
<a class="crumb" href="<?= e(url('find')) ?>"><?= icon('back', 16) ?>Find Parking</a>

<header class="lot-hero">
  <div class="lot-hero-text">
    <div class="lot-hero-tags"><?= verified_badge($lot) ?><?= state_badge($lot) ?></div>
    <h1><?= e($lot['name']) ?></h1>
    <p class="lot-hero-address"><?= icon('pin', 16) ?><?= e($lot['address']) ?>, <?= e($lot['area']) ?>, <?= e($lot['city']) ?></p>
    <ul class="lot-hero-facts">
      <li><?= icon('star', 15) ?><?= rating($lot['rating'], $lot['review_count']) ?></li>
      <li><?= icon('clock', 15) ?><?= e(hours_label($lot)) ?></li>
      <?php if ($lot['vehicles']): ?><li><?= icon(VEHICLE_ICONS[$lot['vehicles'][0]], 15) ?><b><?= e(implode(' · ', array_map(static fn($t) => VEHICLE_PLURALS[$t], $lot['vehicles']))) ?></b></li><?php endif; ?>
    </ul>
  </div>
  <div class="actions">
    <?php if ($canReserve): ?><<?= $reserveTag ?> class="btn btn-primary" <?= $reserveAttrs ?>><?= icon('calendar') ?>Reserve a Space</<?= $reserveTag ?>><?php endif; ?>
    <a class="btn <?= $canReserve ? '' : 'btn-primary' ?>" target="_blank" rel="noopener" href="<?= e(directions_url($lot)) ?>"><?= icon('nav') ?>Get Directions</a>
    <button type="button" class="btn save-btn" data-save="<?= $lot['id'] ?>" aria-pressed="false" title="Save"><?= icon('heart') ?><span data-save-label>Save</span></button>
  </div>
</header>

<?php if ($photos): ?>
<div class="lot-gallery count-<?= min(count($photos), 3) ?>"><?php foreach (array_slice($photos, 0, 3) as $i => $p): ?><img src="<?= e(lot_image_url($p['path'])) ?>" alt="<?= e($lot['name']) ?>, photo <?= $i + 1 ?>"<?= $i ? ' loading="lazy"' : '' ?>><?php endforeach; ?></div>
<?php endif; ?>

<nav class="section-nav" aria-label="On this page" data-section-nav>
  <a href="#overview">Overview</a><a href="#rates">Rates</a><a href="#hours">Hours</a><a href="#amenities">Amenities</a><a href="#location">Location</a><a href="#reviews">Reviews <span class="count"><?= $summary['count'] ?></span></a>
</nav>

<div class="columns lot-columns">
  <div>
    <section class="panel lot-section" id="overview">
      <div class="panel-head"><h2>Overview</h2></div>
      <div class="panel-body">
        <?php if ($lot['description']): ?><p class="lot-description"><?= nl2br(e($lot['description'])) ?></p><?php endif; ?>
        <dl class="glance">
          <div><dt>Type</dt><dd><?= e($lot['lot_type']) ?></dd></div>
          <div><dt>Vehicles</dt><dd><?= $lot['vehicles'] ? e(implode(', ', array_map(static fn($t) => VEHICLE_PLURALS[$t], $lot['vehicles']))) : '<span class="muted">Not set</span>' ?></dd></div>
          <div><dt>Rate</dt><dd><?= vehicle_prices($lot) ?></dd></div>
          <div><dt>Hours</dt><dd><?= e(hours_label($lot)) ?></dd></div>
          <div><dt>Capacity</dt><dd><?= e(implode(' · ', array_map(static fn($t, $r) => vehicle_count($r['capacity'], $t), array_keys($lot['rates']), $lot['rates']))) ?></dd></div>
          <div><dt>Security</dt><dd><?= $security ? e(implode(', ', $security)) : '<span class="muted">Not listed</span>' ?></dd></div>
          <div><dt>Covered</dt><dd><?= $has('covered') ? 'Yes' : 'No' ?></dd></div>
          <div><dt>Barangay</dt><dd><?= e($lot['area']) ?></dd></div>
          <div><dt>Contact</dt><dd><?= $phone ?></dd></div>
          <div><dt>Managed by</dt><dd><?= e($lot['owner_name']) ?></dd></div>
        </dl>
        <p class="updated-note"><?= icon('calendar', 15) ?>Details last updated <?= e(when($lot['updated_at'], 'M j, Y')) ?></p>
      </div>
    </section>

    <section class="panel lot-section" id="rates">
      <div class="panel-head"><h2>Rates</h2></div>
      <div class="panel-body">
        <?php if (!$lot['rates']): ?><p class="muted">Rates not set.</p><?php endif; ?>
        <div class="rate-groups"><?php foreach ($lot['rates'] as $t => $rate): ?><div class="rate-group"><h3><?= icon(VEHICLE_ICONS[$t], 18) ?><?= e(VEHICLE_PLURALS[$t]) ?><span class="muted small"><?= $rate['capacity'] ?> spaces</span></h3><ul class="rate-list"><?php foreach (rate_rules($rate) as $rule): ?><li><?= icon('check', 16) ?><span><?= e($rule) ?></span></li><?php endforeach; ?></ul></div><?php endforeach; ?></div>
        <p class="note"><?= icon('info', 16) ?>The rate at entry applies to the whole visit. Rates may change; confirm with the guard at the entrance.</p>
      </div>
    </section>

    <section class="panel lot-section" id="hours">
      <div class="panel-head"><h2>Operating Hours</h2><?= state_badge($lot) ?></div>
      <div class="panel-body">
        <?php if ($lot['is_closed']): ?><p class="alert alert-amber">Temporarily closed to new vehicles.</p><?php endif; ?>
        <table class="hours-table"><tbody><?php foreach (week_hours($lot) as [$day, $hours, $today]): ?>
          <tr class="<?= $today ? 'is-today' : '' ?><?= $hours === 'Closed' ? ' is-closed' : '' ?>"><th scope="row"><?= e($day) ?><?php if ($today): ?> <span class="today">Today</span><?php endif; ?></th><td><?= e($hours) ?></td></tr>
        <?php endforeach; ?></tbody></table>
        <p class="note"><?= icon('info', 16) ?>Hours may change on holidays and during city events.</p>
      </div>
    </section>

    <section class="panel lot-section" id="amenities">
      <div class="panel-head"><h2>Amenities</h2><span class="muted small"><?= count($lot['amenities']) ?> of <?= count($names) ?></span></div>
      <div class="panel-body">
        <ul class="amenity-list"><?php foreach ($names as $code => $name): ?>
          <li class="<?= $has($code) ? '' : 'is-off' ?>"><?= icon(amenity_icon($code), 18) ?><span><?= e($name) ?></span><?php if (!$has($code)): ?><span class="sr-only">(not available)</span><?php endif; ?></li>
        <?php endforeach; ?></ul>
      </div>
    </section>

    <section class="panel lot-section" id="location">
      <div class="panel-head"><h2>Location</h2><a class="btn btn-sm" target="_blank" rel="noopener" href="<?= e(directions_url($lot)) ?>"><?= icon('nav', 15) ?>Get Directions</a></div>
      <div class="panel-body">
        <p class="lot-address"><?= icon('pin', 16) ?><span><b><?= e($lot['address']) ?></b><br><?= e($lot['area']) ?>, <?= e($lot['city']) ?></span></p>
        <?php if ($lot['has_location']): ?><?= partial('parking_map', ['mapData' => $mapData, 'class' => 'map-short']) ?>
        <?php else: ?><div class="empty-inline"><?= icon('map', 18) ?>Map location not set. Directions use the address.</div><?php endif; ?>
      </div>
    </section>

    <section class="panel lot-section" id="reviews">
      <div class="panel-head"><h2>Reviews</h2></div>
      <?php if ($summary['count']): ?><div class="panel-body">
        <div class="review-summary">
          <div class="review-score"><b><?= $summary['average'] !== null ? number_format($summary['average'], 1) : '–' ?></b><?= stars((int)round($summary['average'] ?? 0)) ?><small><?= $summary['count'] ?> <?= $summary['count'] === 1 ? 'review' : 'reviews' ?></small></div>
          <div class="review-breakdown">
          <ul class="review-bars"><?php foreach ($summary['stars'] as $n => $c): ?><li><span><?= $n ?> ★</span><span class="meter"><i style="width:<?= $summary['count'] ? round($c / $summary['count'] * 100) : 0 ?>%"></i></span><span><?= $c ?></span></li><?php endforeach; ?></ul>
          <?php if (array_filter(array_column($summary['categories'], 'count'))): ?><dl class="category-scores"><?php foreach ($summary['categories'] as $key => $c): ?><div><dt><?= e($c['label']) ?></dt><dd><?php if ($c['average'] !== null): ?><b><?= number_format($c['average'], 1) ?></b><span class="meter"><i style="width:<?= round($c['average'] / 5 * 100) ?>%"></i></span><?php else: ?><span class="muted small">Not rated</span><?php endif; ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
          </div>
        </div>
      </div><?php endif; ?>
      <?= partial('reviews', ['reviews' => $reviews]) ?>
      <?php if (!$isOwnLot): ?>
      <div class="panel-foot review-form-wrap">
        <?php
        // Signed-in customers pick a paid visit from their history; the receipt form stays for any other visit.
        $customerError = form_error('review') && old('session_id') !== '';
        if ($myVisits):
            $ids = array_map(static fn($v) => (int)$v['id'], $myVisits);
            $unreviewed = array_values(array_filter($myVisits, static fn($v) => !$v['review_id']));
            $pick = (int)old('session_id', in_array($visitId, $ids, true) ? $visitId : (int)($unreviewed[0]['id'] ?? $ids[0]));
            $existing = current(array_filter($reviews, static fn($r) => (int)$r['session_id'] === $pick)) ?: [];
        ?>
        <details class="review-compose" <?= $customerError || $visitId ? 'open' : '' ?>>
          <summary class="btn btn-primary"><?= icon('star', 16) ?>Rate Your Visit</summary>
          <form class="form" method="post" action="<?= e(url('customer/review')) ?>"><?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>">
            <p class="note"><?= icon('info', 16) ?>Choose a paid visit from your parking history. Your review shows as <b><?= e(customer_display_name(current_user())) ?></b>. One review per visit; reviewing it again updates it.</p>
            <?php if ($customerError): ?><p class="alert alert-red" role="alert"><span><?= e(form_error('review')) ?></span></p><?php endif; ?>
            <?= field('session_id', 'Visit', $pick, ['required' => true, 'options' => array_combine($ids, array_map(static fn($v) => when($v['time_out'], 'M j, Y g:i A') . ' · ' . $v['plate_number'] . ($v['review_id'] ? ' · reviewed' : ''), $myVisits))]) ?>
            <div class="field"><span class="legend">Overall <span class="req" aria-hidden="true">*</span></span><?= star_input('rating', (int)old('rating', $existing['rating'] ?? 0), 'Overall rating', 28, true, 'c-') ?></div>
            <div class="field"><span class="legend">Scores <span class="opt">Optional</span></span>
              <div class="category-inputs"><?php foreach (REVIEW_CATEGORIES as $key => $label): ?><div class="category-input"><span><b><?= e($label) ?></b><small><?= e(REVIEW_CATEGORY_HINTS[$key]) ?></small></span><?= star_input("rating_$key", (int)old("rating_$key", $existing["rating_$key"] ?? 0), "$label score", 20, false, 'c-') ?></div><?php endforeach; ?></div>
            </div>
            <?= field('comment', 'Review', $existing['comment'] ?? '', ['id' => '-c', 'type' => 'textarea', 'rows' => 3, 'required' => true, 'attrs' => 'minlength="5" maxlength="1000" placeholder="Rates, security, space, ease of entry"']) ?>
            <div><button class="btn btn-primary"><?= $existing ? 'Update Review' : 'Post Review' ?></button></div>
          </form>
        </details>
        <?php endif; ?>
        <details class="review-compose" <?= form_error('review') && !$customerError ? 'open' : '' ?>>
          <summary class="btn <?= $myVisits ? 'btn-light' : 'btn-primary' ?>"><?= icon('star', 16) ?><?= $myVisits ? 'Review with a Receipt' : 'Rate Your Visit' ?></summary>
          <form class="form" method="post" action="<?= e(url('review')) ?>"><?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>">
            <p class="note"><?= icon('info', 16) ?>Use the receipt number and plate number from your parking receipt. One review per paid visit; sending again with the same receipt updates it.</p>
            <?php if (!$customerError && ($err = form_error('review'))): ?><p class="alert alert-red" role="alert"><span><?= e($err) ?></span></p><?php endif; ?>
            <div class="form-grid">
              <?= field('receipt_no', 'Receipt Number', '', ['required' => true, 'attrs' => 'maxlength="40" placeholder="PW-20261202-000123-K7QX" autocomplete="off" autocapitalize="characters"']) ?>
              <?= field('plate', 'Plate Number', '', ['required' => true, 'fresh' => old('reserve_form') === '1', 'attrs' => 'maxlength="15" placeholder="ABC 1234" autocomplete="off" autocapitalize="characters"']) ?>
            </div>
            <?= field('reviewer_name', 'Your Name', '', ['optional' => true, 'attrs' => 'maxlength="60" autocomplete="name"', 'hint' => 'Shown with your review. Leave empty to post as "Verified driver".']) ?>
            <div class="field"><span class="legend">Overall <span class="req" aria-hidden="true">*</span></span><?= star_input('rating', (int)old('rating', 0), 'Overall rating') ?></div>
            <div class="field"><span class="legend">Scores <span class="opt">Optional</span></span>
              <div class="category-inputs"><?php foreach (REVIEW_CATEGORIES as $key => $label): ?><div class="category-input"><span><b><?= e($label) ?></b><small><?= e(REVIEW_CATEGORY_HINTS[$key]) ?></small></span><?= star_input("rating_$key", (int)old("rating_$key", 0), "$label score", 20, false) ?></div><?php endforeach; ?></div>
            </div>
            <?= field('comment', 'Review', '', ['type' => 'textarea', 'rows' => 3, 'required' => true, 'attrs' => 'minlength="5" maxlength="1000" placeholder="Rates, security, space, ease of entry"']) ?>
            <div><button class="btn btn-primary">Post Review</button></div>
          </form>
        </details>
      </div>
      <?php endif; ?>
    </section>
  </div>

  <aside class="lot-aside">
    <section class="panel"><div class="panel-head"><h2>Availability</h2><?= state_badge($lot) ?></div><div class="panel-body"><?= occupancy($lot, true) ?></div></section>
    <section class="panel aside-card">
      <div class="panel-body">
        <div class="aside-price"><small>Rates</small><?= vehicle_prices($lot) ?></div>
        <?php if ($canReserve): ?><<?= $reserveTag ?> class="btn btn-primary btn-block" <?= $reserveAttrs ?>><?= icon('calendar') ?>Reserve a Space</<?= $reserveTag ?>>
        <p class="muted small">Held from <?= RESERVATION_LEAD_MINUTES ?> minutes before you arrive until <?= $lot['reservation_grace'] ?> minutes after. No prepayment.<?= current_user() ? '' : ' Needs a free account.' ?></p><?php endif; ?>
        <a class="btn btn-block <?= $canReserve ? '' : 'btn-primary' ?>" target="_blank" rel="noopener" href="<?= e(directions_url($lot)) ?>"><?= icon('nav') ?>Get Directions</a>
        <?php if ($lot['contact_phone']): ?><a class="btn btn-block" href="tel:<?= e(preg_replace('/[^+\d]/', '', $lot['contact_phone'])) ?>"><?= icon('phone') ?>Call <?= e($lot['contact_phone']) ?></a><?php endif; ?>
      </div>
      <div class="panel-foot aside-report">
        <?php if (!$isOwnLot): ?><button type="button" class="link-btn" data-open="reportDialog"><?= icon('flag', 15) ?>Report Incorrect Info</button><?php endif; ?>
      </div>
    </section>
  </aside>
</div>

<?php if ($nearby): ?>
<section class="nearby" aria-labelledby="nearbyTitle">
  <div class="section-row"><h2 id="nearbyTitle">More Parking Nearby</h2><a class="text-link" href="<?= e(url('find', ['area' => $lot['area_id']])) ?>">All in <?= e($lot['area']) ?> →</a></div>
  <div class="card-grid"><?php foreach ($nearby as $n): ?><?= partial('lot_card', ['lot' => $n]) ?><?php endforeach; ?></div>
</section>
<?php endif; ?>

<?php if (!$isOwnLot): ?>
<dialog id="reportDialog" class="modal" <?= $reportOpen ? 'data-autoopen' : '' ?> aria-labelledby="reportTitle">
  <div class="modal-head"><h2 id="reportTitle">Report Incorrect Info</h2><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <form class="form" method="post" action="<?= e(url('lot/report')) ?>"<?= confirm_attrs(['title' => 'Send this report?', 'tone' => 'primary', 'icon' => 'flag', 'ok' => 'Send Report',
    'text' => 'The ParkWise administrator reviews every report and updates the business details when they are wrong.',
    'summary' => ['Business' => '=' . $lot['name'], 'What is incorrect' => 'topic', 'Correction' => 'details', 'Your Name' => 'reporter_name']]) ?>><?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>">
    <p class="muted"><?= e($lot['name']) ?></p>
    <?= field('topic', 'What is incorrect?', '', ['required' => true, 'options' => ['' => 'Select'] + array_combine(REPORT_TOPICS, array_map(static fn($t) => $t === 'Closed' ? 'Permanently closed' : $t, REPORT_TOPICS))]) ?>
    <?= field('details', 'Correction', '', ['type' => 'textarea', 'rows' => 4, 'required' => true, 'attrs' => 'minlength="10" maxlength="1000" placeholder="Example: The rate is now ₱30 for the first 2 hours."']) ?>
    <?= field('reporter_name', 'Your Name', '', ['optional' => true, 'attrs' => 'maxlength="60" autocomplete="name"']) ?>
    <div class="actions form-actions"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Send Report</button></div>
  </form>
</dialog>
<?php endif; ?>

<?php if ($reserveForm && $canReserve): ?><?= partial('reserve_dialog', ['lots' => [$lot], 'form' => $reserveForm, 'from' => 'lot', 'openLot' => query('reserve') === '1' ? $lot['id'] : null]) ?><?php endif; ?>
