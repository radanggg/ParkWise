<?php
/**
 * Activity log as a table: when, activity (with its kind), what it was about, who did it and a note.
 * Pass $list (from paginate) for page buttons under the table, or $rows for a short list without pages.
 * @var ?array $list; ?array $rows; string $empty; bool $compact hides the note column
 */
$rows = isset($list) ? $list['rows'] : ($rows ?? []);
$compact = $compact ?? false;
$kinds = ['account' => 'Account', 'approval' => 'Approval', 'business' => 'Business', 'guard' => 'Guard', 'review' => 'Review', 'parking' => 'Parking', 'reservation' => 'Reservation'];
?>
<?php if (!$rows): ?><?= empty_state($empty ?? 'No activity recorded') ?><?php else: ?>
<div class="table-wrap"><table class="stackable log-table">
  <thead><tr><th>When</th><th>Activity</th><th>Subject</th><th>By</th><?php if (!$compact): ?><th>Note</th><?php endif; ?></tr></thead>
  <tbody>
  <?php foreach ($rows as $g): $kind = (string)($g['category'] ?? ''); ?>
    <tr>
      <td data-label="When" class="nowrap"><span class="log-when"><b><?= e(when($g['created_at'], 'M j, Y')) ?></b><small><?= e(when($g['created_at'], 'g:i A')) ?></small></span></td>
      <td data-label="Activity"><span class="log-act"><?= e($g['action']) ?><?php if (isset($kinds[$kind])): ?><em class="log-kind"><?= e($kinds[$kind]) ?></em><?php endif; ?></span></td>
      <td data-label="Subject"><?= e((string)$g['target']) ?></td>
      <td data-label="By"><?= e((string)$g['actor']) ?></td>
      <?php if (!$compact): ?><td data-label="Note" class="log-note"><?= $g['note'] ? e($g['note']) : '<span class="muted">—</span>' ?></td><?php endif; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php if (isset($list)): ?><?= pager($list) ?><?php endif; ?>
<?php endif; ?>
