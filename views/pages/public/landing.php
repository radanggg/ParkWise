<section class="hero">
  <h1>Know where you can park before you drive.</h1>
  <p>ParkWise shows how many spaces are open right now at registered parking businesses. Choose one, drive in, and the guard takes care of the rest.</p>
  <form class="hero-search" method="get" action="index.php" role="search">
    <input type="hidden" name="r" value="find">
    <input name="q" placeholder="Business name or street" aria-label="Business name or street">
    <select name="area" aria-label="City or area"><option value="">All areas</option><?php foreach ($areas as $a): ?><option><?= e($a) ?></option><?php endforeach; ?></select>
    <button class="btn btn-primary"><?= icon('search') ?>Find parking</button>
  </form>
</section>
<div class="section-head"><h2>Parking businesses</h2><a href="<?= e(url('find')) ?>">See all on the map</a></div>
<?php if ($lots): ?><div class="card-grid"><?php foreach ($lots as $lot): ?><?= partial('lot_card', ['lot' => $lot, 'fav' => false, 'showFav' => false]) ?><?php endforeach; ?></div>
<?php else: ?><?= empty_state('No parking businesses are listed yet', 'Approved businesses will appear here.') ?><?php endif; ?>
<div class="section-head"><h2>How walk-in parking works</h2></div>
<ol class="steps">
  <li><h3>Check availability</h3><p>Compare open spaces, rates and hours of parking businesses near your destination.</p></li>
  <li><h3>Drive in</h3><p>The guard records your plate number and time-in at the entrance.</p></li>
  <li><h3>Pay when you leave</h3><p>The fee is calculated from your parking time and the posted rates.</p></li>
</ol>
<section class="owner-band"><div><h2>Do you run a parking business?</h2><p>Manage all your locations, guards and vehicle records in one place.</p></div><a class="btn btn-primary" href="<?= e(url('register', ['intent' => 'owner'])) ?>">Apply as an owner</a></section>
