<?php /** @var array $mapData markers, string $class, bool $picker the business form's location picker, bool $overlay a panel floats over the left of the map, bool $ask false: do not ask for the driver's location, bool $select red pins that select a business, bool $red red pins with popups */ ?>
<div class="map-panel <?= e($class ?? '') ?>" data-parking-map>
  <div class="map-canvas" aria-label="<?= !empty($picker) ? 'Map: click or drag the pin to set the business location' : 'Map of parking businesses' ?>"></div>
  <p class="map-fallback muted" hidden></p>
  <script type="application/json"><?= json_embed(['key' => (string)config('maptiler_key'), 'center' => config('map_center'), 'lots' => $mapData ?? [], 'picker' => !empty($picker), 'overlay' => !empty($overlay), 'ask' => $ask ?? true, 'select' => !empty($select), 'red' => !empty($red)]) ?></script>
</div>
