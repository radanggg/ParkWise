<?php
/** Compact result row for Find Parking. @var array $lot, bool $fav, bool $showFav */
$tone = $lot['state'] === 'Open' ? $lot['vacancy_tone'] : $lot['state_tone'];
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
    <div class="lot-free tone-<?= e($tone) ?>"><b <?= live($lot, 'available') ?>><?= $lot['available'] ?></b><small>of <span <?= live($lot, 'total') ?>><?= $lot['total_spaces'] ?></span> free</small></div>
    <div class="meter" role="img" aria-label="<?= $lot['pct'] ?>% occupied"><i class="tone-<?= e($lot['vacancy_tone']) ?>" <?= live($lot, 'bar') ?> style="width:<?= $lot['pct'] ?>%"></i></div>
    <span class="biz-price"><?= e(rate_short($lot)) ?></span>
    <div class="lot-row-actions">
      <?php if ($lot['has_location'] && config('maptiler_key') !== ''): ?><button type="button" class="btn btn-light btn-sm btn-icon" data-show-on-map="<?= $lot['id'] ?>" title="Show on map"><?= icon('map', 16) ?><span class="sr-only">Show on map</span></button><?php endif; ?>
      <a class="btn btn-primary btn-sm" href="<?= e($href) ?>">View Details</a>
    </div>
  </div>
</article>
