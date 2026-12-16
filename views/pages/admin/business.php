<?php $labels = ['approve' => 'Approve', 'reject' => 'Reject', 'suspend' => 'Suspend business', 'reinstate' => 'Reinstate']; ?>
<a class="crumb" href="<?= e(url('admin/businesses')) ?>"><?= icon('back', 16) ?>Businesses</a>
<?= page_header($lot['name'], $lot['address'] . ', ' . $lot['area'], status_badge($lot['approval_status']) . state_badge($lot), 'businesses') ?>
<?php if ($change): ?>
<section class="panel chg-panel" aria-labelledby="chgTitle">
  <div class="panel-head"><div><h2 id="chgTitle"><?= icon('sliders', 18) ?>Change Request</h2><p class="muted small">Sent <?= e(when($change['created_at'], 'M j, Y · g:i A')) ?>. Drivers see the current details until you approve. Contact number and amenities are not part of it: the owner changes those directly.</p></div><?= badge('Waiting', 'amber') ?></div>
  <div class="panel-body">
    <?= partial('lot_change_rows', ['rows' => $change['rows']]) ?>
    <form class="form chg-decide" method="post" action="<?= e(url('admin/business/change')) ?>"><?= csrf_field() ?><input type="hidden" name="request_id" value="<?= (int)$change['id'] ?>">
      <?= field('reason', 'Reason (required to reject)', '', ['id' => '-chg', 'attrs' => 'maxlength="300"']) ?>
      <div class="actions"><button class="btn btn-primary" name="decision" value="approve"><?= icon('check', 16) ?>Approve Changes</button><button class="btn btn-danger" name="decision" value="reject">Reject</button></div>
    </form>
  </div>
</section>
<?php endif; ?>
<div class="columns"><div>
<section class="panel">
  <div class="panel-head"><div><h2>Business Documents</h2><p class="muted small">Verify all <?= count(LOT_DOCUMENTS) ?> before approving. Each should name this business or its owner, <?= e($lot['owner_name']) ?>, and be current.</p></div><?= $docsReady ? badge('Ready to approve', 'green') : badge('Not verified', 'amber') ?></div>
  <div class="panel-body doc-review-grid">
    <?php foreach (LOT_DOCUMENTS as $type => $help): $d = $docs[$type] ?? null; ?>
    <article class="doc-card doc-status-card status-<?= e($d['status'] ?? 'missing') ?>">
      <span class="doc-icon"><?= icon(LOT_DOCUMENT_ICONS[$type], 20) ?></span>
      <div class="grow">
        <div class="doc-status-head"><b><?= e($type) ?></b><?= $d ? status_badge($d['status']) : badge('Not uploaded', 'red') ?></div>
        <small><?= e($help) ?></small>
        <?php if ($d): ?>
          <p class="doc-file"><a target="_blank" href="<?= e(url('document', ['kind' => 'business', 'id' => $d['id']])) ?>"><?= icon('file', 14) ?>Open <?= e($d['file_name']) ?></a> · <?= number_format((int)$d['file_size'] / 1024) ?> KB · uploaded <?= e(when($d['uploaded_at'])) ?></p>
          <?php if ($d['reject_reason']): ?><p class="field-error">Rejected: <?= e($d['reject_reason']) ?></p><?php endif; ?>
          <?php if ($d['status'] !== 'verified'): ?>
          <form class="form doc-decide" method="post" action="<?= e(url('admin/business/document')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
            <?= field('reason', 'Reason (required to reject)', '', ['id' => 'd' . $d['id'], 'attrs' => 'maxlength="500"']) ?>
            <div class="actions"><button class="btn btn-primary btn-sm" name="decision" value="verify"><?= icon('check', 15) ?>Verify</button><button class="btn btn-danger btn-sm" name="decision" value="reject">Reject</button></div>
          </form>
          <?php endif; ?>
        <?php else: ?><p class="muted small">The owner has not uploaded this document yet.</p><?php endif; ?>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</section>
<?php if ($images): ?><section class="panel"><div class="panel-body photo-grid"><?php foreach ($images as $i): ?><img src="<?= e(lot_image_url($i['path'])) ?>" alt="Submitted photo"><?php endforeach; ?></div></section><?php endif; ?>
<section class="panel"><div class="panel-head"><h2>Business Information</h2></div><div class="panel-body"><dl class="info"><div><dt>Owner</dt><dd><a href="<?= e(url('admin/account', ['id' => $lot['owner_id']])) ?>"><?= e($lot['owner_name']) ?></a> <?= status_badge($lot['owner_status']) ?></dd></div><div><dt>Parking Type</dt><dd><?= e($lot['lot_type']) ?></dd></div><div><dt>Description</dt><dd><?= e($lot['description'] ?? 'None') ?></dd></div><div><dt>Contact</dt><dd><?= e($lot['contact_phone'] ?? 'Not provided') ?></dd></div><div><dt>Hours</dt><dd><?= e(hours_label($lot)) ?></dd></div><div><dt>Rates</dt><dd><?= rate_summary($lot) ?></dd></div><div><dt>Amenities</dt><dd><?= $lot['amenities'] ? e(implode(', ', array_map(static fn($c) => amenities()[$c] ?? $c, $lot['amenities']))) : 'None' ?></dd></div><div><dt>Coordinates</dt><dd><?= $lot['has_location'] ? e($lot['latitude'] . ', ' . $lot['longitude']) : 'Not set' ?></dd></div><div><dt>Active Guards</dt><dd><?= $guardCount ?></dd></div><div><dt>Registered</dt><dd><?= e(when($lot['created_at'])) ?></dd></div></dl></div></section>
<?php if ($lot['has_location']): ?><?= partial('parking_map', ['mapData' => $mapData, 'class' => 'map-short']) ?><?php endif; ?>
</div><div>
<?php if ($lot['removed_at']): ?><section class="panel"><div class="panel-head"><h2>Decision</h2></div><div class="panel-body"><p class="muted">The owner removed this business on <?= e(when($lot['removed_at'], 'M j, Y g:i A')) ?>. It is hidden from drivers and guards; its records are kept.</p></div></section><?php else: ?><section class="panel"><div class="panel-head"><h2>Decision</h2></div><div class="panel-body"><form class="form" method="post" action="<?= e(url('admin/business/decide')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $lot['id'] ?>"><?= field('reason', 'Remarks', '', ['type' => 'textarea', 'rows' => 3, 'hint' => 'Required when rejecting or suspending.', 'attrs' => 'maxlength="500"']) ?><?php if (isset(BUSINESS_DECISIONS[$lot['approval_status']]['approve']) && !$docsReady): ?><p class="note"><?= icon('info', 16) ?>Approve becomes available when all of its documents are verified.</p><?php endif; ?><div class="actions"><?php foreach (BUSINESS_DECISIONS[$lot['approval_status']] as $a => $_): ?><button class="btn <?= in_array($a, ['reject', 'suspend'], true) ? 'btn-danger' : 'btn-primary' ?>" name="decision" value="<?= $a ?>" <?= $a === 'approve' && !$docsReady ? 'disabled' : '' ?>><?= $labels[$a] ?></button><?php endforeach; ?></div></form></div></section><?php endif; ?>
<section class="panel"><div class="panel-head"><h2>Occupancy</h2></div><div class="panel-body"><?= occupancy($lot) ?></div></section>
<section class="panel"><div class="panel-head"><h2>Approval History</h2></div><?= partial('history', ['rows' => $history]) ?></section>
</div></div>
