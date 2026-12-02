<section class="hero">
  <div class="hero-inner wrap">
    <p class="eyebrow eyebrow-light"><span class="live-dot"></span>Live availability · Zamboanga City</p>
    <h1>Your space.<br><span>Your way.</span></h1>
    <p class="hero-lead">Live availability at registered parking businesses. No reservations, just drive in.</p>
    <div class="hero-cta"><a class="btn btn-white" href="<?= e(url('find')) ?>"><?= icon('search') ?>Explore parking</a><a class="btn btn-outline-light" href="<?= e(url('register')) ?>">Join ParkWise</a></div>
    <ul class="hero-proof"><li><b><?= $lotCount ?></b>Verified parking <?= $lotCount === 1 ? 'business' : 'businesses' ?></li><li><b><?= count($areas) ?></b><?= count($areas) === 1 ? 'Barangay' : 'Barangays' ?> covered</li><li><b>Live</b>Space counts from the gate</li></ul>
  </div>
</section>

<section class="wrap search-band" aria-labelledby="searchTitle">
  <div class="section-heading"><div><p class="eyebrow">Find your parking</p><h2 id="searchTitle">A better spot is closer than you think.</h2></div><p>Search verified parking businesses and compare rates, ratings and open spaces.</p></div>
  <form class="search-panel" method="get" action="index.php" role="search">
    <input type="hidden" name="r" value="find">
    <label class="search-field"><span class="field-icon"><?= icon('search') ?></span><span><small>Parking business or street</small><input name="q" placeholder="Search by name or street"></span></label>
    <label class="search-field"><span class="field-icon"><?= icon('pin') ?></span><span><small>Barangay</small><select name="area"><option value="">All barangays</option><?php foreach ($areas as $a): ?><option value="<?= (int)$a['id'] ?>"><?= e($a['name']) ?></option><?php endforeach; ?></select></span></label>
    <label class="search-field"><span class="field-icon"><?= icon('list') ?></span><span><small>Sort by</small><select name="sort"><option value="">Nearest</option><option value="available">Most available</option><option value="rate">Lowest rate</option><option value="rating">Highest rated</option></select></span></label>
    <button class="btn btn-primary search-btn">Search parking<?= icon('chevron', 16) ?></button>
  </form>
  <div class="quick-amenities" aria-label="Find parking with">
    <span class="muted small">Popular filters:</span>
    <a class="filter-chip-link" href="<?= e(url('find', ['open' => 1])) ?>"><?= icon('clock', 15) ?>Open Now</a>
    <a class="filter-chip-link" href="<?= e(url('find', ['vehicle' => 'Motorcycle'])) ?>"><?= icon('moto', 15) ?>Motorcycles</a>
    <?php foreach (['covered', 'cctv', 'security', 'pwd'] as $code): ?><a class="filter-chip-link" href="<?= e(url('find', ['amenity' => [$code]])) ?>"><?= icon(amenity_icon($code), 15) ?><?= e(amenities()[$code]) ?></a><?php endforeach; ?>
  </div>
</section>

<?php if ($lotCount): ?>
<section class="wrap vehicles-band" aria-labelledby="vehiclesTitle">
  <div class="section-heading"><div><p class="eyebrow">What are you parking?</p><h2 id="vehiclesTitle">Spaces for cars and motorcycles.</h2></div><p>Each business sets separate spaces and rates for each vehicle type.</p></div>
  <div class="vehicle-cards">
    <?php foreach ($vehicles as $type => $v): ?>
    <a class="vehicle-card" href="<?= e(url('find', ['vehicle' => $type])) ?>">
      <span class="vehicle-card-icon"><?= icon(VEHICLE_ICONS[$type], 30) ?></span>
      <span class="vehicle-card-main"><b><?= e(VEHICLE_PLURALS[$type]) ?></b><small><?= $v['lots'] ?> parking <?= $v['lots'] === 1 ? 'business' : 'businesses' ?></small></span>
      <span class="vehicle-card-facts"><span><b><?= $v['free'] ?></b> spaces free now</span><?php if ($v['from'] !== null): ?><span>From <b><?= e(money($v['from'])) ?></b></span><?php endif; ?></span>
      <span class="vehicle-card-cta">Find parking<?= icon('chevron', 16) ?></span>
    </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($areas): ?>
<section class="wrap areas-band" aria-labelledby="areasTitle">
  <div class="section-heading"><div><p class="eyebrow">Browse by barangay</p><h2 id="areasTitle">Parking across Zamboanga City.</h2></div><a class="text-link" href="<?= e(url('find')) ?>">View all →</a></div>
  <ul class="area-grid">
    <?php foreach (array_slice($areas, 0, 8) as $a): ?><li><a class="area-tile" href="<?= e(url('find', ['area' => $a['id']])) ?>"><span class="tile-icon tile-icon-sm"><?= icon('pin', 18) ?></span><span><b><?= e($a['name']) ?></b><small><?= (int)$a['lots'] ?> parking <?= (int)$a['lots'] === 1 ? 'business' : 'businesses' ?></small></span><?= icon('chevron', 16) ?></a></li><?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<section class="wrap featured" aria-labelledby="featuredTitle">
  <div class="section-heading"><div><p class="eyebrow">ParkWise picks</p><h2 id="featuredTitle">Parking worth knowing about.</h2></div><a class="text-link" href="<?= e(url('find')) ?>">See all on the map →</a></div>
  <?php if ($lots): ?><div class="card-grid"><?php foreach ($lots as $lot): ?><?= partial('lot_card', ['lot' => $lot, 'fav' => false, 'showFav' => false]) ?><?php endforeach; ?></div>
  <?php else: ?><div class="panel"><?= empty_state('No parking businesses available') ?></div><?php endif; ?>
</section>

<section class="how" id="how-it-works" aria-labelledby="howTitle"><div class="wrap">
  <p class="eyebrow eyebrow-light">A simple way to park</p>
  <h2 id="howTitle">Less circling.<br><span>More living.</span></h2>
  <ol class="steps">
    <li><span class="step-icon"><?= icon('search', 22) ?></span><h3>Check Availability</h3><p>Compare open spaces, rates and hours of parking businesses near your destination.</p></li>
    <li><span class="step-icon"><?= icon('car', 22) ?></span><h3>Drive in</h3><p>No booking needed. The guard records your plate number and time-in at the entrance.</p></li>
    <li><span class="step-icon"><?= icon('check', 22) ?></span><h3>Pay When You Leave</h3><p>The fee is calculated from your parking time and the posted rates, with a printed receipt.</p></li>
  </ol>
</div></section>

<section class="wrap owner-cta"><div><p class="eyebrow">Own a parking business?</p><h2>Bring your parking business to ParkWise.</h2><p>Manage all your locations, guards, vehicle records and revenue in one place.</p></div><a class="btn btn-primary btn-lg" href="<?= e(url('register', ['intent' => 'owner'])) ?>">Apply as an owner →</a></section>
