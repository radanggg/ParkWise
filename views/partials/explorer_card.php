<?php
/** Result card on the signed-in Find Parking map. @var array $lot, ?string $vehicle figures for one vehicle type, bool $canReserve */
$vehicle = $vehicle ?? null;
$fig = $vehicle !== null ? $lot['rates'][$vehicle] : null;
$suffix = $vehicle !== null ? "@$vehicle" : '';
$free = $fig ? $fig['available'] : $lot['available'];
$tone = $lot['state'] === 'Open' ? ($fig ? $fig['vacancy_tone'] : $lot['vacancy_tone']) : $lot['state_tone'];
$href = url('lot', ['id' => $lot['id']]);
?>
<article class="ex-card" data-lot-card="<?= $lot['id'] ?>" data-lat="<?= e($lot['latitude']) ?>" data-lng="<?= e($lot['longitude']) ?>">
  <a class="ex-thumb<?= $lot['cover'] ? '' : ' is-empty' ?>" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
    <?php if ($lot['cover']): ?><img src="<?= e($lot['image']) ?>" alt="" loading="lazy"><?php else: ?><span class="lot-row-mark">P</span><?php endif; ?>
    <span class="ex-free tone-<?= e($tone) ?>"><b <?= live($lot, 'available' . $suffix) ?>><?= $free ?></b><small>free</small></span>
  </a>
  <div class="ex-body">
    <div class="ex-title">
      <h3><a href="<?= e($href) ?>"><?= e($lot['name']) ?></a></h3>
      <button type="button" class="fav-btn fav-inline" data-save="<?= $lot['id'] ?>" aria-pressed="false" title="Save"><?= icon('heart', 16) ?><span class="sr-only">Save</span></button>
    </div>
    <p class="ex-sub"><?= verified_badge($lot) ?><span><?= icon('pin', 13) ?><?= e($lot['area']) ?></span><span hidden><?= icon('nav', 13) ?><b data-distance></b></span><?php if ($lot['rating'] !== null): ?><span class="rating">★ <?= number_format($lot['rating'], 1) ?></span><?php endif; ?></p>
    <div class="ex-figures">
      <?php if ($fig || count($lot['rates']) < 2): ?>
        <span class="ex-capacity"><b <?= live($lot, 'available' . $suffix) ?>><?= $free ?></b> of <span <?= live($lot, 'total' . $suffix) ?>><?= $fig ? $fig['capacity'] : $lot['total_spaces'] ?></span> <?= $fig ? e(strtolower($vehicle)) . ' ' : '' ?>spaces free</span>
      <?php else: ?>
        <span class="ex-capacity free-split"><?php foreach ($lot['rates'] as $t => $r): ?><span><?= icon(VEHICLE_ICONS[$t], 13) ?><b <?= live($lot, "available@$t") ?>><?= $r['available'] ?></b> <?= e(strtolower($t)) ?></span><?php endforeach; ?></span>
      <?php endif; ?>
      <?= vehicle_prices($lot, $vehicle) ?>
    </div>
    <div class="meter" role="img" aria-label="<?= $fig ? $fig['pct'] : $lot['pct'] ?>% occupied"><i class="tone-<?= e($fig ? $fig['vacancy_tone'] : $lot['vacancy_tone']) ?>" <?= live($lot, 'bar' . $suffix) ?> style="width:<?= $fig ? $fig['pct'] : $lot['pct'] ?>%"></i></div>
    <div class="ex-foot">
      <?= state_badge($lot) ?>
      <span class="ex-actions">
        <?php if ($lot['has_location'] && config('maptiler_key') !== ''): ?><button type="button" class="btn btn-sm btn-icon" data-show-on-map="<?= $lot['id'] ?>" title="Show on map"><?= icon('map', 15) ?><span class="sr-only">Show on map</span></button><?php endif; ?>
        <?php if ($canReserve): ?>
          <a class="btn btn-sm" href="<?= e($href) ?>">Details</a>
          <a class="btn btn-primary btn-sm" href="<?= e(url('reserve', ['lot' => $lot['id']])) ?>"><?= icon('calendar', 15) ?>Reserve</a>
        <?php else: ?>
          <a class="btn btn-primary btn-sm" href="<?= e($href) ?>">View Details</a>
        <?php endif; ?>
      </span>
    </div>
  </div>
</article>
