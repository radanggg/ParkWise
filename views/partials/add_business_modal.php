<?php
/**
 * Add Parking Business as a pop-up form in steps (app.js [data-wizard]). It opens again with the errors after a
 * failed submit. @var bool $open
 */
$steps = [1 => 'Details', 2 => 'Location', 3 => 'Slots and Rates', 4 => 'Hours', 5 => 'Documents'];
$hasErrors = (bool)form_state()['errors'];
?>
<dialog id="addBusiness" class="modal modal-wizard" aria-labelledby="addTitle" <?= $open || $hasErrors ? 'data-autoopen' : '' ?>>
  <form class="form wizard" method="post" enctype="multipart/form-data" action="<?= e(url('owner/business/create')) ?>" data-wizard novalidate
    <?= confirm_attrs(['title' => 'Submit this business for approval?', 'tone' => 'primary', 'icon' => 'building', 'ok' => 'Submit for Approval',
      'text' => 'The ParkWise administrator checks the details and verifies the documents. Drivers see the business only after it is approved.',
      'summary' => ['Business' => 'name', 'Parking Type' => 'lot_type', 'Barangay' => 'area_id', 'Address' => 'address']]) ?>>
    <?= csrf_field() ?>
    <header class="wizard-head">
      <div><h2 id="addTitle">Add Parking Business</h2><p class="muted small">Reviewed by the ParkWise administrator before drivers can see it.</p></div>
      <button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button>
    </header>
    <ol class="wizard-steps" aria-label="Steps">
      <?php foreach ($steps as $n => $label): ?><li data-step-tab="<?= $n ?>"><span><?= $n ?></span><b><?= e($label) ?></b></li><?php endforeach; ?>
    </ol>
    <div class="wizard-body">
      <?php if ($hasErrors): ?><div class="alert alert-red" role="alert"><span>Some details need attention. The step with the problem is open.</span></div><?php endif; ?>
      <?= partial('lot_form', ['lot' => [], 'wizard' => true]) ?>
      <fieldset class="form-section" data-step="5">
        <header><h3>Business Documents</h3><p>The <?= count(LOT_DOCUMENTS) ?> documents this parking business needs to operate. JPG, PNG or PDF, up to 8 MB each. Only you and the ParkWise administrator can open them.</p></header>
        <?= partial('lot_document_fields') ?>
        <?= field('photos[]', 'Business Photos', '', ['type' => 'file', 'optional' => true, 'hint' => 'Up to ' . MAX_LOT_IMAGES . ' photos. JPG, PNG or WebP, up to 5 MB each.', 'attrs' => 'multiple accept=".jpg,.jpeg,.png,.webp"']) ?>
      </fieldset>
    </div>
    <footer class="wizard-foot">
      <button type="button" class="btn" data-wizard-back><?= icon('back', 16) ?>Back</button>
      <span class="wizard-count">Step <b data-wizard-now>1</b> of <?= count($steps) ?></span>
      <button type="button" class="btn btn-primary" data-wizard-next>Next<?= icon('arrow', 16) ?></button>
      <button class="btn btn-primary" data-wizard-submit hidden><?= icon('check', 16) ?>Submit for Approval</button>
    </footer>
  </form>
</dialog>
