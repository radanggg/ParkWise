<?php $icons = ['account' => 'user', 'approval' => 'file', 'business' => 'building', 'review' => 'star', 'parking' => 'car', 'reservation' => 'calendar']; ?>
<ul class="rows notif-list">
<?php foreach ($items as $n): ?>
  <li class="<?= $n['is_read'] ? '' : 'is-unread' ?>"><span class="tile-icon tile-icon-sm"><?= icon($icons[$n['category']] ?? 'bell', 17) ?></span>
    <div class="grow"><b><?= e($n['title']) ?></b><?php if ($n['body']): ?><small><?= e($n['body']) ?></small><?php endif; ?><small class="when"><?= e(when($n['created_at'])) ?></small></div>
    <?php if ($n['link'] || !$n['is_read']): ?><?= action_button('notifications/open', ['id' => $n['id']], $n['link'] ? 'Open' : 'Mark read', 'btn btn-light btn-sm') ?><?php endif; ?></li>
<?php endforeach; ?>
</ul>
