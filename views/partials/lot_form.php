<?php
/** @var array $lot existing business, or empty when adding one; bool $wizard: sections are steps of the Add Parking Business pop-up */
// $skipContact: a change request of a published business leaves out the contact number, amenities and Close Temporarily (changed directly)
$skipContact = !empty($skipContact);
$v = static fn(string $k, mixed $d = '') => $lot[$k] ?? $d;
$step = static fn(int $n): string => !empty($wizard) ? ' data-step="' . $n . '"' : '';
$isOld = (bool)form_state()['old'];
$days = $isOld ? (array)old('open_days', []) : explode(',', $v('open_days', implode(',', WEEK_DAYS)));
$is24 = $isOld ? old('is_24h') === '1' : (bool)$v('is_24h', 1);
$plain = static fn(mixed $n) => $n === '' || $n === null ? '' : (string)(float)$n;
$time = static fn(?string $t) => $t ? substr($t, 0, 5) : '';
$chosen = $isOld ? (array)old('amenities', []) : ($lot['amenities'] ?? []);
// New businesses start with cars accepted; a failed submit keeps what the owner ticked.
$accepted = $isOld ? (array)old('vehicles', []) : ($lot ? $lot['vehicles'] : ['Car']);
?>
<fieldset class="form-section"<?= $step(1) ?>><header><h3>Business Information</h3></header><div class="form-grid">
  <?= field('name', 'Business Name', $v('name'), ['required' => true, 'class' => 'full', 'attrs' => 'minlength="3" maxlength="150"']) ?>
  <?= field('lot_type', 'Parking Type', $v('lot_type', 'Parking Lot'), ['required' => true, 'options' => array_combine(LOT_TYPES, LOT_TYPES)]) ?>
<?php if (!$skipContact): ?>  <?= field('contact_phone', 'Contact Number', $v('contact_phone'), ['type' => 'tel', 'required' => true, 'hint' => 'Shown to drivers. Needed before the business is approved.']) ?><?php endif; ?>
  <?php
  // Tap the gates and wings; names that are not in the list go under Other.
  $list = $lot ? $lot['entrance_list'] : ['Main Gate'];
  $picked = $isOld ? (array)old('entrance_pick', []) : array_values(array_intersect($list, ENTRANCE_PRESETS));
  $other = $isOld ? (string)old('entrance_other') : implode(', ', array_diff($list, ENTRANCE_PRESETS));
  $entErr = form_error('entrances');
  ?>
  <fieldset class="field full entrance-pick<?= $entErr ? ' has-error' : '' ?>"><legend>Entrances<span class="req" aria-hidden="true">*</span></legend>
    <div class="pill-row"><?php foreach (ENTRANCE_PRESETS as $p): ?><label class="filter-chip"><input type="checkbox" name="entrance_pick[]" value="<?= e($p) ?>" <?= in_array($p, $picked, true) ? 'checked' : '' ?>><span><?= e($p) ?></span></label><?php endforeach; ?></div>
    <label class="entrance-other" for="entranceOther"><span>Other</span><input id="entranceOther" name="entrance_other" value="<?= e($other) ?>" maxlength="255" placeholder="e.g. Gate 3, Mall Side" autocomplete="off"></label>
    <p class="hint">Tap every gate, or type other names separated by commas.</p>
    <?php if ($entErr): ?><p class="field-error" role="alert"><?= e($entErr) ?></p><?php endif; ?>
  </fieldset>
  <?= field('description', 'Description', $v('description'), ['type' => 'textarea', 'rows' => 3, 'optional' => true, 'class' => 'full', 'attrs' => 'maxlength="2000"']) ?>
</div>
<?php if (!$skipContact): ?>  <div class="field"><span class="legend">Amenities <span class="opt">Optional</span></span>
    <div class="amenity-checks"><?php foreach (amenities() as $code => $name): ?><label class="amenity-check"><input type="checkbox" name="amenities[]" value="<?= e($code) ?>" <?= in_array($code, $chosen, true) ? 'checked' : '' ?>><span><?= icon(amenity_icon($code), 18) ?><?= e($name) ?></span></label><?php endforeach; ?></div><?php if ($why = form_error('amenities')): ?><p class="field-error"><?= e($why) ?></p><?php endif; ?>
  </div><?php endif; ?>
