<?php
/**
 * Settings of one business, in sections: Business Information, Photos, and Documents and Privacy.
 * @var array $lot, $images, $docs; string $section a SETTINGS_SECTIONS key
 */
[$title, , $blurb] = SETTINGS_SECTIONS[$section];
?>
<div class="settings-layout">
  <nav class="panel settings-nav" aria-label="Settings sections">
    <?php foreach (SETTINGS_SECTIONS as $key => [$label, $ico, $text]): ?>
    <a href="<?= e(url('owner/business', ['id' => $lot['id'], 'tab' => 'settings', 'section' => $key])) ?>"<?= $key === $section ? ' class="is-on" aria-current="page"' : '' ?>><?= icon($ico, 18) ?><span><b><?= e($label) ?></b><small><?= e($text) ?></small></span></a>
    <?php endforeach; ?>
  </nav>
  <div class="settings-body">
  <?php if ($section === 'general'): ?>
    <section class="panel"><div class="panel-body"><form class="form" method="post" action="<?= e(url('owner/business/update')) ?>"><?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>"><?= partial('lot_form', ['lot' => $lot]) ?><div><button class="btn btn-primary">Save Changes</button></div></form></div></section>
  <?php elseif ($section === 'photos'): ?>
    <section class="panel"><div class="panel-head"><div><h2><?= e($title) ?></h2><p class="muted small"><?= e($blurb) ?>.</p></div><span class="muted small"><?= count($images) ?> of <?= MAX_LOT_IMAGES ?></span></div><div class="panel-body">
    <?php if ($images): ?><div class="photo-grid"><?php foreach ($images as $i): ?><div><img src="<?= e(lot_image_url($i['path'])) ?>" alt=""><div class="actions"><?= $i['is_cover'] ? badge('Cover', 'blue') : action_button('owner/business/photo', ['lot_id' => $lot['id'], 'image_id' => $i['id'], 'do' => 'cover'], 'Set cover', 'link-btn') ?><?= action_button('owner/business/photo', ['lot_id' => $lot['id'], 'image_id' => $i['id'], 'do' => 'delete'], 'Remove', 'link-btn danger', 'Remove this photo?') ?></div></div><?php endforeach; ?></div><?php else: ?><?= empty_state('No photos yet', 'Drivers trust a business they can see. Add the entrance and the parking area.') ?><?php endif; ?>
    <?php if (count($images) < MAX_LOT_IMAGES): ?><form class="actions" method="post" enctype="multipart/form-data" action="<?= e(url('owner/business/photos')) ?>"><?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>"><input type="file" name="photos[]" multiple required accept=".jpg,.jpeg,.png,.webp" aria-label="Photos" style="max-width:340px"><button class="btn">Upload Photos</button><span class="hint">JPG, PNG or WebP, up to 5 MB each.</span></form><?php endif; ?></div></section>
  <?php else: ?>
    <section class="panel privacy-card"><div class="panel-body">
      <span class="privacy-ico"><?= icon('lock', 20) ?></span>
      <div><h2>Who Can See Your Documents</h2>
        <ul class="privacy-list">
          <li><?= icon('check', 15) ?>Only you and the ParkWise administrator can open these files.</li>
          <li><?= icon('check', 15) ?>Drivers and guards never see them; drivers only see that the business is verified.</li>
          <li><?= icon('check', 15) ?>Replacing a verified document sends it back to the administrator for review.</li>
        </ul></div>
    </div></section>
    <?= partial('lot_documents', ['lot' => $lot, 'docs' => $docs]) ?>
  <?php endif; ?>
  </div>
</div>
