<section class="panel"><div class="panel-head"><h2>Customer reviews</h2><?= rating($lot['rating'], $lot['review_count']) ?></div><?= partial('reviews', ['reviews' => $reviews]) ?></section>
