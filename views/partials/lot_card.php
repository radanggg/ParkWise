<?php /** @var array $lot, bool $fav, bool $showFav, bool $onMap, string $back */ ?>
<article class="biz-card" data-lot-card="<?= $lot['id'] ?>" data-lat="<?= e($lot['latitude']) ?>" data-lng="<?= e($lot['longitude']) ?>">
  <img src="<?= e($lot['image']) ?>" alt="<?= e($lot['name']) ?>" loading="lazy">
  <div class="biz-body">
    <div class="biz-title"><h3><a href="<?= e(url('lot', ['id' => $lot['id']])) ?>"><?= e($lot['name']) ?></a></h3><?= state_badge($lot) ?></div>
    <ul class="biz-meta">
      <li><?= icon('pin', 16) ?><span><?= e($lot['address']) ?>, <?= e($lot['area']) ?></span></li>
      <li hidden><?= icon('nav', 16) ?><b data-distance></b></li>
      <li><?= icon('clock', 16) ?><span><?= e(hours_label($lot)) ?></span></li>
      <li><?= icon('star', 16) ?><?= rating($lot['rating'], $lot['review_count']) ?></li>
      <li><?= icon('file', 16) ?><b><?= e(rate_short($lot)) ?></b></li>
    </ul>
    <?= occupancy($lot) ?>
    <div class="biz-foot">
      <a class="btn btn-primary btn-sm" href="<?= e(url('lot', ['id' => $lot['id']])) ?>">View details</a>
      <?php if (!empty($onMap) && $lot['has_location'] && config('google_maps_key') !== ''): ?><button type="button" class="btn btn-sm" data-show-on-map="<?= $lot['id'] ?>">Show on map</button><?php endif; ?>
      <?php if (!empty($showFav)): ?><?= action_button('customer/favorite', ['lot_id' => $lot['id'], 'back' => $back ?? 'find'], icon('heart', 16) . '<span>' . ($fav ? 'Saved' : 'Save') . '</span>', 'btn btn-sm') ?><?php endif; ?>
    </div>
  </div>
</article>