</fieldset>
<fieldset class="form-section loc"<?= $step(2) ?> data-loc><header><h3>Location</h3><p>Choose the barangay, find the street, then move the map until the pin sits on the entrance.</p></header>
  <?php $points = area_points(); $areaVal = (string)($isOld ? old('area_id') : $v('area_id')); $addrErr = form_error('latitude') ?? form_error('address'); ?>
  <div class="loc-fields">
    <div class="field <?= form_error('area_id') ? 'has-error' : '' ?>"><label for="f-area_id"><span class="loc-num">1</span>Barangay or Zone<span class="req" aria-hidden="true">*</span></label>
      <select id="f-area_id" name="area_id" required data-loc-area>
        <option value="">Select the barangay</option>
        <?php foreach (areas() as $id => $name): ?><option value="<?= (int)$id ?>" <?= (string)$id === $areaVal ? 'selected' : '' ?><?= isset($points[$id]) ? ' data-lat="' . $points[$id][0] . '" data-lng="' . $points[$id][1] . '"' : '' ?>><?= e($name) ?></option><?php endforeach; ?>
      </select><?php if ($er = form_error('area_id')): ?><p class="field-error"><?= e($er) ?></p><?php endif; ?></div>
    <div class="field loc-street <?= $addrErr ? 'has-error' : '' ?>"><label for="f-street"><span class="loc-num">2</span>Street<span class="req" aria-hidden="true">*</span></label>
      <div class="loc-search"><?= icon('search', 16) ?><input type="search" id="f-street" value="<?= e((string)($isOld ? old('address') : $v('address'))) ?>" placeholder="Search the street, e.g. Pilar Street" autocomplete="off" required
        role="combobox" aria-expanded="false" aria-controls="streetList" aria-autocomplete="list" data-loc-street></div>
      <ul class="loc-suggest" id="streetList" role="listbox" hidden data-loc-list></ul>
      <p class="hint" data-loc-hint>Pick a street from the list. Moving the pin also fills it in.</p></div>
  </div>
  <input type="hidden" name="address" value="<?= e((string)($isOld ? old('address') : $v('address'))) ?>" data-loc-address>
  <input type="hidden" name="latitude" value="<?= e((string)($isOld ? old('latitude') : $v('latitude'))) ?>">
  <input type="hidden" name="longitude" value="<?= e((string)($isOld ? old('longitude') : $v('longitude'))) ?>">
  <div class="loc-full<?= $addrErr ? ' has-error' : '' ?>" aria-live="polite"><span class="loc-full-ico"><?= icon('pin', 18) ?></span>
    <div class="grow"><small><span class="loc-num">3</span>Pinned Address</small><b data-loc-full>Choose the barangay to start.</b><?php if ($addrErr): ?><p class="field-error"><?= e($addrErr) ?></p><?php endif; ?></div>
    <button type="button" class="btn btn-sm" data-locate data-locate-picker><?= icon('nav', 15) ?>Use My Location</button></div>
  <p class="muted small loc-note" data-locate-note role="status" hidden></p>
  <?= partial('parking_map', ['mapData' => [], 'picker' => true, 'class' => 'map-picker']) ?>
  <p class="muted small loc-tip"><?= icon('info', 14) ?>Drag the map, not the pin: the pin stays in the middle, like choosing a drop-off point in a ride app.</p>
</fieldset>
<fieldset class="form-section"<?= $step(3) ?>><header><h3>Vehicles, Slots and Rates</h3><p>Each vehicle type has its own spaces and rates. Each started hour is billed. Rate changes apply to new entries only.</p></header>
  <?php if ($er = form_error('vehicles')): ?><p class="alert alert-red" role="alert"><?= e($er) ?></p><?php endif; ?>
  <div class="rate-cards">
  <?php foreach (VEHICLE_CLASSES as $type): $on = in_array($type, $accepted, true); $r = $lot['rates'][$type] ?? []; $p = "rates[$type]"; ?>
    <div class="rate-card<?= $on ? '' : ' is-off' ?>" data-rate-card>
      <label class="rate-card-head"><input type="checkbox" name="vehicles[]" value="<?= e($type) ?>" <?= $on ? 'checked' : '' ?> data-rate-toggle><span class="rate-card-icon"><?= icon(VEHICLE_ICONS[$type], 22) ?></span><span><b>Accept <?= e(strtolower(VEHICLE_PLURALS[$type])) ?></b><small><?= $type === 'Car' ? 'Cars, SUVs, vans and pickups' : 'Motorcycles and scooters' ?></small></span></label>
      <fieldset class="form-grid form-grid-3 rate-fields" data-rate-fields <?= $on ? '' : 'disabled' ?>><legend class="sr-only"><?= e(VEHICLE_PLURALS[$type]) ?> capacity and rates</legend>
        <?= field("{$p}[capacity]", 'Slots', $r['capacity'] ?? '', ['type' => 'number', 'required' => true, 'attrs' => 'min="1" max="10000"']) ?>
        <?= field("{$p}[initial_fee]", 'Initial Fee (₱)', $plain($r['initial_fee'] ?? ''), ['type' => 'number', 'required' => true, 'attrs' => 'min="0" max="999999.99" step="0.01"']) ?>
        <?= field("{$p}[initial_hours]", 'Initial Hours', $r['initial_hours'] ?? 1, ['type' => 'number', 'required' => true, 'attrs' => 'min="1" max="24"']) ?>
        <?= field("{$p}[hourly_rate]", 'Succeeding Hourly Rate (₱)', $plain($r['hourly_rate'] ?? ''), ['type' => 'number', 'required' => true, 'attrs' => 'min="0" max="999999.99" step="0.01"']) ?>
        <?= field("{$p}[daily_max]", 'Daily Maximum (₱)', $plain($r['daily_max'] ?? ''), ['type' => 'number', 'optional' => true, 'attrs' => 'min="0" max="999999.99" step="0.01"', 'hint' => 'Leave empty for no limit.']) ?>
        <?= field("{$p}[reserve_slots]", 'Reservable Slots', $r['reserve_slots'] ?? 0, ['type' => 'number', 'required' => true, 'attrs' => 'min="0" max="10000"', 'hint' => 'How many of these slots customers can reserve at once. 0 for none.']) ?>
      </fieldset>
    </div>
  <?php endforeach; ?>
  </div>
  <div class="form-grid"><?= field('grace_minutes', 'No Pay Until (minutes)', $v('grace_minutes', 0), ['type' => 'number', 'attrs' => 'min="0" max="120"', 'hint' => 'A vehicle that leaves within this many minutes pays nothing. Applies to all vehicles. 0 means every visit pays.']) ?></div>
