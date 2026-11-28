<form class="filters" method="get" action="index.php">
  <input type="hidden" name="r" value="owner/business"><input type="hidden" name="id" value="<?= $lot['id'] ?>"><input type="hidden" name="tab" value="<?= e($tab) ?>">
  <div class="field"><label for="r-from">From</label><input id="r-from" type="date" name="from" value="<?= e($from) ?>" max="<?= date('Y-m-d') ?>"></div>
  <div class="field"><label for="r-to">To</label><input id="r-to" type="date" name="to" value="<?= e($to) ?>" max="<?= date('Y-m-d') ?>"></div>
  <div class="filter-actions"><button class="btn btn-primary">Apply</button>
  <span class="actions"><?php foreach ([1 => 'Today', 7 => '7 days', 30 => '30 days'] as $n => $l): ?><a class="btn btn-sm" href="<?= e(url('owner/business', ['id' => $lot['id'], 'tab' => $tab, 'from' => date('Y-m-d', strtotime('-' . ($n - 1) . ' days')), 'to' => date('Y-m-d')])) ?>"><?= $l ?></a><?php endforeach; ?></span></div>
</form>
