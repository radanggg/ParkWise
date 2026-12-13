<?php /** Upload cards for the documents every parking business needs (LOT_DOCUMENTS). */ ?>
<div class="doc-grid">
  <?php foreach (LOT_DOCUMENTS as $type => $help): $field = lot_document_field($type); ?>
    <div class="doc-card doc-upload <?= form_error($field) ? 'has-error' : '' ?>">
      <span class="doc-icon"><?= icon(LOT_DOCUMENT_ICONS[$type], 20) ?></span>
      <div class="grow form">
        <div><b><?= e($type) ?></b><small><?= e($help) ?></small></div>
        <?= field($field, 'File', '', ['type' => 'file', 'required' => true, 'attrs' => 'accept=".jpg,.jpeg,.png,.pdf"']) ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
