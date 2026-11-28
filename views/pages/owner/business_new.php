<a class="crumb" href="<?= e(url('owner/businesses')) ?>"><?= icon('back', 16) ?>My Parking Businesses</a>
<?= page_header('Add Parking Business', 'A Super Admin reviews new businesses before customers can see them.') ?>
<section class="panel"><div class="panel-body"><form class="form" method="post" enctype="multipart/form-data" action="<?= e(url('owner/business/create')) ?>"><?= csrf_field() ?><?= partial('lot_form', ['lot' => []]) ?>
<div class="form-section"><header><h3>Photos</h3></header><?= field("photos[]", "Business photos", '', ['type' => 'file', 'optional' => true, 'hint' => 'Up to ' . MAX_LOT_IMAGES . ' photos. JPG, PNG or WebP, up to 5 MB each.', 'attrs' => 'multiple accept=".jpg,.jpeg,.png,.webp"', 'multiple' => true]) ?></div>
<div class="actions"><button class="btn btn-primary">Submit for approval</button><a class="btn" href="<?= e(url('owner/businesses')) ?>">Cancel</a></div></form></div></section>
