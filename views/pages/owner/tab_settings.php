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
<div class="set-bar set-bar-tools">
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
<?php
// Before approval everything changes right away. Once published, the details drivers rely on need the administrator's
// approval (a change request); the contact number and amenities have their own section and change right away.
$published = lot_is_published($lot);
$change = $published ? lot_change_request($lot['id']) : null;
$waiting = $change && $change['status'] === 'Pending';
ob_start(); ?>
  <?php if (!$published): ?>
  <form class="form" method="post" action="<?= e(url('owner/business/update')) ?>"><?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>">
    <?= partial('lot_form', ['lot' => $lot]) ?>
    <div class="acc-actions"><button type="reset" class="btn" data-acc-cancel>Cancel</button><button class="btn btn-primary">Save Changes</button></div>
  </form>
  <?php elseif ($waiting): ?>
  <div class="chg-state is-waiting"><span class="chg-state-ico"><?= icon('clock', 20) ?></span><div><b>Waiting for the administrator</b><small>Sent <?= e(when($change['created_at'], 'M j, Y · g:i A')) ?>. Drivers keep seeing the current details until it is approved.</small></div>
    <?= action_button('owner/business/change/cancel', ['lot_id' => $lot['id']], 'Cancel Request', 'btn btn-sm', 'Cancel this change request? Nothing changes on the business.') ?></div>
  <?= partial('lot_change_rows', ['rows' => $change['rows']]) ?>
  <?php else: ?>
  <div class="chg-state"><span class="chg-state-ico"><?= icon('lock', 20) ?></span><div><b>Checked and published</b><small>Drivers rely on these details, so a change is sent to the administrator first. Edit below and send it; contact number and amenities change right away in their own section.</small></div></div>
  <?php if ($change && $change['status'] === 'Rejected'): ?><div class="alert alert-red"><span><b>Your last request was not approved:</b> <?= e($change['review_note']) ?></span></div><?php endif; ?>
  <?php if ($err = form_error('change')): ?><div class="alert alert-red" role="alert"><span><?= e($err) ?></span></div><?php endif; ?>
  <form class="form" method="post" action="<?= e(url('owner/business/update')) ?>"<?= confirm_attrs(['title' => 'Send this change request?', 'tone' => 'primary', 'icon' => 'sliders', 'ok' => 'Send Request',
    'text' => 'The administrator checks the changes before drivers see them. You can cancel the request while it waits.']) ?>><?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>"><input type="hidden" name="part" value="details">
    <?= partial('lot_form', ['lot' => $lot, 'skipContact' => true]) ?>
    <div class="acc-actions"><button type="reset" class="btn" data-acc-cancel>Cancel</button><button class="btn btn-primary"><?= icon('sliders', 16) ?>Send Change Request</button></div>
  </form>
  <?php endif; ?>
<?php
echo $card('general', $published ? 'lock' : 'building', 'Business Information', e($lot['name']) . ' • ' . (int)$lot['total_spaces'] . ' slots • ' . e(hours_label($lot)),
    $waiting ? badge('Change waiting', 'amber') : ($published ? '<span class="acc-lock">' . icon('lock', 14) . 'Request Change</span>' : 'Edit'),
    'business information name location address entrances slots rates reservations fee hours change request', (string)ob_get_clean());

if ($published):
    $chosen = form_state()['old'] ? (array)old('amenities', []) : $lot['amenities'];
    ob_start(); ?>
  <form class="form" method="post" action="<?= e(url('owner/business/update')) ?>"><?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>"><input type="hidden" name="part" value="contact">
    <p class="muted small acc-lead">These change right away; no approval is needed.</p>
    <?= field('contact_phone', 'Contact Number', $lot['contact_phone'], ['type' => 'tel', 'required' => true, 'hint' => 'Drivers call this number from the business page.']) ?>
    <div class="field"><span class="legend">Amenities <span class="opt">Optional</span></span>
      <div class="amenity-checks"><?php foreach (amenities() as $code => $name): ?><label class="amenity-check"><input type="checkbox" name="amenities[]" value="<?= e($code) ?>" <?= in_array($code, $chosen, true) ? 'checked' : '' ?>><span><?= icon(amenity_icon($code), 18) ?><?= e($name) ?></span></label><?php endforeach; ?></div>
      <?php if ($why = form_error('amenities')): ?><p class="field-error"><?= e($why) ?></p><?php endif; ?>
    </div>
    <div class="acc-actions"><button type="reset" class="btn" data-acc-cancel>Cancel</button><button class="btn btn-primary">Save</button></div>
  </form>
