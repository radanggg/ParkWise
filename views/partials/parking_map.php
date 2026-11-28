<?php /** @var array $mapData, string $class */ ?>
<div class="map-panel <?= e($class ?? '') ?>" data-parking-map>
  <div class="map-canvas" aria-label="Map of parking businesses"></div>
  <p class="map-fallback muted" hidden></p>
  <script type="application/json"><?= json_embed(['key' => (string)config('maptiler_key'), 'center' => config('map_center'), 'lots' => $mapData]) ?></script>
</div>
