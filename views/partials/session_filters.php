<?php /** @var array $hidden */ ?>
<form class="filters" method="get" action="index.php">
  <?php foreach ($hidden as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
  <div class="field field-plate"><label for="s-q">Plate Number</label><input id="s-q" name="q" maxlength="15" placeholder="ABC 1234" value="<?= e(query('q')) ?>" autocomplete="off"></div>
  <div class="field"><label for="s-status">Status</label><select id="s-status" name="status"><?php foreach (['' => 'All', 'Active' => 'Parked', 'Completed' => 'Completed', 'Voided' => 'Voided'] as $k => $l): ?><option value="<?= $k ?>" <?= query('status') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="s-vehicle">Vehicle</label><select id="s-vehicle" name="vehicle"><option value="">All</option><?php foreach (VEHICLE_CLASSES as $t): ?><option <?= query('vehicle') === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="s-from">Entered from</label><input id="s-from" type="date" name="from" value="<?= e(query('from')) ?>"></div>
  <div class="field"><label for="s-to">Entered to</label><input id="s-to" type="date" name="to" value="<?= e(query('to')) ?>"></div>
  <div class="field"><label for="s-sort">Sort</label><select id="s-sort" name="sort"><?php foreach (['' => 'Newest entry', 'oldest' => 'Oldest entry', 'exit' => 'Latest exit', 'fee' => 'Highest fee', 'plate' => 'Plate'] as $k => $l): ?><option value="<?= $k ?>" <?= query('sort') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="filter-actions"><button class="btn btn-primary">Apply</button>
  <a class="btn" href="<?= e(url($hidden['r'], array_diff_key($hidden, ['r' => 1]))) ?>">Clear</a></div>
</form>