<?php
    echo $card('contact', 'phone', 'Contact and Amenities', e($lot['contact_phone'] ?: 'No contact number') . ' • ' . count($lot['amenities']) . ' amenities', 'Edit',
        'contact number phone amenities cctv covered restroom security', (string)ob_get_clean());
endif;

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
<a class="acc acc-link" data-acc data-keywords="history activity log entries exits payments reservations guards changes" href="<?= e(url('owner/business/history', ['id' => $lot['id']])) ?>">
  <span class="acc-head"><span class="acc-ico"><?= icon('clock', 20) ?></span><span class="acc-title"><b>View Business History</b><small>Every entry, exit, payment, reservation, guard and change at <?= e($lot['name']) ?></small></span><span class="acc-hint">Open</span><span class="acc-chev acc-go"><?= icon('arrow', 16) ?></span></span>
</a>
<div class="acc acc-link acc-remove" data-acc data-keywords="remove delete business close permanently stop listing">
  <span class="acc-head"><span class="acc-ico"><?= icon('alert', 20) ?></span><span class="acc-title"><b>Remove Business</b><small>Take <?= e($lot['name']) ?> off ParkWise for good. Its visits, receipts and reviews are kept.</small></span>
    <button type="button" class="btn btn-sm btn-danger" data-open="removeLotDialog">Remove</button></span>
</div></div>
<?php
$parked = (int)$lot['occupied'];
$booked = (int)db_value("SELECT COUNT(*) FROM reservations WHERE lot_id = ? AND status = 'Pending'", [$lot['id']]);
$guardJobs = (int)db_value("SELECT COUNT(*) FROM guard_assignments WHERE lot_id = ? AND status <> 'Removed'", [$lot['id']]);
?>
<dialog class="modal deactivate-pop" id="removeLotDialog" aria-labelledby="removeLotTitle"<?= form_error('remove_password') ? ' data-autoopen' : '' ?>>
  <form method="post" action="<?= e(url('owner/business/remove')) ?>"><?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>">
    <div class="deactivate-head"><span class="deactivate-ico"><?= icon('alert', 18) ?></span><h2 id="removeLotTitle">Remove <?= e($lot['name']) ?>?</h2>
      <button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x', 16) ?></button></div>
    <div class="deactivate-body">
      <?php if ($parked): ?>
      <p class="note note-red"><?= icon('alert', 16) ?><?= $parked ?> vehicle<?= $parked === 1 ? ' is' : 's are' ?> still parked. Record <?= $parked === 1 ? 'its' : 'their' ?> exit first; then the business can be removed.</p>
      <?php endif; ?>
      <p>Removing it will:</p>
      <ul class="deactivate-list">
        <li>take it off Find Parking and close its business page;</li>
        <?php if ($booked): ?><li>cancel <?= $booked ?> upcoming reservation<?= $booked === 1 ? '' : 's' ?> (the drivers are told);</li><?php endif; ?>
        <?php if ($guardJobs): ?><li>unassign <?= $guardJobs ?> guard<?= $guardJobs === 1 ? '' : 's' ?>, who can no longer sign in at its gate;</li><?php endif; ?>
        <li>keep its visits, receipts, reviews and history.</li>
      </ul>
      <p class="muted small">This cannot be undone. To stop taking vehicles for a while, close the business temporarily instead.</p>
      <?= field('remove_password', 'Enter your password to confirm', '', ['type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password" placeholder="Your ParkWise password"']) ?>
    </div>
    <div class="deactivate-foot"><button type="button" class="btn" data-close>Keep Business</button><button class="btn btn-danger-solid" <?= $parked ? 'disabled' : '' ?>>Remove Business</button></div>
  </form>
</dialog>
