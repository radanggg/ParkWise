<?php
/** @var array $lot existing business, or empty when adding one */
$v = static fn(string $k, mixed $d = '') => $lot[$k] ?? $d;
$isOld = (bool)form_state()['old'];
$days = $isOld ? (array)old('open_days', []) : explode(',', $v('open_days', implode(',', WEEK_DAYS)));
$is24 = $isOld ? old('is_24h') === '1' : (bool)$v('is_24h', 1);
$plain = static fn(mixed $n) => $n === '' || $n === null ? '' : (string)(float)$n;
$time = static fn(?string $t) => $t ? substr($t, 0, 5) : '';
?>
<fieldset class="form-section"><header><h3>Business details</h3></header><div class="form-grid">
  <?= field('name', 'Business name', $v('name'), ['required' => true, 'attrs' => 'minlength="3" maxlength="150"']) ?>
  <?= field('contact_phone', 'Contact number', $v('contact_phone'), ['type' => 'tel', 'optional' => true]) ?>
  <?= field('description', 'Description', $v('description'), ['type' => 'textarea', 'rows' => 3, 'optional' => true, 'class' => 'full', 'attrs' => 'maxlength="2000"']) ?>
  <?= field('amenities', 'Amenities', $v('amenities'), ['optional' => true, 'class' => 'full', 'hint' => 'Separate with commas, for example: CCTV, Covered parking, Well-lit.', 'attrs' => 'maxlength="255"']) ?>
</div></fieldset>
<fieldset class="form-section"><header><h3>Location</h3><p>Click the map or drag the marker. Coordinates place the business on the customer map.</p></header><div class="form-grid">
  <?= field('address', 'Street address', $v('address'), ['required' => true, 'attrs' => 'minlength="5" maxlength="255"']) ?>
  <?= field('area', 'City or area', $v('area'), ['required' => true, 'attrs' => 'minlength="2" maxlength="100"']) ?>
  <?= field('latitude', 'Latitude', $v('latitude'), ['optional' => true, 'attrs' => 'inputmode="decimal" placeholder="8.2280000"']) ?>
  <?= field('longitude', 'Longitude', $v('longitude'), ['optional' => true, 'attrs' => 'inputmode="decimal" placeholder="124.2452000"']) ?>
  </div><div class="actions"><button type="button" class="btn btn-sm" data-locate><?= icon('nav', 16) ?>Use my current location</button><span class="muted small" data-locate-note hidden role="status"></span></div>
  <?= map_panel([], ['picker' => true, 'class' => 'map-short']) ?></fieldset>
<fieldset class="form-section"><header><h3>Capacity and rates</h3><p>Every started hour is charged. Rate changes apply only to vehicles that enter afterwards.</p></header><div class="form-grid form-grid-3">
  <?= field('total_spaces', 'Total capacity (vehicles)', $v('total_spaces'), ['type' => 'number', 'required' => true, 'attrs' => 'min="1" max="10000"']) ?>
  <?= field('initial_fee', 'Initial fee (₱)', $plain($v('initial_fee')), ['type' => 'number', 'required' => true, 'attrs' => 'min="0" max="999999.99" step="0.01"']) ?>
  <?= field('initial_hours', 'Hours covered by initial fee', $v('initial_hours', 1), ['type' => 'number', 'required' => true, 'attrs' => 'min="1" max="24"']) ?>
  <?= field('hourly_rate', 'Succeeding hourly rate (₱)', $plain($v('hourly_rate')), ['type' => 'number', 'required' => true, 'attrs' => 'min="0" max="999999.99" step="0.01"']) ?>
  <?= field('grace_minutes', 'Free grace period (minutes)', $v('grace_minutes', 0), ['type' => 'number', 'attrs' => 'min="0" max="120"', 'hint' => '0 for none.']) ?>
  <?= field('daily_max', 'Maximum per 24 hours (₱)', $plain($v('daily_max')), ['type' => 'number', 'optional' => true, 'attrs' => 'min="0" max="999999.99" step="0.01"', 'hint' => 'Leave empty for no limit.']) ?>
</div></fieldset>
<fieldset class="form-section"><header><h3>Operating hours</h3></header>
  <div class="field <?= form_error('open_days') ? 'has-error' : '' ?>"><span class="legend">Operating days</span><div class="checks"><?php foreach (WEEK_DAYS as $d): ?><label class="check"><input type="checkbox" name="open_days[]" value="<?= $d ?>" <?= in_array($d, $days, true) ? 'checked' : '' ?>><?= $d ?></label><?php endforeach; ?></div><?php if ($er = form_error('open_days')): ?><p class="field-error"><?= e($er) ?></p><?php endif; ?></div>
  <label class="check"><input type="checkbox" name="is_24h" value="1" data-toggle-target="hoursFields" <?= $is24 ? 'checked' : '' ?>>Open 24 hours</label>
  <div class="form-grid" id="hoursFields"><?= field('opens_at', 'Opens at', $time($v('opens_at', null)), ['type' => 'time']) ?><?= field('closes_at', 'Closes at', $time($v('closes_at', null)), ['type' => 'time', 'hint' => 'A closing time earlier than the opening time means the next day.']) ?></div>
  <?php if ($lot): ?><label class="check"><input type="checkbox" name="is_closed" value="1" <?= ($isOld ? old('is_closed') === '1' : $v('is_closed')) ? 'checked' : '' ?>>Temporarily closed to new entries</label><?php endif; ?>
</fieldset>
