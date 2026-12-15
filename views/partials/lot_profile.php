<?php
/**
 * The full details of a business as a profile inside a pop-up (#lotProfile on the History page), fetched from lot/profile
 * so the customer never leaves the page: photos, rating, actions (reserve, directions, save, share, call), then tabs for the
 * overview, rates, reviews, photos and, for a customer, the reservation form.
 * @var array $lot, $images, $reviews, $summary, $mapData; bool $guest, $canReserve
 */
$names = amenities();
$free = $lot['available'];
$id = (int)$lot['id'];
$res = reservable_types($lot);
$tabs = ['overview' => 'Overview', 'rates' => 'Rates', 'reviews' => 'Reviews (' . $summary['count'] . ')'] + ($images ? ['photos' => 'Photos (' . count($images) . ')'] : []);
?>
<div class="prof" data-profile-root="<?= $id ?>">
  <header class="prof-photos<?= $images ? '' : ' is-empty' ?>">
    <?php if ($images): ?>
      <div class="prof-strip"><?php foreach (array_slice($images, 0, 6) as $i => $p): ?><img src="<?= e(lot_image_url($p['path'])) ?>" alt="<?= e($lot['name']) ?>, photo <?= $i + 1 ?>"<?= $i ? ' loading="lazy"' : '' ?>><?php endforeach; ?></div>
    <?php else: ?>
      <span class="prof-noimg"><?= icon('building', 30) ?><small>No photos yet</small></span>
    <?php endif; ?>
    <button type="button" class="prof-close" data-close aria-label="Close"><?= icon('x', 16) ?></button>
  </header>

  <div class="prof-title">
    <h2 id="profName-<?= $id ?>"><?= e($lot['name']) ?> <?= verified_badge($lot) ?></h2>
    <p class="prof-rating"><?php if ($summary['count']): ?><b><?= number_format((float)$summary['average'], 1) ?></b><?= stars((int)round($summary['average'])) ?><span>(<?= $summary['count'] ?>)</span><?php else: ?><span>No reviews yet</span><?php endif; ?>
      <span class="prof-dot">·</span><span><?= e($lot['lot_type']) ?></span><span class="prof-dot">·</span><span><?= e($lot['area']) ?></span></p>
    <p class="prof-state"><?= state_badge($lot) ?><span><?= e(hours_label($lot)) ?></span><span class="prof-free<?= $free > 0 ? '' : ' is-full' ?>"><i aria-hidden="true"></i><?= $free > 0 ? '<b ' . live($lot, 'available') . '>' . $free . '</b> spaces free' : 'Currently full' ?></span></p>
  </div>

  <div class="prof-actions">
    <?php if ($canReserve): ?>
      <button type="button" class="prof-act is-primary" data-reserve="<?= $id ?>"><span><?= icon('calendar', 18) ?></span>Reserve</button>
    <?php elseif ($guest && $res): ?>
      <a class="prof-act is-primary" href="<?= e(url('reserve', ['lot' => $id])) ?>"><span><?= icon('calendar', 18) ?></span>Sign In to Reserve</a>
    <?php endif; ?>
    <a class="prof-act" target="_blank" rel="noopener" href="<?= e(directions_url($lot)) ?>"><span><?= icon('nav', 18) ?></span>Directions</a>
    <button type="button" class="prof-act" data-save="<?= $id ?>" aria-pressed="false"><span><?= icon('heart', 18) ?></span><b data-save-label>Save</b></button>
    <button type="button" class="prof-act" data-share="<?= e(url('lot', ['id' => $id])) ?>" data-share-title="<?= e($lot['name']) ?>"><span><?= icon('share', 18) ?></span>Share</button>
    <?php if ($lot['contact_phone']): ?><a class="prof-act" href="tel:<?= e(preg_replace('/[^+\d]/', '', $lot['contact_phone'])) ?>"><span><?= icon('phone', 18) ?></span>Call</a><?php endif; ?>
  </div>

  <nav class="prof-tabs" role="tablist" aria-label="Business details">
    <?php foreach ($tabs as $key => $label): ?><button type="button" role="tab" data-tab="<?= $key ?>" aria-selected="<?= $key === 'overview' ? 'true' : 'false' ?>"><?= e($label) ?></button><?php endforeach; ?>
    <?php if ($canReserve): ?><button type="button" role="tab" data-tab="reserve" data-reserve="<?= $id ?>" aria-selected="false"><?= icon('calendar', 14) ?>Reserve</button><?php endif; ?>
  </nav>

  <div class="prof-body">
    <section class="prof-panel" data-tab-panel="overview">
      <?php if ($lot['description']): ?><p class="prof-desc"><?= e($lot['description']) ?></p><?php endif; ?>
      <ul class="prof-info">
        <li><?= icon('pin', 18) ?><span><?= e($lot['address']) ?>, <?= e($lot['area']) ?>, <?= e($lot['city']) ?></span></li>
        <li><?= icon('clock', 18) ?><span><?= e(hours_label($lot)) ?><?php if ($lot['is_closed']): ?> · <b>Temporarily closed to new vehicles</b><?php endif; ?></span></li>
        <?php foreach ($lot['rates'] as $t => $r): ?><li><?= icon(VEHICLE_ICONS[$t], 18) ?><span><?= (int)$r['capacity'] ?> <?= e(strtolower(VEHICLE_PLURALS[$t])) ?> · <?= e(rate_short($r)) ?></span></li><?php endforeach; ?>
        <?php if ($lot['contact_phone']): ?><li><?= icon('phone', 18) ?><span><?= e($lot['contact_phone']) ?></span></li><?php endif; ?>
        <li><?= icon('user', 18) ?><span>Managed by <?= e($lot['owner_name']) ?></span></li>
      </ul>
      <div class="prof-block"><h3>Available Now</h3><?= occupancy($lot, true) ?></div>
      <div class="prof-block"><h3>Opening Hours</h3>
        <table class="hours-table"><tbody><?php foreach (week_hours($lot) as [$day, $hours, $today]): ?><tr class="<?= $today ? 'is-today' : '' ?><?= $hours === 'Closed' ? ' is-closed' : '' ?>"><th scope="row"><?= e($day) ?></th><td><?= e($hours) ?></td></tr><?php endforeach; ?></tbody></table></div>
      <div class="prof-block"><h3>Amenities</h3>
        <?php if ($lot['amenities']): ?><div class="lot-pop-tags"><?php foreach ($lot['amenities'] as $c): ?><span class="lot-pop-tag"><?= icon(amenity_icon($c), 14) ?><?= e($names[$c] ?? $c) ?></span><?php endforeach; ?></div>
        <?php else: ?><p class="muted small">No amenities listed.</p><?php endif; ?></div>
      <div class="prof-block"><h3>Location</h3>
        <?php if ($lot['has_location'] && config('maptiler_key') !== ''): ?><?= partial('parking_map', ['mapData' => $mapData, 'class' => 'map-short prof-map', 'plain' => true, 'ask' => false]) ?><?php endif; ?>
        <a class="btn btn-sm prof-dir" target="_blank" rel="noopener" href="<?= e(directions_url($lot)) ?>"><?= icon('nav', 15) ?>Get Directions</a></div>
    </section>

    <section class="prof-panel" data-tab-panel="rates" hidden>
      <?= $lot['rates'] ? rate_summary($lot) : '<p class="muted">Rates not set.</p>' ?>
      <p class="note"><?= icon('info', 16) ?>The rate at entry applies to the whole visit. Grace period: <?= (int)$lot['grace_minutes'] ?> minutes. Rates may change; confirm with the guard at the entrance.</p>
    </section>

    <section class="prof-panel" data-tab-panel="reviews" hidden>
      <?php if ($summary['count']): ?><?= partial('review_summary', ['summary' => $summary]) ?><?php endif; ?>
      <?= partial('reviews', ['reviews' => $reviews]) ?>
    </section>

    <?php if ($images): ?>
    <section class="prof-panel" data-tab-panel="photos" hidden>
      <div class="prof-gallery"><?php foreach ($images as $i => $p): ?><img src="<?= e(lot_image_url($p['path'])) ?>" alt="<?= e($lot['name']) ?>, photo <?= $i + 1 ?>" loading="lazy"><?php endforeach; ?></div>
    </section>
    <?php endif; ?>

    <?php if ($canReserve): ?>
    <section class="prof-panel" data-tab-panel="reserve" hidden><div data-reserve-slot></div></section>
    <?php endif; ?>
  </div>
</div>
