<?php
/** Day / month / year filter inside a GET form; the controller reads it with period_filter(). @var array $years rows with y; bool $filtered; string $clear route; array $clearParams optional */
$period = in_array(query('period'), ['day', 'month', 'year'], true) ? query('period') : '';
$yearList = array_column($years, 'y') ?: [date('Y')];
?>
<div class="history-period">
  <div class="segmented segmented-4" role="radiogroup" aria-label="Period">
    <?php foreach (['' => 'All Time', 'day' => 'Day', 'month' => 'Month', 'year' => 'Year'] as $k => $label): ?>
      <label><input type="radio" name="period" value="<?= $k ?>" <?= $period === $k ? 'checked' : '' ?> data-autosubmit><span><?= $label ?></span></label>
    <?php endforeach; ?>
  </div>
  <div class="period-inputs">
    <label class="period-day"><span class="sr-only">Day</span><input type="date" name="day" data-autosubmit value="<?= e(query('day') ?: date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>"></label>
    <label class="period-month"><span class="sr-only">Month</span><input type="month" name="month" data-autosubmit value="<?= e(query('month') ?: date('Y-m')) ?>" max="<?= date('Y-m') ?>"></label>
    <label class="period-year"><span class="sr-only">Year</span><select name="year" data-autosubmit><?php foreach ($yearList as $y): ?><option <?= query('year') === (string)$y ? 'selected' : '' ?>><?= (int)$y ?></option><?php endforeach; ?></select></label>
  </div>
  <?php if ($filtered): ?><a class="btn btn-sm" href="<?= e(url($clear, $clearParams ?? [])) ?>">Clear</a><?php endif; ?>
</div>