</fieldset>
<fieldset class="form-section"<?= $step(3) ?>><header><h3>Reservations</h3><p>Turn them on by setting reservable slots above. 0 means no reservations.</p></header>
  <details class="how-it-works">
    <summary><?= icon('info', 16) ?>How reservations work</summary>
    <ol>
      <li><b>Book</b><span>A driver with an account books up to <?= RESERVATION_MAX_AHEAD_HOURS ?> hours ahead. Nothing is paid yet.</span></li>
      <li><b>Hold</b><span>One space is kept for them from <?= RESERVATION_LEAD_MINUTES ?> minutes before their arrival time.</span></li>
      <li><b>Arrive</b><span>The guard confirms the plate. The fee below is added when the vehicle leaves.</span></li>
      <li><b>No-show</b><span>Not there by the end of Hold After Arrival? The space is released to walk-ins.</span></li>
    </ol>
  </details>
  <div class="form-grid">
    <?= field('reservation_fee', 'Reservation Fee (₱)', $plain($v('reservation_fee', 0)) ?: '0', ['type' => 'number', 'required' => true, 'attrs' => 'min="0" max="999999.99" step="0.01"', 'hint' => 'Paid with the parking fee when the vehicle leaves. 0 for none.']) ?>
    <?= field('reservation_grace', 'Hold After Arrival (minutes)', $v('reservation_grace', 10), ['type' => 'number', 'attrs' => 'min="5" max="15"', 'hint' => 'How long a late driver still has their space: 5 to 15 minutes.']) ?>
  </div>
</fieldset>
<fieldset class="form-section"<?= $step(4) ?>><header><h3>Operating Hours</h3></header>
  <div class="field <?= form_error('open_days') ? 'has-error' : '' ?>"><span class="legend">Operating Days</span><div class="checks"><?php foreach (WEEK_DAYS as $d): ?><label class="check"><input type="checkbox" name="open_days[]" value="<?= $d ?>" <?= in_array($d, $days, true) ? 'checked' : '' ?>><?= $d ?></label><?php endforeach; ?></div><?php if ($er = form_error('open_days')): ?><p class="field-error"><?= e($er) ?></p><?php endif; ?></div>
  <label class="check"><input type="checkbox" name="is_24h" value="1" data-toggle-target="hoursFields" <?= $is24 ? 'checked' : '' ?>>Open 24 Hours</label>
  <div class="form-grid" id="hoursFields"><?= field('opens_at', 'Opening Time', $time($v('opens_at', null)), ['type' => 'time']) ?><?= field('closes_at', 'Closing Time', $time($v('closes_at', null)), ['type' => 'time', 'hint' => 'Overnight hours are supported.']) ?></div>
  <?php if ($lot && !$skipContact): ?><label class="check"><input type="checkbox" name="is_closed" value="1" <?= ($isOld ? old('is_closed') === '1' : $v('is_closed')) ? 'checked' : '' ?>>Temporarily Closed</label><?php endif; ?>
</fieldset>
