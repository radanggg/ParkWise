<?php /** Rating summary of a business: the average with stars, the bars per star and the category scores. @var array $summary rating_breakdown() */ ?>
<div class="review-summary">
  <div class="review-score"><b><?= $summary['average'] !== null ? number_format($summary['average'], 1) : '–' ?></b><?= stars((int)round($summary['average'] ?? 0)) ?><small><?= $summary['count'] ?> <?= $summary['count'] === 1 ? 'review' : 'reviews' ?></small></div>
  <div class="review-breakdown">
  <ul class="review-bars"><?php foreach ($summary['stars'] as $n => $c): ?><li><span><?= $n ?> ★</span><span class="meter"><i style="width:<?= $summary['count'] ? round($c / $summary['count'] * 100) : 0 ?>%"></i></span><span><?= $c ?></span></li><?php endforeach; ?></ul>
  <?php if (array_filter(array_column($summary['categories'], 'count'))): ?><dl class="category-scores"><?php foreach ($summary['categories'] as $key => $c): ?><div><dt><?= e($c['label']) ?></dt><dd><?php if ($c['average'] !== null): ?><b><?= number_format($c['average'], 1) ?></b><span class="meter"><i style="width:<?= round($c['average'] / 5 * 100) ?>%"></i></span><?php else: ?><span class="muted small">Not rated</span><?php endif; ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
  </div>
</div>
