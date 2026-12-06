<?= page_header('Saved Parking', 'Saved on your account, so they follow you to every device.', '<a class="btn" href="' . e(url('find', ['saved' => 1])) . '">' . icon('map') . 'Show on Map</a>') ?>
<?php if (!$lots): ?><section class="panel"><?= empty_state('No saved parking yet', 'Tap the heart on a parking business to save it.', '<a class="btn btn-primary" href="' . e(url('find')) . '">Find Parking</a>') ?></section>
<?php else: ?><div class="card-grid"><?php foreach ($lots as $lot): ?><?= partial('lot_card', ['lot' => $lot]) ?><?php endforeach; ?></div><?php endif; ?>
