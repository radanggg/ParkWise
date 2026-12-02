<?= page_header('Saved Parking') ?>
<?php if (!$lots): ?><section class="panel"><?= empty_state('No saved businesses', '', '<a class="btn btn-primary" href="' . e(url('find')) . '">Find Parking</a>') ?></section>
<?php else: ?><div class="card-grid"><?php foreach ($lots as $lot): ?><?= partial('lot_card', ['lot' => $lot, 'fav' => true, 'showFav' => true, 'back' => 'customer/favorites']) ?><?php endforeach; ?></div><?php endif; ?>
