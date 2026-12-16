<?= page_header('Information Reports') ?>
<?php $n = array_column(db_all('SELECT status, COUNT(*) n FROM lot_reports GROUP BY status'), 'n', 'status'); ?>
<?= tab_nav([
  ['label' => 'Open', 'url' => url('admin/reports', ['status' => 'Open']), 'active' => $status === 'Open', 'icon' => 'flag', 'count' => (int)($n['Open'] ?? 0), 'tone' => 'amber'],
  ['label' => 'Resolved', 'url' => url('admin/reports', ['status' => 'Resolved']), 'active' => $status === 'Resolved', 'icon' => 'check', 'count' => (int)($n['Resolved'] ?? 0), 'tone' => 'green'],
  ['label' => 'All', 'url' => url('admin/reports', ['status' => 'all']), 'active' => $status === 'all', 'icon' => 'list', 'count' => (int)array_sum($n)],
], 'Report status') ?>
<section class="panel">
  <?php if (!$list['rows']): ?><?= empty_state('No reports') ?><?php else: ?>
  <ul class="report-list">
    <?php foreach ($list['rows'] as $r): ?>
    <li class="report-item">
      <div class="report-main">
        <div class="report-title"><a class="strong" href="<?= e(url('admin/business', ['id' => $r['lot_id']])) ?>"><?= e($r['lot_name']) ?></a><?= badge($r['topic'], 'blue') ?><?= status_badge($r['status'] === 'Open' ? 'Pending' : 'Completed') ?></div>
        <p><?= nl2br(e($r['details'])) ?></p>
        <small class="muted"><?= e($r['reporter_name']) ?> · <?= e(when($r['created_at'])) ?></small>
        <?php if ($r['status'] === 'Resolved'): ?><small class="muted">Resolved by <?= e($r['admin_name'] ?? 'Super Admin') ?> · <?= e(when($r['resolved_at'])) ?><?= $r['resolution_note'] ? ' · ' . e($r['resolution_note']) : '' ?></small><?php endif; ?>
      </div>
      <?php if ($r['status'] === 'Open'): ?>
      <form class="report-resolve" method="post" action="<?= e(url('admin/report/resolve')) ?>"<?= confirm_attrs(['title' => 'Mark this report resolved?', 'tone' => 'primary', 'icon' => 'flag', 'ok' => 'Mark Resolved',
        'text' => 'It moves to Resolved. Correct the business details first if the report is right.',
        'summary' => ['Business' => '=' . $r['lot_name'], 'Topic' => '=' . $r['topic'], 'Note' => 'note']]) ?>><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
        <label class="sr-only" for="note-<?= $r['id'] ?>">Resolution Note</label>
        <input id="note-<?= $r['id'] ?>" name="note" maxlength="500" placeholder="Resolution note (optional)">
        <button class="btn btn-primary btn-sm"><?= icon('check', 16) ?>Mark Resolved</button>
      </form>
      <?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
  <?= pager($list) ?><?php endif; ?>
</section>
