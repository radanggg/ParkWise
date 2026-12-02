<?php
/** Compact result row for Find Parking. @var array $lot, bool $fav, bool $showFav, ?string $vehicle figures for one vehicle type */
$vehicle = $vehicle ?? null;
$fig = $vehicle !== null ? $lot['rates'][$vehicle] : null;
$suffix = $vehicle !== null ? "@$vehicle" : '';
$free = $fig ? $fig['available'] : $lot['available'];
$tone = $lot['state'] === 'Open' ? ($fig ? $fig['vacancy_tone'] : $lot['vacancy_tone']) : $lot['state_tone'];
$href = url('lot', ['id' => $lot['id']]);
?>
<article class="lot-row" data-lot-card="<?= $lot['id'] ?>" data-lat="<?= e($lot['latitude']) ?>" data-lng="<?= e($lot['longitude']) ?>">
  <a class="lot-row-media<?= $lot['cover'] ? '' : ' is-empty' ?>" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
    <?php if ($lot['cover']): ?><img src="<?= e($lot['image']) ?>" alt="" loading="lazy"><?php else: ?><span class="lot-row-mark">P</span><?php endif; ?>
  </a>
  <div class="lot-row-body">
    <div class="lot-row-title">
      <h3><a href="<?= e($href) ?>"><?= e($lot['name']) ?></a></h3>
      <?php if (!empty($showFav)): ?><?= action_button('customer/favorite', ['lot_id' => $lot['id'], 'back' => 'find'], icon('heart', 17) . '<span class="sr-only">' . ($fav ? 'Remove from saved' : 'Save') . '</span>', 'fav-btn fav-inline' . ($fav ? ' is-saved' : '')) ?><?php endif; ?>
    </div>
    <p class="lot-row-sub"><?= verified_badge($lot) ?><span><?= icon('building', 14) ?><?= e($lot['lot_type']) ?></span><span><?= icon('pin', 14) ?><?= e($lot['area']) ?></span><span hidden><?= icon('nav', 14) ?><b data-distance></b></span></p>
    <p class="lot-row-sub"><?= state_badge($lot) ?><span><?= icon('clock', 14) ?><?= e(hours_label($lot)) ?></span><?php if ($lot['rating'] !== null): ?><span class="rating">★ <?= number_format($lot['rating'], 1) ?> <span class="muted">(<?= $lot['review_count'] ?>)</span></span><?php endif; ?></p>
    <?= amenity_icons($lot) ?>
  </div>
  <div class="lot-row-side">
    <div class="lot-free tone-<?= e($tone) ?>">
      <b <?= live($lot, 'available' . $suffix) ?>><?= $free ?></b>
      <?php if ($fig || count($lot['rates']) < 2): ?><small>of <span <?= live($lot, 'total' . $suffix) ?>><?= $fig ? $fig['capacity'] : $lot['total_spaces'] ?></span> <?= $fig ? e(strtolower($vehicle)) . ' spaces ' : '' ?>free</small>
      <?php else: ?><small class="free-split"><?php foreach ($lot['rates'] as $t => $r): ?><span><?= icon(VEHICLE_ICONS[$t], 13) ?><b <?= live($lot, "available@$t") ?>><?= $r['available'] ?></b> <?= e(strtolower($t)) ?></span><?php endforeach; ?></small><?php endif; ?>
    </div>
    <div class="meter" role="img" aria-label="<?= $fig ? $fig['pct'] : $lot['pct'] ?>% occupied"><i class="tone-<?= e($fig ? $fig['vacancy_tone'] : $lot['vacancy_tone']) ?>" <?= live($lot, 'bar' . $suffix) ?> style="width:<?= $fig ? $fig['pct'] : $lot['pct'] ?>%"></i></div>
    <?= vehicle_prices($lot, $vehicle) ?>
    <div class="lot-row-actions">
      <?php if ($lot['has_location'] && config('maptiler_key') !== ''): ?><button type="button" class="btn btn-light btn-sm btn-icon" data-show-on-map="<?= $lot['id'] ?>" title="Show on map"><?= icon('map', 16) ?><span class="sr-only">Show on map</span></button><?php endif; ?>
      <a class="btn btn-primary btn-sm" href="<?= e($href) ?>">View Details</a>
    </div>
  </div>
</article>
