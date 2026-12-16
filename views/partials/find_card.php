<?php
/**
 * Result card of Find Parking, for guests and signed-in users: a photo panel with the free spaces, then the name,
 * verified badge, area and distance, the spaces and rate per vehicle type, an occupancy bar, the state and the actions.
 * Clicking the card finds the business on the map. The name and View Details open the business pop-up (lot_info_modal);
 * Reserve a Space opens the reservation pop-up (reserve_dialog).
 * @var array $lot; ?string $vehicle figures for one vehicle type; bool $guest; bool $canReserve
 */
$vehicle = $vehicle ?? null;
$guest = $guest ?? false;
$canReserve = $canReserve ?? false;
$fig = $vehicle !== null ? $lot['rates'][$vehicle] : null;
$suffix = $vehicle !== null ? "@$vehicle" : '';
$free = $fig ? $fig['available'] : $lot['available'];
$tone = $lot['state'] === 'Open' ? ($fig ? $fig['vacancy_tone'] : $lot['vacancy_tone']) : $lot['state_tone'];
$onMap = $lot['has_location'] && config('maptiler_key') !== '';
?>
<article class="ex-card" data-lot-card="<?= $lot['id'] ?>" data-lat="<?= e($lot['latitude']) ?>" data-lng="<?= e($lot['longitude']) ?>"<?= $onMap ? ' data-show-on-map="' . $lot['id'] . '"' : '' ?>>
  <button type="button" class="ex-thumb<?= $lot['cover'] ? '' : ' is-empty' ?>" data-open="lotInfo-<?= $lot['id'] ?>" tabindex="-1" aria-hidden="true">
    <?php if ($lot['cover']): ?><img src="<?= e($lot['image']) ?>" alt="" loading="lazy"><?php else: ?><span class="ex-mark">P</span><?php endif; ?>
    <span class="ex-free tone-<?= e($tone) ?>"><b <?= live($lot, 'available' . $suffix) ?>><?= $free ?></b><small>free</small></span>
  </button>
  <div class="ex-body">
    <div class="ex-title">
      <h3><button type="button" class="ex-name" data-open="lotInfo-<?= $lot['id'] ?>"><?= e($lot['name']) ?></button></h3>
      <button type="button" class="fav-btn fav-inline" data-save="<?= $lot['id'] ?>" aria-pressed="false" title="Save"><?= icon('heart', 16) ?><span class="sr-only">Save</span></button>
    </div>
    <p class="ex-sub"><?= verified_badge($lot) ?><span><?= icon('pin', 13) ?><?= e($lot['area']) ?></span><?php if ($lot['rating'] !== null): ?><span class="ex-rating"><?= icon('star', 12) ?><?= number_format($lot['rating'], 1) ?></span><?php endif; ?></p>
    <p class="ex-dist" hidden><?= icon('nav', 13) ?><b data-distance></b></p>
    <div class="ex-figures">
      <?php if ($fig || count($lot['rates']) < 2): ?>
        <span class="ex-capacity"><b <?= live($lot, 'available' . $suffix) ?>><?= $free ?></b> of <span <?= live($lot, 'total' . $suffix) ?>><?= $fig ? $fig['capacity'] : $lot['total_spaces'] ?></span> <?= $fig ? e(strtolower($vehicle)) . ' ' : '' ?>free</span>
      <?php else: ?>
        <span class="ex-capacity free-split"><?php foreach ($lot['rates'] as $t => $r): ?><span><?= icon(VEHICLE_ICONS[$t], 14) ?><b <?= live($lot, "available@$t") ?>><?= $r['available'] ?></b> <?= e(strtolower($t)) ?></span><?php endforeach; ?></span>
      <?php endif; ?>
      <?= vehicle_prices($lot, $vehicle) ?>
    </div>
    <?= freshness($lot) ?>
    <div class="meter" role="img" aria-label="<?= $fig ? $fig['pct'] : $lot['pct'] ?>% occupied"><i class="tone-<?= e($fig ? $fig['vacancy_tone'] : $lot['vacancy_tone']) ?>" <?= live($lot, 'bar' . $suffix) ?> style="width:<?= $fig ? $fig['pct'] : $lot['pct'] ?>%"></i></div>
    <div class="ex-foot">
      <?= state_badge($lot) ?>
      <span class="ex-actions">
        <?php if ($onMap): ?><button type="button" class="btn btn-sm btn-icon" data-show-on-map="<?= $lot['id'] ?>" title="Show on map"><?= icon('map', 15) ?><span class="sr-only">Show on map</span></button><?php endif; ?>
        <?php if (!$guest && $canReserve): ?>
          <button type="button" class="btn btn-sm btn-primary" data-reserve="<?= $lot['id'] ?>"><?= icon('calendar', 14) ?>Reserve a Space</button>
        <?php else: ?>
          <button type="button" class="btn btn-sm btn-primary" data-open="lotInfo-<?= $lot['id'] ?>">View Details</button>
        <?php endif; ?>
      </span>
    </div>
  </div>
</article>
