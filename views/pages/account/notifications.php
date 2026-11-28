<?= page_header('Notifications', '', $list['total'] ? action_button('notifications/read', [], 'Mark all as read', 'btn') : '') ?>
<section class="panel"><?php if (!$list['rows']): ?><?= empty_state('No notifications yet') ?><?php else: ?><?= partial('notification_list', ['items' => $list['rows']]) ?><?= pager($list) ?><?php endif; ?></section>
