<?php
/**
 * Bell menu in the top bar: the latest notifications. Unread ones are blue with a dot, read ones are grey with a check.
 * Works as plain forms; app.js marks items read in place. @var array $items, int $unread
 */
$icons = ['account' => 'user', 'approval' => 'file', 'business' => 'building', 'review' => 'star', 'parking' => 'car', 'reservation' => 'calendar'];
$back = current_url();
$hidden = static fn(array $fields): string => csrf_field() . implode('', array_map(static fn($k, $v) => '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">', array_keys($fields), $fields));
?>
<details class="menu notif-menu" data-notif-menu>
  <summary class="notif-bell" aria-label="Notifications<?= $unread ? ", $unread unread" : '' ?>" title="Notifications"><?= icon('bell', 19) ?><i class="dot" data-notif-dot <?= $unread ? '' : 'hidden' ?>><?= $unread > 99 ? '99+' : $unread ?></i></summary>
  <div class="menu-panel notif-panel">
    <div class="notif-head">
      <div><b>Notifications</b><span class="notif-count<?= $unread ? '' : ' is-zero' ?>" data-notif-count><?= $unread ?> unread</span></div>
      <form method="post" action="<?= e(url('notifications/read')) ?>" data-notif-read-all><?= $hidden(['back' => $back]) ?><button class="link-btn" <?= $unread ? '' : 'disabled' ?>><?= icon('check', 15) ?>Mark all as read</button></form>
    </div>
    <?php if (!$items): ?>
      <div class="notif-empty"><span><?= icon('bell', 22) ?></span><b>No notifications yet</b><small>Updates about your account and parking appear here.</small></div>
    <?php else: ?>
      <div class="notif-tabs" role="group" aria-label="Show">
        <button type="button" class="is-on" data-notif-filter="all" aria-pressed="true">All</button>
        <button type="button" data-notif-filter="unread" aria-pressed="false">Unread</button>
      </div>
      <ul class="notif-items" data-notif-list>
        <?php foreach ($items as $n): $read = (bool)$n['is_read']; ?>
        <li class="notif-item <?= $read ? 'is-read' : 'is-unread' ?>" data-notif="<?= (int)$n['id'] ?>">
          <form method="post" action="<?= e(url('notifications/open')) ?>" class="notif-open"><?= $hidden(['id' => $n['id'], 'back' => $back]) ?>
            <button>
              <span class="notif-icon"><?= icon($icons[$n['category']] ?? 'bell', 17) ?></span>
              <span class="notif-text">
                <b><?= e($n['title']) ?></b>
                <?php if ($n['body']): ?><small><?= e($n['body']) ?></small><?php endif; ?>
                <span class="notif-meta"><span class="notif-state" data-notif-state><?= $read ? 'Read' : 'Unread' ?></span><span><?= e(when($n['created_at'])) ?></span></span>
              </span>
            </button>
          </form>
          <?php if (!$read): ?><form method="post" action="<?= e(url('notifications/read')) ?>" class="notif-mark" data-notif-mark><?= $hidden(['id' => $n['id'], 'back' => $back]) ?><button title="Mark as read" aria-label="Mark as read"><?= icon('check', 16) ?></button></form><?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
      <p class="notif-none" data-notif-none hidden>You're all caught up. No unread notifications.</p>
    <?php endif; ?>
    <div class="notif-legend" aria-hidden="true"><span><i class="legend-unread"></i>Unread</span><span><i class="legend-read"></i>Read</span><?php if ($items): ?><small>Latest <?= count($items) ?></small><?php endif; ?></div>
  </div>
</details>
