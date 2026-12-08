<?php /** The business's ownership documents: status, file, and upload or replace. @var array $lot, $docs lot_documents() */ ?>
<section class="panel">
  <div class="panel-head"><div><h2>Ownership Documents</h2><p class="muted small">Proof that the lot is yours and that the business may operate. The ParkWise administrator verifies them before drivers can see this business. Only you and the administrator can open them.</p></div></div>
  <div class="panel-body doc-review-grid">
    <?php foreach (LOT_DOCUMENTS as $type => $help): $d = $docs[$type] ?? null; $field = lot_document_field($type); ?>
    <article class="doc-card doc-status-card status-<?= e($d['status'] ?? 'missing') ?>">
      <span class="doc-icon"><?= icon(LOT_DOCUMENT_ICONS[$type], 20) ?></span>
      <div class="grow">
        <div class="doc-status-head"><b><?= e($type) ?></b><?= $d ? status_badge($d['status']) : badge('Missing', 'red') ?></div>
        <small><?= e($help) ?></small>
        <?php if ($d): ?>
          <p class="doc-file"><a target="_blank" href="<?= e(url('document', ['kind' => 'business', 'id' => $d['id']])) ?>"><?= icon('file', 14) ?><?= e($d['file_name']) ?></a> · <?= number_format((int)$d['file_size'] / 1024) ?> KB · uploaded <?= e(when($d['uploaded_at'], 'M j, Y')) ?><?= $d['name_on_doc'] ? ' · name: ' . e($d['name_on_doc']) : '' ?></p>
          <?php if ($d['status'] === 'rejected'): ?><p class="alert alert-red"><span><b>Rejected:</b> <?= e($d['reject_reason']) ?> Upload a corrected file.</span></p><?php endif; ?>
        <?php endif; ?>
        <form class="doc-replace form" method="post" enctype="multipart/form-data" action="<?= e(url('owner/business/document')) ?>"
          <?= ($d['status'] ?? '') === 'verified' ? confirm_attrs(['title' => "Replace the verified $type?", 'text' => 'The new file goes back to the administrator for review.', 'ok' => 'Replace', 'icon' => 'file']) : '' ?>>
          <?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>"><input type="hidden" name="doc_type" value="<?= e($type) ?>">
          <div class="form-grid">
            <?= field($field, $d ? 'New File' : 'File', '', ['type' => 'file', 'required' => true, 'attrs' => 'accept=".jpg,.jpeg,.png,.pdf"', 'hint' => 'JPG, PNG or PDF, up to 8 MB.']) ?>
            <?= field($field . '_name', 'Name on Document', $d['name_on_doc'] ?? ($type === 'Land Title' ? current_user()['full_name'] : ''), ['optional' => true, 'attrs' => 'maxlength="120"']) ?>
          </div>
          <div><button class="btn btn-sm <?= $d && $d['status'] !== 'rejected' ? '' : 'btn-primary' ?>"><?= icon('download', 15) ?><?= $d ? 'Replace File' : 'Upload' ?></button></div>
        </form>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</section>
