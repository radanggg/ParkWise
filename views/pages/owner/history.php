<?php
/**
 * Business History: everything that happened at one business (entries, exits, payments, reservations, guards,
 * documents, changes and approvals), newest first, as a paged table with a search box and kind filters.
 * @var array $lot, $list (paginate), $counts category => n; string $kind, $q
 */
$link = static fn(array $more = []): string => e(url('owner/business/history', array_filter(['id' => $lot['id'], 'kind' => $kind, 'q' => $q] + $more, static fn($v) => $v !== '' && $v !== null)));
?>
<a class="crumb" href="<?= e(url('owner/business', ['id' => $lot['id'], 'tab' => 'settings'])) ?>"><?= icon('back', 16) ?>Settings</a>
<?= page_header('Business History', $lot['name'], '', 'history') ?>

<div class="hx-wrap">
  <form class="hx-search" method="get" action="index.php" role="search">
    <input type="hidden" name="r" value="owner/business/history"><input type="hidden" name="id" value="<?= $lot['id'] ?>"><?php if ($kind): ?><input type="hidden" name="kind" value="<?= e($kind) ?>"><?php endif; ?>
    <?= icon('search', 18) ?><label class="sr-only" for="hxq">Search history</label>
    <input id="hxq" type="search" name="q" value="<?= e($q) ?>" placeholder="Search history: a plate, a guard, an action..." autocomplete="off">
    <?php if ($q !== ''): ?><a class="hx-clear" href="<?= $link(['q' => null]) ?>" aria-label="Clear search"><?= icon('x', 16) ?></a><?php endif; ?>
  </form>
  <nav class="hx-kinds" aria-label="Kind of activity">
    <a href="<?= $link(['kind' => null]) ?>" class="<?= $kind === '' ? 'is-on' : '' ?>"><?= icon('list', 15) ?>All<b><?= (int)array_sum($counts) ?></b></a>
    <?php foreach (BUSINESS_HISTORY_KINDS as $k => [$label, $ic]): if (empty($counts[$k])) continue; ?>
      <a href="<?= $link(['kind' => $k]) ?>" class="<?= $kind === $k ? 'is-on' : '' ?>"><?= icon($ic, 15) ?><?= e($label) ?><b><?= (int)$counts[$k] ?></b></a>
    <?php endforeach; ?>
  </nav>

  <section class="panel log-panel hx-table">
    <?= partial('log_table', ['list' => $list, 'empty' => $q !== '' || $kind ? 'No matching activity' : 'No activity yet']) ?>
  </section>
</div>
