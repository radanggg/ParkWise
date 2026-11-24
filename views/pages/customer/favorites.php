<?= page_header('Saved Parking', 'Businesses you saved for quick access.') ?>
<?php if (!$lots): ?><section class="panel"><?= empty_state('Nothing saved yet', 'Use Save on any parking business.', '<a class="btn btn-primary" href="' . e(url('find')) . '">Find Parking</a>') ?></section>
<?php else: ?><div class="card-grid"><?php foreach ($lots as $lot): ?><?= partial('lot_card', ['lot' => $lot, 'fav' => true, 'showFav' => true, 'back' => 'customer/favorites']) ?><?php endforeach; ?></div><?php endif; ?>
