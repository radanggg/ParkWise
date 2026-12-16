<?php
/** @var array $lots the 3 top-rated businesses, $barangays every barangay with its lots count, $map coverage_map(); int $lotCount, $freeNow */
$slides = ['1543465077-db45d34b88a5', '1621929747188-0b4dc28498d2', '1590674899484-d5640e854abe'];
$withParking = count(array_filter($barangays, static fn($b) => $b['lots'] > 0));
?>
<section class="lp-hero" aria-labelledby="heroTitle">
  <div class="lp-hero-media" aria-hidden="true">
    <?php foreach ($slides as $i => $id): ?><div class="lp-slide" style="--i:<?= $i ?>;background-image:url('https://images.unsplash.com/photo-<?= $id ?>?auto=format&amp;fit=crop&amp;w=2000&amp;q=75')"></div><?php endforeach; ?>
    <div class="lp-hero-shade"></div>
    <div class="lp-hero-glow"></div>
  </div>
  <div class="wrap lp-hero-inner">
    <div class="lp-hero-copy">
      <p class="lp-eyebrow" style="--d:0"><span class="live-dot"></span>Live parking availability · Zamboanga City</p>
      <h1 id="heroTitle" style="--d:1">Know where to park<br><span>before you get there.</span></h1>
      <p class="lp-lead" style="--d:2">ParkWise shows how many spaces are open right now at verified parking businesses across Zamboanga City. Compare rates, hours and reviews, reserve a space before you leave, and drive straight in without circling the block.</p>
      <form class="lp-search" method="get" action="index.php" role="search" style="--d:3">
        <input type="hidden" name="r" value="find">
        <label class="lp-search-field"><?= icon('search', 19) ?><span class="sr-only">Where are you going?</span><input name="q" placeholder="Where are you going? Business, street or landmark" autocomplete="off"></label>
        <label class="lp-search-field lp-search-area"><?= icon('pin', 19) ?><span class="sr-only">Barangay</span><select name="area"><option value="">All barangays</option><?php foreach ($barangays as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?></select></label>
        <button class="btn btn-primary btn-lg"><?= icon('search', 18) ?>Find Parking</button>
      </form>
      <ul class="lp-trust" style="--d:4">
        <li><?= icon('verified', 16) ?>Verified businesses</li>
        <li><?= icon('gauge', 16) ?>Live space counts</li>
        <li><?= icon('calendar', 16) ?>Reserve ahead</li>
        <li><?= icon('heart', 16) ?><?= current_user() ? 'Signed in as ' . e(current_user()['first_name']) . ': you can reserve ahead' : 'Free to use, no account needed' ?></li>
      </ul>
    </div>
    <dl class="lp-stats" style="--d:5">
      <div><dt>Verified parking businesses</dt><dd data-count="<?= $lotCount ?>"><?= $lotCount ?></dd></div>
      <div><dt>Spaces free right now</dt><dd data-count="<?= $freeNow ?>"><?= $freeNow ?></dd></div>
      <div><dt>Barangays with parking<small><?= count($barangays) - $withParking ?> more coming</small></dt><dd data-count="<?= $withParking ?>"><?= $withParking ?></dd></div>
    </dl>
  </div>
  <a class="lp-scroll" href="#coverage" aria-label="See the coverage map"><span></span></a>
</section>

<section class="lp-coverage" id="coverage" aria-labelledby="coverageTitle">
  <div class="wrap lp-coverage-inner">
    <figure class="lp-map" data-reveal data-coverage-map>
      <div class="lp-map-title"><b>Zamboanga City</b><small><?= count($barangays) ?> barangays · Zamboanga Peninsula</small></div>
      <svg viewBox="40 0 500 450" role="img" aria-labelledby="mapTitle">
        <title id="mapTitle">Line map of Zamboanga City with its barangays and parking businesses</title>
        <defs>
          <pattern id="lpGrid" width="24" height="24" patternUnits="userSpaceOnUse"><path d="M24 0H0V24" fill="none" stroke="rgba(159,208,255,.07)" stroke-width="1"/></pattern>
          <clipPath id="lpCity"><path d="<?= e($map['outline']) ?>"/></clipPath>
        </defs>
        <rect x="0" y="0" width="<?= $map['width'] ?>" height="<?= $map['height'] ?>" fill="url(#lpGrid)"/>
        <path class="lp-map-limits" d="<?= e($map['outline']) ?>"/>
        <path class="lp-map-coast-faint" d="<?= e($map['coast']) ?>"/>
        <path class="lp-map-coast" d="<?= e($map['coast']) ?>" clip-path="url(#lpCity)" pathLength="1"/>
        <g class="lp-map-dots">
          <?php foreach ($map['dots'] as $i => $d): ?><circle class="<?= $d['lots'] ? 'has-parking' : '' ?>" cx="<?= $d['at'][0] ?>" cy="<?= $d['at'][1] ?>" r="<?= $d['lots'] ? 3.4 : 2.2 ?>" style="--i:<?= $i ?>" data-brgy="<?= $d['id'] ?>"><title><?= e($d['name']) ?><?= $d['lots'] ? ' · ' . $d['lots'] . ' parking ' . ($d['lots'] === 1 ? 'business' : 'businesses') : '' ?></title></circle><?php endforeach; ?>
        </g>
        <g class="lp-map-pins">
          <?php foreach ($map['pins'] as $i => $p): ?><a href="<?= e($p['url']) ?>"><g class="lp-pin tone-<?= e($p['tone']) ?>" transform="translate(<?= $p['at'][0] ?> <?= $p['at'][1] ?>)" style="--i:<?= $i ?>"><circle class="lp-pin-pulse" r="6"/><circle class="lp-pin-core" r="4.2"/><title><?= e($p['name']) ?> · <?= $p['available'] ?> free</title></g></a><?php endforeach; ?>
        </g>
        <g class="lp-map-label" data-map-label hidden><rect rx="5" height="20"/><text dy="14"></text></g>
        <text class="lp-map-sea" x="130" y="430">Basilan Strait</text>
        <text class="lp-map-sea" x="440" y="300">Moro Gulf</text>
      </svg>
      <figcaption>
        <span><i class="lp-key-dot"></i>Barangay</span>
        <span><i class="lp-key-dot has-parking"></i>Barangay with parking</span>
        <span><i class="lp-key-pin"></i>Parking business</span>
        <small>Map data © OpenStreetMap contributors</small>
      </figcaption>
    </figure>

    <div class="lp-coverage-copy">
      <p class="eyebrow" data-reveal>Where ParkWise works</p>
      <h2 id="coverageTitle" data-reveal>Parking listed in <?= $withParking ?> of <?= count($barangays) ?> barangays, and growing.</h2>
      <p class="lp-section-lead" data-reveal>Every parking business is pinned to its barangay, so you can see what is near your destination before you drive. <?= $withParking ? "Right now, parking is live in $withParking " . ($withParking === 1 ? 'barangay' : 'barangays') . '; more are added as owners are verified.' : 'The first parking businesses are being verified now.' ?></p>
      <div class="lp-brgy" data-reveal data-brgy-list>
        <div class="lp-brgy-tools">
          <label class="lp-brgy-search"><?= icon('search', 16) ?><span class="sr-only">Find a barangay</span><input type="search" placeholder="Find your barangay" data-brgy-filter autocomplete="off"></label>
          <div class="lp-brgy-tabs" role="group" aria-label="Show">
            <button type="button" class="is-on" data-brgy-show="all" aria-pressed="true">All <?= count($barangays) ?></button>
            <button type="button" data-brgy-show="parking" aria-pressed="false">With parking <?= $withParking ?></button>
          </div>
        </div>
        <ul class="lp-brgy-list">
          <?php foreach ($barangays as $b): ?>
          <li data-name="<?= e(mb_strtolower($b['name'])) ?>" data-lots="<?= (int)$b['lots'] ?>"><a href="<?= e(url('find', ['area' => $b['id']])) ?>" data-brgy-link="<?= (int)$b['id'] ?>"><span class="lp-brgy-pin"><?= icon('pin', 14) ?></span><span class="lp-brgy-name"><?= e($b['name']) ?></span><?= $b['lots'] ? '<b>' . (int)$b['lots'] . '</b>' : '<small>Soon</small>' ?></a></li>
          <?php endforeach; ?>
        </ul>
        <p class="lp-brgy-none" data-brgy-none hidden>No barangay matches that name.</p>
      </div>
    </div>
  </div>
</section>

<section class="lp-lots" aria-labelledby="lotsTitle">
  <div class="wrap">
    <div class="lp-section-head" data-reveal>
      <div><p class="eyebrow">Verified parking businesses</p><h2 id="lotsTitle">Open spaces, real rates, ready when you are.</h2></div>
      <a class="btn" href="<?= e(url('find')) ?>"><?= icon('map', 17) ?>See All on the Map</a>
    </div>
    <div class="lp-quick" data-reveal aria-label="Find parking with">
      <a class="filter-chip-link" href="<?= e(url('find', ['open' => 1])) ?>"><?= icon('clock', 15) ?>Open Now</a>
      <a class="filter-chip-link" href="<?= e(url('find', ['space' => 1])) ?>"><?= icon('car', 15) ?>Has Space</a>
      <a class="filter-chip-link" href="<?= e(url('find', ['vehicle' => 'Motorcycle'])) ?>"><?= icon('moto', 15) ?>Motorcycles</a>
      <?php foreach (['covered', 'cctv', 'security'] as $code): ?><a class="filter-chip-link" href="<?= e(url('find', ['amenity' => [$code]])) ?>"><?= icon(amenity_icon($code), 15) ?><?= e(amenities()[$code]) ?></a><?php endforeach; ?>
    </div>
    <?php if ($lots): ?>
      <div class="card-grid lp-card-grid"><?php foreach ($lots as $i => $lot): ?><div data-reveal style="--d:<?= $i ?>"><?= partial('lot_card', ['lot' => $lot]) ?></div><?php endforeach; ?></div>
    <?php else: ?>
      <div class="lp-empty" data-reveal>
        <span class="lp-empty-icon"><?= icon('building', 26) ?></span>
        <div><h3>The first parking businesses are on their way.</h3><p>Owners are submitting their documents for verification. Approved businesses appear here with their live space counts.</p></div>
        <a class="btn btn-primary" href="<?= e(url(current_user() ? 'apply' : 'signup')) ?>"><?= current_user() ? 'Become an Owner' : 'Create an Account' ?></a>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="lp-owner" id="owners" aria-labelledby="ownerTitle">
  <div class="wrap lp-owner-inner">
    <div class="lp-owner-media" data-reveal>
      <img src="https://images.unsplash.com/photo-1470224114660-3f6686c562eb?auto=format&amp;fit=crop&amp;w=1200&amp;q=75" alt="Marked parking spaces with a car parked in one of them" loading="lazy">
      <ol class="lp-owner-card" aria-label="How a business goes live">
        <li class="done"><span><?= icon('user', 16) ?></span><div><b>Create an account</b><small>The same free account drivers use</small></div></li>
        <li class="done"><span><?= icon('shield', 16) ?></span><div><b>Become an Owner</b><small>Confirm your identity with your driver's license</small></div></li>
        <li class="done"><span><?= icon('file', 16) ?></span><div><b>Add each business</b><small>With its registration, clearances and FSIC</small></div></li>
        <li class="live"><span><?= icon('check', 16) ?></span><div><b>Go live</b><small>Drivers see your free spaces</small></div></li>
      </ol>
    </div>
    <div class="lp-owner-copy">
      <p class="eyebrow" data-reveal>For parking business owners</p>
      <h2 id="ownerTitle" data-reveal>Fill more spaces and run your gate from one screen.</h2>
      <p class="lp-section-lead" data-reveal>List your parking lot, building or street parking on ParkWise. Drivers find you by your live free spaces. Your guards record entries and exits by plate number, and the fees, receipts and reports are worked out for you.</p>
      <ul class="lp-benefits">
        <li data-reveal><span><?= icon('gauge', 19) ?></span><div><b>Live availability</b><p>Free spaces update with every entry and exit your guards record.</p></div></li>
        <li data-reveal><span><?= icon('calendar', 19) ?></span><div><b>Reservations</b><p>Choose how much of your capacity drivers can reserve. No-shows are released automatically.</p></div></li>
        <li data-reveal><span><?= icon('users', 19) ?></span><div><b>Guards and records</b><p>Assign guards to each location and keep every visit, payment and receipt on record.</p></div></li>
        <li data-reveal><span><?= icon('chart', 19) ?></span><div><b>Reports</b><p>Entries, peak hours, average stay and revenue for any date range, ready to export.</p></div></li>
      </ul>
      <div class="lp-owner-cta" data-reveal>
        <?php if (current_user()): ?><a class="btn btn-primary btn-lg" href="<?= e(url('apply')) ?>"><?= icon('building', 18) ?>Become an Owner</a>
        <?php else: ?><a class="btn btn-primary btn-lg" href="<?= e(url('signup')) ?>"><?= icon('user', 18) ?>Create a Free Account</a><?php endif; ?>
        <p class="muted small">Owners start with a ParkWise account, then choose Become an Owner.<br>Already have one? <a href="<?= e(url('login')) ?>">Sign in</a> and choose Become an Owner from the menu.</p>
      </div>
    </div>
  </div>
</section>
