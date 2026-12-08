<?php
/** Upload card for the owner application's valid ID (DOCUMENT_LABELS). @var string $applicant default name on the ID */
$docHelp = ['Land Title' => 'Must match the applicant name.', 'Business Permit' => 'Valid permit to operate.', 'Valid ID' => 'Passport, driver\'s license, UMID, PhilSys or another government photo ID.'];
$docIcons = ['Land Title' => 'file', 'Business Permit' => 'building', 'Valid ID' => 'user'];
?>
<div class="doc-grid">
  <?php foreach (DOCUMENT_LABELS as $i => $label): ?>
    <div class="doc-card doc-upload <?= form_error("doc_$i") ? 'has-error' : '' ?>">
      <span class="doc-icon"><?= icon($docIcons[$label], 20) ?></span>
      <div class="grow form">
        <div><b><?= e($label) ?></b><small><?= e($docHelp[$label]) ?></small></div>
        <?= field("doc_$i", 'File', '', ['type' => 'file', 'required' => true, 'attrs' => 'accept=".jpg,.jpeg,.png,.pdf"']) ?>
        <?= field("doc_name_$i", 'Name on Document', $label === 'Business Permit' ? '' : ($applicant ?? ''), ['optional' => true, 'attrs' => 'maxlength="120"']) ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
