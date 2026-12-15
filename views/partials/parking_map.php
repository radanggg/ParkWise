<?php /** @var array $mapData markers, string $class, bool $picker the business form's location picker, bool $overlay a panel floats over the left of the map, bool $ask false: do not ask for the driver's location, bool $select red pins that select a business, bool $red red pins with popups, bool $plain a pin only, no popup */ ?>
<div class="map-panel <?= e($class ?? '') ?>" data-parking-map>
  <div class="map-canvas" aria-label="<?= !empty($picker) ? 'Map: move it until the pin in the middle sits on the business entrance' : 'Map of parking businesses' ?>"></div>
  <?php if (!empty($picker)): ?><div class="pick-pin" aria-hidden="true"><svg viewBox="0 0 32 42" width="36" height="47"><path d="M16 1C7.7 1 1 7.6 1 15.8 1 27 16 41 16 41s15-14 15-25.2C31 7.6 24.3 1 16 1Z" fill="#0a4988" stroke="#fff" stroke-width="2"/><circle cx="16" cy="15.5" r="5.5" fill="#fff"/></svg><i></i></div><?php endif; ?>
  <p class="map-fallback muted" hidden></p>
  <script type="application/json"><?= json_embed(['key' => (string)config('maptiler_key'), 'center' => config('map_center'), 'lots' => $mapData ?? [], 'picker' => !empty($picker), 'overlay' => !empty($overlay), 'ask' => $ask ?? true, 'select' => !empty($select), 'red' => !empty($red), 'plain' => !empty($plain)]) ?></script>
</div>
