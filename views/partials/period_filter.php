<?php
/**
 * The date filter of a GET form: a calendar button that opens a small panel (day, month or year, quick picks, Clear).
 * The controller reads it with period_filter(). @var array $years rows with y; string $clear route
 */
$period = in_array(query('period'), ['day', 'month', 'year'], true) ? query('period') : '';
$yearList = array_column($years, 'y') ?: [date('Y')];
$day = valid_date(query('day')) ?: date('Y-m-d');
$month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', query('month')) ? query('month') : date('Y-m');
$year = preg_match('/^20\d{2}$/', query('year')) ? query('year') : date('Y');
$chosen = match ($period) { 'day' => date('M j, Y', strtotime($day)), 'month' => date('F Y', strtotime($month . '-01')), 'year' => $year, default => '' };
// Quick picks and Clear keep the search and the other filters; only the date changes
$keep = array_diff_key(array_filter($_GET, 'is_string'), array_flip(['r', 'page', 'period', 'day', 'month', 'year']));
$off = $period === '' ? ' disabled' : ''; // until the panel opens, so a plain search does not filter by date
?>
<details class="date-pop<?= $period ? ' is-on' : '' ?>" data-date-pop>
  <summary aria-label="Filter by date<?= $chosen ? ': ' . e($chosen) : '' ?>"><?= icon('calendar', 16) ?><span><?= $chosen ? e($chosen) : 'All time' ?></span><?= icon('chevron', 14) ?></summary>
  <div class="date-pop-panel">
    <p class="date-pop-title">Filter by date</p>
    <div class="date-pop-kind" role="radiogroup" aria-label="Show one">
      <?php foreach (['day' => 'Day', 'month' => 'Month', 'year' => 'Year'] as $k => $label): ?>
        <label><input type="radio" name="period" value="<?= $k ?>" <?= ($period ?: 'day') === $k ? 'checked' : '' ?><?= $off ?>><span><?= $label ?></span></label>
      <?php endforeach; ?>
    </div>
    <label class="date-pop-field date-pop-day"><span class="sr-only">Day</span><input type="date" name="day" value="<?= e($day) ?>" max="<?= date('Y-m-d') ?>"<?= $off ?>></label>
    <label class="date-pop-field date-pop-month"><span class="sr-only">Month</span><input type="month" name="month" value="<?= e($month) ?>" max="<?= date('Y-m') ?>"<?= $off ?>></label>
    <label class="date-pop-field date-pop-year"><span class="sr-only">Year</span><select name="year"<?= $off ?>><?php foreach ($yearList as $y): ?><option <?= (string)$year === (string)$y ? 'selected' : '' ?>><?= (int)$y ?></option><?php endforeach; ?></select></label>
    <div class="date-pop-quick">
      <a href="<?= e(url($clear, $keep + ['period' => 'day', 'day' => date('Y-m-d')])) ?>">Today</a>
      <a href="<?= e(url($clear, $keep + ['period' => 'month', 'month' => date('Y-m')])) ?>">This month</a>
      <a href="<?= e(url($clear, $keep + ['period' => 'year', 'year' => date('Y')])) ?>">This year</a>
    </div>
    <div class="date-pop-actions">
      <a class="btn btn-sm" href="<?= e(url($clear, $keep)) ?>"><?= $period ? 'Clear' : 'All time' ?></a>
      <button class="btn btn-primary btn-sm">Apply</button>
    </div>
  </div>
</details>
