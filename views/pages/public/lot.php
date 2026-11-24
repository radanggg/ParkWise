<?php $photos = array_slice($images, 0, 4); ?>
<a class="crumb" href="<?= e(url('find')) ?>"><?= icon('back', 16) ?>Find Parking</a>
<?= page_header($lot['name'], $lot['address'] . ', ' . $lot['area'],
  '<a class="btn btn-primary" target="_blank" rel="noopener" href="' . e(directions_url($lot)) . '">' . icon('nav') . 'Directions</a>'
  . (current_role() === 'customer' ? action_button('customer/favorite', ['lot_id' => $lot['id'], 'back' => 'lot'], icon('heart') . ($isFavorite ? 'Saved' : 'Save'), 'btn') : '')) ?>
<div class="columns">
  <div>
    <?php if (count($photos) > 1): ?><div class="lot-photos"><img src="<?= e(lot_image_url($photos[0]['path'])) ?>" alt="<?= e($lot['name']) ?>"><div><?php foreach (array_slice($photos, 1) as $i => $p): ?><img src="<?= e(lot_image_url($p['path'])) ?>" alt="<?= e($lot['name']) ?>, photo <?= $i + 2 ?>"><?php endforeach; ?></div></div>
    <?php else: ?><div class="lot-photos single"><img src="<?= e($lot['image']) ?>" alt="<?= e($lot['name']) ?>"></div><?php endif; ?>
    <section class="panel"><div class="panel-head"><h2>About this parking business</h2><?= rating($lot['rating'], $lot['review_count']) ?></div><div class="panel-body">
      <p><?= $lot['description'] ? nl2br(e($lot['description'])) : '<span class="muted">No description provided.</span>' ?></p>
      <?php if ($lot['amenity_list']): ?><ul class="chips" aria-label="Amenities"><?php foreach ($lot['amenity_list'] as $a): ?><li><?= e($a) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <dl class="info"><div><dt>Address</dt><dd><?= e($lot['address']) ?>, <?= e($lot['area']) ?></dd></div><div><dt>Operating hours</dt><dd><?= e(hours_label($lot)) ?></dd></div><div><dt>Contact</dt><dd><?= $lot['contact_phone'] ? '<a href="tel:' . e(preg_replace('/[^+\d]/', '', $lot['contact_phone'])) . '">' . e($lot['contact_phone']) . '</a>' : 'Not provided' ?></dd></div><div><dt>Managed by</dt><dd><?= e($lot['owner_name']) ?></dd></div></dl>
    </div></section>
    <section class="panel" id="reviews"><div class="panel-head"><h2>Customer reviews</h2></div>
      <div class="panel-body"><?php if ($blockReason): ?><p class="muted"><?= e($blockReason) ?></p><?php else: ?>
        <form class="form" method="post" action="<?= e(url('customer/review')) ?>"><?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>">
          <?php if ($err = form_error('review')): ?><p class="field-error" role="alert"><?= e($err) ?></p><?php endif; ?>
          <?= field('rating', 'Your rating', $myReview['rating'] ?? 5, ['options' => [5 => '5 – Excellent', 4 => '4 – Good', 3 => '3 – Fair', 2 => '2 – Poor', 1 => '1 – Very poor'], 'required' => true]) ?>
          <?= field('comment', 'Your review', $myReview['comment'] ?? '', ['type' => 'textarea', 'rows' => 3, 'required' => true, 'attrs' => 'minlength="5" maxlength="1000"']) ?>
          <div><button class="btn btn-primary"><?= $myReview ? 'Update review' : 'Submit review' ?></button></div>
        </form><?php endif; ?></div>
      <?= partial('reviews', ['reviews' => $reviews]) ?>
    </section>
  </div>
  <div>
    <section class="panel"><div class="panel-head"><h2>Availability</h2><?= state_badge($lot) ?></div><div class="panel-body"><?= occupancy($lot, true) ?></div></section>
    <section class="panel"><div class="panel-head"><h2>Rates</h2></div><div class="panel-body"><ul class="biz-meta"><?php foreach (rate_rules($lot) as $r): ?><li><?= icon('check', 16) ?><span><?= e($r) ?></span></li><?php endforeach; ?></ul><p class="muted small">The rate at the time you enter applies to your whole visit.</p></div></section>
    <?php if ($lot['has_location']): ?><?= map_panel($mapData, ['class' => 'map-short']) ?><?php else: ?><section class="panel"><?= empty_state('Map location not set', 'Use the address to find this business.') ?></section><?php endif; ?>
  </div>
</div>
