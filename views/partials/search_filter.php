<?php
/**
 * A search box with the day/month/year filter beside it, for a GET form; the controller reads q and period_filter().
 * @var string $id, $label, $placeholder, $route; array $years, $clearParams optional (kept by Clear); bool $filtered
 */
$q = trim(query('q'));
$rest = array_diff_key(array_filter($_GET, 'is_string'), ['r' => 1, 'q' => 1, 'page' => 1]);
?>
<div class="search-row">
  <div class="search-box">
    <?= icon('search', 16) ?>
    <label class="sr-only" for="<?= e($id) ?>"><?= e($label) ?></label>
    <input type="search" id="<?= e($id) ?>" name="q" value="<?= e($q) ?>" placeholder="<?= e($placeholder) ?>" maxlength="80" autocomplete="off" enterkeyhint="search">
    <?php if ($q !== ''): ?><a class="search-clear" href="<?= e(url($route, $rest)) ?>" aria-label="Clear search" title="Clear search"><?= icon('x', 14) ?></a><?php endif; ?>
  </div>
  <div class="search-date">
    <span class="search-date-icon" title="Filter by date" aria-hidden="true"><?= icon('calendar', 16) ?></span>
    <?= partial('period_filter', ['years' => $years, 'filtered' => $filtered, 'clear' => $route, 'clearParams' => $clearParams ?? []]) ?>
  </div>
</div>
