<?php
/** A business on the owner dashboard. @var array $lot, int $guards active guards, array $docs lot_document_state() */
$tone = $lot['state'] === 'Open' ? $lot['vacancy_tone'] : $lot['state_tone'];
$href = url('owner/business', ['id' => $lot['id']]);
[$docTone, $docText] = $docs['fix'] ? ['red', $docs['fix'] . ' document' . ($docs['fix'] === 1 ? '' : 's') . ' to upload or fix']
    : ($docs['pending'] ? ['amber', 'Documents under review'] : ['green', 'Documents verified']);
?>
<article class="ob-card" data-lot-card="<?= $lot['id'] ?>">
  <a class="ob-photo" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
    <img src="<?= e($lot['image']) ?>" alt="" loading="lazy">
    <span class="ob-approval"><?= status_badge($lot['approval_status']) ?></span>
    <span class="photo-chip tone-<?= e($tone) ?>"><b <?= live($lot, 'available') ?>><?= $lot['available'] ?></b> free · <span <?= live($lot, 'vacancy') ?>><?= e($lot['vacancy']) ?></span></span>
  </a>
  <div class="ob-body">
    <div class="ob-title"><h3><a href="<?= e($href) ?>"><?= e($lot['name']) ?></a></h3><?= state_badge($lot) ?></div>
    <p class="ob-address"><?= icon('pin', 14) ?><?= e($lot['address']) ?>, <?= e($lot['area']) ?></p>
    <dl class="ob-figures">
      <div><dt>Slots</dt><dd <?= live($lot, 'total') ?>><?= $lot['total_spaces'] ?></dd></div>
      <div><dt>Available</dt><dd <?= live($lot, 'available') ?>><?= $lot['available'] ?></dd></div>
      <div><dt>Occupied</dt><dd <?= live($lot, 'occupied') ?>><?= $lot['occupied'] ?></dd></div>
      <div><dt>Guards</dt><dd><?= $guards ?></dd></div>
    </dl>
    <div class="meter" role="img" aria-label="<?= $lot['pct'] ?>% in use"><i class="tone-<?= e($lot['vacancy_tone']) ?>" <?= live($lot, 'bar') ?> style="width:<?= $lot['pct'] ?>%"></i></div>
    <ul class="ob-types">
      <?php foreach ($lot['rates'] as $type => $r): ?><li><?= icon(VEHICLE_ICONS[$type], 15) ?><span><?= e(VEHICLE_PLURALS[$type]) ?></span><b <?= live($lot, "available@$type") ?>><?= $r['available'] ?></b><small>of <?= $r['capacity'] ?> free · <?= e(rate_short($r)) ?></small></li><?php endforeach; ?>
      <li><?= icon('clock', 15) ?><span><?= e(hours_label($lot)) ?></span></li>
    </ul>
    <p class="ob-docs tone-<?= $docTone ?>"><?= icon('file', 14) ?><?= e($docText) ?></p>
    <div class="ob-foot">
      <a class="btn btn-primary btn-sm" href="<?= e($href) ?>">View Details</a>
      <a class="btn btn-sm" href="<?= e(url('owner/business', ['id' => $lot['id'], 'tab' => 'guards'])) ?>"><?= icon('shield', 15) ?>Guards</a>
      <a class="btn btn-sm" href="<?= e(url('owner/business', ['id' => $lot['id'], 'tab' => 'documents'])) ?>"><?= icon('file', 15) ?>Documents</a>
    </div>
  </div>
</article>
