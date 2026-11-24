<ul class="rows">
<?php foreach ($items as $n): ?>
  <li><div class="grow"><b><?= e($n['title']) ?></b> <?= $n['is_read'] ? '' : badge('New', 'blue') ?><?php if ($n['body']): ?><small><?= e($n['body']) ?></small><?php endif; ?><small><?= e(when($n['created_at'])) ?></small></div>
  <?php if ($n['link'] || !$n['is_read']): ?><?= action_button('notifications/open', ['id' => $n['id']], $n['link'] ? 'Open' : 'Mark read', 'link-btn') ?><?php endif; ?></li>
<?php endforeach; ?>
</ul>
