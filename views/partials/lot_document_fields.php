<?php /** Upload cards for the documents every parking business needs (LOT_DOCUMENTS). */ ?>
<div class="doc-grid">
  <?php foreach (LOT_DOCUMENTS as $type => $help): $field = lot_document_field($type); ?>
    <div class="doc-card doc-upload <?= form_error($field) ? 'has-error' : '' ?>">
      <span class="doc-icon"><?= icon(LOT_DOCUMENT_ICONS[$type], 20) ?></span>
      <div class="grow form">
        <div><b><?= e($type) ?></b><small><?= e($help) ?></small></div>
        <?= field($field, 'File', '', ['type' => 'file', 'required' => true, 'attrs' => 'accept=".jpg,.jpeg,.png,.pdf"']) ?>
        <?= field($field . '_name', $type === 'Land Title' ? 'Name on the Title' : 'Name on the Permit', $type === 'Land Title' ? current_user()['full_name'] : '', ['optional' => true, 'attrs' => 'maxlength="120"', 'hint' => $type === 'Land Title' ? 'Must match your name.' : 'The business or owner named on the permit.']) ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
