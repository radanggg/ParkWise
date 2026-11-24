<?= page_header('Find Parking', 'Walk-in parking businesses with live availability.', '<button type="button" class="btn" data-locate>' . icon('nav') . 'Use my location</button>') ?>
<p class="muted" data-locate-note hidden role="status"></p>
<section class="panel"><form class="filters" method="get" action="index.php" role="search">
  <input type="hidden" name="r" value="find">
  <div class="field grow"><label for="q">Name, address or amenity</label><input id="q" name="q" value="<?= e(query('q')) ?>"></div>
  <div class="field"><label for="area">Area</label><select id="area" name="area"><option value="">All areas</option><?php foreach ($areas as $a): ?><option <?= query('area') === $a ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="min">Minimum available</label><input id="min" type="number" min="0" name="min_available" value="<?= e(query('min_available')) ?>"></div>
  <div class="field"><label for="rate">Max hourly rate (₱)</label><input id="rate" type="number" min="0" step="0.01" name="max_rate" value="<?= e(query('max_rate')) ?>"></div>
  <div class="field"><label for="stars">Rating</label><select id="stars" name="min_rating"><?php foreach (['' => 'Any', '3' => '3 and up', '4' => '4 and up'] as $k => $l): ?><option value="<?= $k ?>" <?= query('min_rating') === (string)$k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="sort">Sort by</label><select id="sort" name="sort"><?php foreach (['' => 'Name', 'available' => 'Most available', 'rate' => 'Lowest rate', 'rating' => 'Highest rated'] as $k => $l): ?><option value="<?= $k ?>" <?= query('sort') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <label class="check"><input type="checkbox" name="open" value="1" <?= query('open') === '1' ? 'checked' : '' ?>>Open now</label>
  <button class="btn btn-primary">Search</button><a class="btn" href="<?= e(url('find')) ?>">Clear</a>
</form></section>
<?php if (!$lots): ?><section class="panel"><?= empty_state('No parking businesses match', 'Remove a filter or search a different area.') ?></section>
<?php else: ?>
<p class="muted"><?= count($lots) ?> parking business<?= count($lots) === 1 ? '' : 'es' ?></p>
<div class="find-layout">
  <div class="card-grid" data-distance-list="sort"><?php foreach ($lots as $lot): ?><?= partial('lot_card', ['lot' => $lot, 'fav' => in_array($lot['id'], $favorites, true), 'showFav' => current_role() === 'customer', 'onMap' => true, 'back' => 'find']) ?><?php endforeach; ?></div>
  <?= map_panel($mapData, ['list' => false]) ?>
</div>
<?php endif; ?>
