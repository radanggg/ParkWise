<?php
/** What a change request changes: one row per detail, before and after. @var array $rows [label, before, after] */
?>
<div class="chg-table" role="table" aria-label="Requested changes">
  <div class="chg-row chg-head" role="row"><span role="columnheader">Detail</span><span role="columnheader">Now</span><span role="columnheader">Requested</span></div>
  <?php foreach ($rows as [$label, $old, $new]): ?>
  <div class="chg-row" role="row"><b role="cell"><?= e($label) ?></b><span role="cell" class="chg-old"><?= e($old !== '' ? $old : 'None') ?></span><span role="cell" class="chg-new"><?= icon('arrow', 14) ?><?= e($new !== '' ? $new : 'None') ?></span></div>
  <?php endforeach; ?>
</div>
