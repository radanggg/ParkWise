<?php
/** Decisions on an application or business as a table: decision, when, who decided, and the reason. @var array $rows */
?>
<?php if (!$rows): ?><?= empty_state('No decisions recorded yet') ?><?php else: ?>
<div class="table-wrap"><table class="stackable log-table">
  <thead><tr><th>When</th><th>Decision</th><th>By</th><th>Reason</th></tr></thead>
  <tbody><?php foreach ($rows as $h): ?><tr>
    <td data-label="When" class="nowrap"><span class="log-when"><b><?= e(when($h['created_at'], 'M j, Y')) ?></b><small><?= e(when($h['created_at'], 'g:i A')) ?></small></span></td>
    <td data-label="Decision"><?= status_badge($h['decision']) ?></td>
    <td data-label="By"><?= e($h['admin_name'] ?? 'Administrator') ?></td>
    <td data-label="Reason" class="log-note"><?= $h['reason'] ? e($h['reason']) : '<span class="muted">—</span>' ?></td>
  </tr><?php endforeach; ?></tbody>
</table></div>
<?php endif; ?>
