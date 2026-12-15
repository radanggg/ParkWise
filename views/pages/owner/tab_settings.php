<?php
/**
 * Settings of one business, in the same design as the account Settings page: a profile banner, a search box with
 * Expand All, and expandable sections (Business Information, Photos, Documents and Privacy). ?section= opens one.
 * @var array $lot, $images, $docs; string $section a SETTINGS_SECTIONS key
 */
$verifiedDocs = count(array_filter($docs, static fn($d) => $d['status'] === 'verified'));
$docsToFix = count(LOT_DOCUMENTS) - count(array_filter($docs, static fn($d) => $d['status'] !== 'rejected'));
$coverRow = null;
foreach ($images as $i) {
    if ($i['is_cover'] || !$coverRow) {
        $coverRow = $i;
    }
}
$approvalTone = ['Approved' => 'is-green', 'Pending' => 'is-amber', 'Rejected' => 'is-red'][$lot['approval_status']] ?? '';
$card = static function (string $key, string $icon, string $title, string $summary, string $hint, string $keywords, string $body) use ($section): string {
    $open = $key === $section;
    return '<article class="acc' . ($open ? ' is-open' : '') . '" id="sec-' . $key . '" data-acc data-keywords="' . e($keywords) . '">'
        . '<button type="button" class="acc-head" data-acc-toggle aria-expanded="' . ($open ? 'true' : 'false') . '" aria-controls="body-' . $key . '">'
        . '<span class="acc-ico">' . icon($icon, 20) . '</span>'
        . '<span class="acc-title"><b>' . e($title) . '</b><small>' . $summary . '</small></span>'
        . '<span class="acc-hint">' . $hint . '</span><span class="acc-chev">' . icon('chevron', 16) . '</span></button>'
        . '<div class="acc-body" id="body-' . $key . '"><div class="acc-inner"><div class="acc-content">' . $body . '</div></div></div></article>';
};
?>
<section class="set-hero" aria-label="Business overview">
  <div class="set-hero-main">
    <span class="set-hero-avatar<?= $coverRow ? ' has-photo' : '' ?>"><?php if ($coverRow): ?><img src="<?= e(lot_image_url($coverRow['path'])) ?>" alt=""><?php else: ?>P<?php endif; ?></span>
    <div class="set-hero-text">
      <h1><?= e($lot['name']) ?><?php if ($lot['verified']): ?><span class="set-hero-check" title="Verified business"><?= icon('verified', 18) ?></span><?php endif; ?></h1>
      <p><?= e($lot['address']) ?></p>
      <div class="set-hero-pills">
        <span class="set-pill <?= $approvalTone ?>"><i></i><?= e($lot['approval_status']) ?></span>
        <span class="set-pill <?= ['green' => 'is-green', 'red' => 'is-red'][$lot['state_tone']] ?? 'is-amber' ?>"><i></i><?= e($lot['state']) ?></span>
        <span class="set-pill"><i></i><?= e($lot['lot_type']) ?></span>
      </div>
    </div>
  </div>
  <div class="set-hero-meta">
    <div><small>Total Slots</small><b><?= (int)$lot['total_spaces'] ?></b></div>
    <div><small>Registered</small><b><?= e(when($lot['created_at'], 'M Y')) ?></b></div>
  </div>
</section>

<div class="set-bar">
  <div><h2>Business Settings</h2><p class="muted small">Open a section below to update <?= e($lot['name']) ?>.</p></div>
  <div class="set-tools">
    <label class="set-search"><?= icon('search', 16) ?><span class="sr-only">Search settings</span>
      <input type="search" placeholder="Search settings..." data-settings-search autocomplete="off"></label>
    <button type="button" class="btn btn-sm btn-outline" data-acc-all>Expand All</button>
  </div>
</div>

<div class="set-nomatch" data-settings-nomatch hidden>
  <span class="rv-empty-icon"><?= icon('search', 20) ?></span>
  <h3>No matching settings found</h3>
  <p class="muted small">Try searching for rates, hours, entrances, photos or documents.</p>
  <button type="button" class="btn btn-primary btn-sm" data-settings-clear>Clear Search</button>
</div>

<div class="acc-stack">
<?php ob_start(); ?>
  <form class="form" method="post" action="<?= e(url('owner/business/update')) ?>"><?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>">
    <?= partial('lot_form', ['lot' => $lot]) ?>
    <div class="acc-actions"><button type="reset" class="btn" data-acc-cancel>Cancel</button><button class="btn btn-primary">Save Changes</button></div>
  </form>
<?php
echo $card('general', 'building', 'Business Information', e($lot['name']) . ' • ' . (int)$lot['total_spaces'] . ' slots • ' . e(hours_label($lot)), 'Edit',
    'business information name location address entrances slots rates reservations fee hours amenities contact', (string)ob_get_clean());

ob_start(); ?>
  <p class="muted small acc-lead">What drivers see on the map and the business page. The cover photo is shown first.</p>
  <?php if ($images): ?><div class="photo-grid"><?php foreach ($images as $i): ?><div><img src="<?= e(lot_image_url($i['path'])) ?>" alt=""><div class="actions"><?= $i['is_cover'] ? badge('Cover', 'blue') : action_button('owner/business/photo', ['lot_id' => $lot['id'], 'image_id' => $i['id'], 'do' => 'cover'], 'Set cover', 'link-btn') ?><?= action_button('owner/business/photo', ['lot_id' => $lot['id'], 'image_id' => $i['id'], 'do' => 'delete'], 'Remove', 'link-btn danger', 'Remove this photo?') ?></div></div><?php endforeach; ?></div>
  <?php else: ?><p class="muted">No photos yet. Drivers trust a business they can see: add the entrance and the parking area.</p><?php endif; ?>
  <?php if (count($images) < MAX_LOT_IMAGES): ?><form class="acc-actions acc-actions-split" method="post" enctype="multipart/form-data" action="<?= e(url('owner/business/photos')) ?>"><?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>"><input type="file" name="photos[]" multiple required accept=".jpg,.jpeg,.png,.webp" aria-label="Photos" class="photo-file"><button class="btn btn-primary"><?= icon('plus', 16) ?>Upload Photos</button></form><p class="hint">JPG, PNG or WebP, up to 5 MB each.</p><?php endif; ?>
<?php
echo $card('photos', 'camera', 'Photos', count($images) . ' of ' . MAX_LOT_IMAGES . ' photos' . ($images ? ' • cover set' : ''), '<span class="acc-count">' . count($images) . '</span>',
    'photos pictures images cover gallery upload', (string)ob_get_clean());

ob_start(); ?>
  <ul class="privacy-list acc-lead">
    <li><?= icon('lock', 15) ?>Only you and the ParkWise administrator can open these files.</li>
    <li><?= icon('lock', 15) ?>Drivers and guards never see them; drivers only see that the business is verified.</li>
    <li><?= icon('lock', 15) ?>Replacing a verified document sends it back to the administrator for review.</li>
  </ul>
  <?= partial('lot_documents', ['lot' => $lot, 'docs' => $docs, 'bare' => true]) ?>
<?php
$allVerified = $verifiedDocs === count(LOT_DOCUMENTS);
echo $card('documents', 'lock', 'Documents and Privacy', $verifiedDocs . ' of ' . count(LOT_DOCUMENTS) . ' documents verified • only you and the administrator can open them',
    $docsToFix ? badge($docsToFix . ' to fix', 'red') : badge($allVerified ? 'Verified' : 'Under review', $allVerified ? 'green' : 'amber'),
    'documents privacy permit clearance tax declaration registration fire safety fsic barangay mayor zoning', (string)ob_get_clean());
?>
</div>
