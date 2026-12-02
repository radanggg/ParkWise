<a class="crumb" href="<?= e(url('owner/businesses')) ?>"><?= icon('back', 16) ?>My Parking Businesses</a>
<?= page_header('Add Parking Business', 'Subject to Super Admin approval.') ?>
<section class="panel"><div class="panel-body"><form class="form" method="post" enctype="multipart/form-data" action="<?= e(url('owner/business/create')) ?>"><?= csrf_field() ?><?= partial('lot_form', ['lot' => []]) ?>
<div class="form-section"><header><h3>Photos</h3></header><?= field("photos[]", "Business Photos", '', ['type' => 'file', 'optional' => true, 'hint' => 'Up to ' . MAX_LOT_IMAGES . ' photos. JPG, PNG or WebP, up to 5 MB each.', 'attrs' => 'multiple accept=".jpg,.jpeg,.png,.webp"', 'multiple' => true]) ?></div>
<div class="actions"><button class="btn btn-primary">Submit for Approval</button><a class="btn" href="<?= e(url('owner/businesses')) ?>">Cancel</a></div></form></div></section>
