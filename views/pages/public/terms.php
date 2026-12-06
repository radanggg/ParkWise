<?php $sections = ['terms-service' => 'The service', 'terms-accounts' => 'Accounts', 'terms-reservations' => 'Reservations', 'terms-fees' => 'Fees and receipts', 'terms-reviews' => 'Reviews and reports', 'terms-owners' => 'Business owners', 'terms-use' => 'Acceptable use', 'terms-liability' => 'Liability', 'privacy' => 'Data Privacy Notice', 'terms-changes' => 'Changes and contact']; ?>
<?= page_header('Terms and Conditions', 'The rules for using ParkWise, and how your personal information is handled.') ?>
<div class="terms-layout">
  <nav class="terms-toc panel" aria-label="Sections">
    <p class="eyebrow">On this page</p>
    <?php foreach ($sections as $id => $label): ?><a href="#<?= $id ?>"><?= e($label) ?></a><?php endforeach; ?>
  </nav>
  <article class="panel panel-body terms-page"><?= partial('terms_content') ?></article>
</div>
