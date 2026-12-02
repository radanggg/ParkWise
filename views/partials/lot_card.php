<?php /** @var array $lot, bool $fav, bool $showFav, bool $onMap, string $back */ ?>
<article class="biz-card" data-lot-card="<?= $lot['id'] ?>" data-lat="<?= e($lot['latitude']) ?>" data-lng="<?= e($lot['longitude']) ?>">
  <div class="biz-photo<?= $lot['cover'] ? '' : ' is-empty' ?>">
    <img src="<?= e($lot['image']) ?>" alt="<?= e($lot['name']) ?>" loading="lazy">
    <span class="photo-chip tone-<?= e($lot['state'] === 'Open' ? $lot['vacancy_tone'] : $lot['state_tone']) ?>"><b <?= live($lot, 'available') ?>><?= $lot['available'] ?></b> free<span class="chip-vacancy"> · </span><span class="chip-vacancy" <?= live($lot, 'vacancy') ?>><?= e($lot['vacancy']) ?></span></span>
    <?php if (!empty($showFav)): ?><?= action_button('customer/favorite', ['lot_id' => $lot['id'], 'back' => $back ?? 'find'], icon('heart', 17) . '<span class="sr-only">' . ($fav ? 'Remove from saved' : 'Save') . '</span>', 'fav-btn' . ($fav ? ' is-saved' : '')) ?><?php endif; ?>
  </div>
  <div class="biz-body">
    <div class="biz-title"><h3><a href="<?= e(url('lot', ['id' => $lot['id']])) ?>"><?= e($lot['name']) ?></a></h3><?= state_badge($lot) ?></div>
    <ul class="biz-meta">
      <li><?= icon('pin', 15) ?><span><?= e($lot['address']) ?>, <?= e($lot['area']) ?></span></li>
      <li hidden><?= icon('nav', 15) ?><b data-distance></b></li>
      <li><?= icon('clock', 15) ?><span><?= e(hours_label($lot)) ?></span></li>
      <li><?= icon('star', 15) ?><?= rating($lot['rating'], $lot['review_count']) ?></li>
    </ul>
    <?php if ($lot['verified'] || $lot['amenities']): ?><div class="biz-tags"><?= verified_badge($lot) ?><?= amenity_icons($lot) ?></div><?php endif; ?>
    <?= occupancy($lot) ?>
    <div class="biz-foot">
      <span class="biz-price"><?= e(rate_short($lot)) ?></span>
      <span class="actions">
        <?php if (!empty($onMap) && $lot['has_location'] && config('maptiler_key') !== ''): ?><button type="button" class="btn btn-light btn-sm" data-show-on-map="<?= $lot['id'] ?>"><?= icon('map', 15) ?>Map</button><?php endif; ?>
        <a class="btn btn-primary btn-sm" href="<?= e(url('lot', ['id' => $lot['id']])) ?>">View Details</a>
      </span>
    </div>
  </div>
</article>
