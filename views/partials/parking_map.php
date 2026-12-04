<?php /** @var array $mapData markers, string $class, bool $picker the business form's location picker */ ?>
<div class="map-panel <?= e($class ?? '') ?>" data-parking-map>
  <div class="map-canvas" aria-label="<?= !empty($picker) ? 'Map: click or drag the pin to set the business location' : 'Map of parking businesses' ?>"></div>
  <p class="map-fallback muted" hidden></p>
  <script type="application/json"><?= json_embed(['key' => (string)config('maptiler_key'), 'center' => config('map_center'), 'lots' => $mapData ?? [], 'picker' => !empty($picker)]) ?></script>
</div>
