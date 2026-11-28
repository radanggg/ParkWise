<section class="hero">
  <div class="hero-inner wrap">
    <p class="eyebrow eyebrow-light"><span class="live-dot"></span>Live availability, walk-in parking</p>
    <h1>Your space.<br><span>Your way.</span></h1>
    <p class="hero-lead">See how many spaces are open right now at registered parking businesses. Choose one, drive in, and the guard takes care of the rest.</p>
    <div class="hero-cta"><a class="btn btn-white" href="<?= e(url('find')) ?>"><?= icon('search') ?>Explore parking</a><a class="btn btn-outline-light" href="<?= e(url('register')) ?>">Join ParkWise</a></div>
    <ul class="hero-proof"><li><b>01</b>Discover nearby lots</li><li><b>02</b>Check live availability</li><li><b>03</b>Park and pay at exit</li></ul>
  </div>
</section>

<section class="wrap search-band" aria-labelledby="searchTitle">
  <div class="section-heading"><div><p class="eyebrow">Find your parking</p><h2 id="searchTitle">A better spot is closer than you think.</h2></div><p>Search verified parking businesses and compare rates, ratings and open spaces.</p></div>
  <form class="search-panel" method="get" action="index.php" role="search">
    <input type="hidden" name="r" value="find">
    <label class="search-field"><span class="field-icon"><?= icon('search') ?></span><span><small>Parking business or street</small><input name="q" placeholder="Search by name or street"></span></label>
    <label class="search-field"><span class="field-icon"><?= icon('pin') ?></span><span><small>Area</small><select name="area"><option value="">All areas</option><?php foreach ($areas as $a): ?><option><?= e($a) ?></option><?php endforeach; ?></select></span></label>
    <label class="search-field"><span class="field-icon"><?= icon('list') ?></span><span><small>Sort by</small><select name="sort"><option value="">Nearest</option><option value="available">Most available</option><option value="rate">Lowest rate</option><option value="rating">Highest rated</option></select></span></label>
    <button class="btn btn-primary search-btn">Search parking<?= icon('chevron', 16) ?></button>
  </form>
</section>

<section class="wrap featured" aria-labelledby="featuredTitle">
  <div class="section-heading"><div><p class="eyebrow">ParkWise picks</p><h2 id="featuredTitle">Parking worth knowing about.</h2></div><a class="text-link" href="<?= e(url('find')) ?>">See all on the map →</a></div>
  <?php if ($lots): ?><div class="card-grid"><?php foreach ($lots as $lot): ?><?= partial('lot_card', ['lot' => $lot, 'fav' => false, 'showFav' => false]) ?><?php endforeach; ?></div>
  <?php else: ?><div class="panel"><?= empty_state('No parking businesses are listed yet', 'Approved businesses will appear here.') ?></div><?php endif; ?>
</section>

<section class="how" id="how-it-works" aria-labelledby="howTitle"><div class="wrap">
  <p class="eyebrow eyebrow-light">A simple way to park</p>
  <h2 id="howTitle">Less circling.<br><span>More living.</span></h2>
  <ol class="steps">
    <li><span class="step-icon"><?= icon('search', 22) ?></span><h3>Check availability</h3><p>Compare open spaces, rates and hours of parking businesses near your destination.</p></li>
    <li><span class="step-icon"><?= icon('car', 22) ?></span><h3>Drive in</h3><p>No booking needed. The guard records your plate number and time-in at the entrance.</p></li>
    <li><span class="step-icon"><?= icon('check', 22) ?></span><h3>Pay when you leave</h3><p>The fee is calculated from your parking time and the posted rates, with a printed receipt.</p></li>
  </ol>
</div></section>

<section class="wrap owner-cta"><div><p class="eyebrow">Own a parking business?</p><h2>Bring your parking business to ParkWise.</h2><p>Manage all your locations, guards, vehicle records and revenue in one place.</p></div><a class="btn btn-primary btn-lg" href="<?= e(url('register', ['intent' => 'owner'])) ?>">Apply as an owner →</a></section>
