<?php
/**
 * My Vehicles in two columns: vehicle cards with a status filter on the left; the parking history of the verified
 * vehicles on the right (this was the Parking History page), with date and vehicle filters and a Rate button on
 * paid visits that are not reviewed yet.
 * @var array $vehicles, $counts, $verified, $list, $years; string $show; int $total, $vehicleId, $unrated; float $spent; bool $filtered
 */
$mode = query('add') === 'receipt' ? 'receipt' : 'register';
$hasErrors = (bool)form_state()['errors'];
$addButton = '<button type="button" class="btn btn-primary" data-open="vehicleDialog">' . icon('plus') . 'Add Vehicle</button>';
$statusBadge = static fn(array $v): string => match ($v['status']) {
    'pending' => badge('Under review', 'amber'),
    'rejected' => badge('Rejected', 'red'),
    default => $v['is_default'] ? badge('Default', 'blue') : badge('Approved', 'green'),
};
$showCounts = ['' => $total, 'approved' => $counts['verified'], 'review' => $counts['pending'], 'rejected' => $counts['rejected']];
// The two filters keep each other's choice.
$historyParams = array_intersect_key(array_filter($_GET, 'is_string'), array_flip(['period', 'day', 'month', 'year', 'vehicle', 'unrated', 'q']));
?>
<?= page_header('My Vehicles', '', $addButton) ?>

<div class="vehicle-layout">
  <section class="vehicle-side" aria-labelledby="vehiclesHeading">
    <div class="side-head">
      <h2 id="vehiclesHeading">Vehicles</h2>
      <form method="get" action="index.php" class="side-filter">
        <input type="hidden" name="r" value="customer/vehicles">
        <?php foreach ($historyParams as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
        <label class="sr-only" for="vshow">Show</label>
        <select id="vshow" name="show" data-autosubmit>
          <?php foreach (VEHICLE_SHOW as $k => [$label]): if ($k === 'rejected' && !$counts['rejected']) continue; ?>
            <option value="<?= $k ?>" <?= $show === $k ? 'selected' : '' ?>><?= e($label) ?> (<?= (int)$showCounts[$k] ?>)</option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>

    <?php if (!$total): ?>
      <section class="panel"><?= empty_state('No vehicles yet', 'Register a vehicle with its OR/CR, or add one you already parked with using the receipt of a paid visit.', $addButton) ?></section>
    <?php elseif (!$vehicles): ?>
      <section class="panel"><?= empty_state($show === 'review' ? 'Nothing under review' : 'No vehicles here', $show === 'review' ? 'Vehicles sent with an OR/CR wait here until the administrator checks them.' : 'Choose another filter to see your other vehicles.') ?></section>
    <?php else: ?>
    <div class="vehicle-stack">
      <?php foreach ($vehicles as $v): ?>
        <article class="tile vehicle-tile<?= $v['is_default'] && $v['status'] === 'verified' ? ' is-default' : '' ?><?= $v['status'] !== 'verified' ? ' is-' . e($v['status']) : '' ?><?= (int)$v['id'] === $vehicleId ? ' is-selected' : '' ?>">
          <div class="tile-top">
            <span class="tile-icon"><?= icon(VEHICLE_ICONS[$v['vehicle_type']] ?? 'car', 22) ?></span>
            <div class="grow"><p class="plate plate-lg"><?= e($v['plate_number']) ?></p><small class="muted"><?= e(trim(($v['color'] ? $v['color'] . ' ' : '') . ($v['make_model'] ?: $v['vehicle_type']))) ?></small></div>
            <?= $statusBadge($v) ?>
          </div>
          <ul class="tile-facts">
            <li><span>Type</span><b><?= e($v['vehicle_type']) ?></b></li>
            <li><span>Added with</span><b><?= $v['proof'] === 'orcr' ? 'OR/CR' : 'Receipt' ?></b></li>
            <li><span><?= $v['status'] === 'verified' ? 'History from' : 'Sent' ?></span><b><?= e(when($v['status'] === 'verified' ? $v['verified_from'] : $v['created_at'], 'M j, Y')) ?></b></li>
          </ul>
          <?php if ($v['status'] === 'pending'): ?><p class="muted small">The administrator is checking the OR/CR<?= $v['auth_letter_file'] ? ' and authorization letter' : '' ?>. Usually within a day.</p><?php endif; ?>
          <?php if ($v['status'] === 'rejected'): ?><p class="tile-note"><?= icon('info', 15) ?><span><?= e($v['review_note'] ?: 'The documents could not be verified.') ?></span></p><?php endif; ?>
          <div class="tile-foot">
            <?php if ($v['status'] === 'rejected'): ?>
              <button type="button" class="btn btn-light btn-sm" data-open="vehicleDialog" data-set-plate_number="<?= e($v['plate_number']) ?>" data-set-color="<?= e((string)$v['color']) ?>" data-set-make_model="<?= e((string)$v['make_model']) ?>">Send Again</button>
            <?php elseif ($v['status'] === 'verified'): ?>
              <a class="btn btn-light btn-sm" href="<?= e(url('customer/vehicles', array_filter(['show' => $show, 'vehicle' => (int)$v['id'] === $vehicleId ? '' : (string)$v['id']], 'strlen'))) ?>"><?= icon('clock', 15) ?><?= (int)$v['id'] === $vehicleId ? 'All History' : 'Its History' ?></a>
              <?php if (!$v['is_default']): ?><?= action_button('customer/vehicle/default', ['id' => $v['id']], 'Set as Default', 'btn btn-light btn-sm') ?><?php endif; ?>
            <?php endif; ?>
            <span class="spacer"></span>
            <?= action_button('customer/vehicle/delete', ['id' => $v['id']], 'Remove', 'link-btn danger', ['title' => 'Remove ' . $v['plate_number'] . '?', 'icon' => 'x', 'ok' => 'Remove Vehicle',
              'text' => $v['status'] === 'verified' ? 'Its visits will leave your parking history. Adding it again needs its OR/CR or a receipt.' : 'Its documents are deleted.']) ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <section class="panel history-side" aria-labelledby="historyHeading">
    <div class="panel-head">
      <div><h2 id="historyHeading">Parking History</h2>
        <p class="muted small"><?= number_format($list['total']) ?> visit<?= $list['total'] === 1 ? '' : 's' ?><?= $filtered ? ' matching your filters' : '' ?> · <?= e(money($spent)) ?> paid</p></div>
      <?php if ($verified && ($unratedLots || $unratedOn)):
        $keep = array_filter(['show' => $show, 'vehicle' => $vehicleId ?: '', 'period' => query('period'), 'day' => query('day'), 'month' => query('month'), 'year' => query('year'), 'q' => trim(query('q'))], static fn($v) => $v !== '');
        $tip = $unratedLots . ' parking business' . ($unratedLots === 1 ? '' : 'es') . ' you have not reviewed yet'; ?>
      <a class="btn btn-sm rate-toggle<?= $unratedOn ? ' is-on' : '' ?>" href="<?= e(url('customer/vehicles', $unratedOn ? $keep : $keep + ['unrated' => 1])) ?>" title="<?= e($unratedOn ? 'Show all visits' : $tip) ?>" aria-label="<?= e($unratedOn ? 'Show all visits' : 'Not rated yet: ' . $tip) ?>"<?= $unratedOn ? ' aria-pressed="true"' : '' ?>>
        <?= icon('star', 14) ?>Not Rated Yet<?php if ($unratedLots): ?><span class="rate-count"><?= $unratedLots ?></span><?php endif; ?><?php if ($unratedOn): ?><?= icon('x', 13) ?><?php endif; ?></a>
      <?php endif; ?>
    </div>
    <?php if (!$verified): ?>
      <?= empty_state('No verified vehicles yet', 'Once a vehicle is approved, its visits, receipts and ratings appear here.') ?>
    <?php else: ?>
    <form class="history-filters" method="get" action="index.php">
      <input type="hidden" name="r" value="customer/vehicles">
      <?php if ($show !== ''): ?><input type="hidden" name="show" value="<?= e($show) ?>"><?php endif; ?>
      <?= partial('search_filter', ['id' => 'hsearch', 'label' => 'Search parking business', 'placeholder' => 'Search parking business name', 'route' => 'customer/vehicles', 'years' => $years, 'filtered' => $filtered]) ?>
      <div class="history-filter-row">
        <?php if (count($verified) > 1): ?>
        <label class="sr-only" for="hvehicle">Vehicle</label>
        <select id="hvehicle" name="vehicle" data-autosubmit>
          <option value="">All vehicles</option>
          <?php foreach ($verified as $v): ?><option value="<?= (int)$v['id'] ?>" <?= (int)$v['id'] === $vehicleId ? 'selected' : '' ?>><?= e($v['plate_number']) ?></option><?php endforeach; ?>
        </select>
        <?php elseif ($vehicleId): ?><input type="hidden" name="vehicle" value="<?= $vehicleId ?>"><?php endif; ?>
        <?php if ($unratedOn): ?><input type="hidden" name="unrated" value="1"><?php endif; ?>
      </div>
    </form>

    <?php if (!$list['rows']): ?>
      <?= empty_state($unratedOn ? 'Nothing left to rate' : ($filtered ? 'No visits match' : 'No visits yet'), $unratedOn ? 'Every paid visit in this view has a review. Thank you!' : ($filtered ? (query('q') !== '' ? 'No parking business name matches "' . trim(query('q')) . '". ' : '') . 'Try another name, day, month, year or vehicle.' : 'Visits of your approved vehicles appear here.')) ?>
    <?php else: ?>
    <ul class="visit-list">
      <?php foreach ($list['rows'] as $s): $toRate = $s['is_paid'] && $s['status'] === 'Completed' && !$s['review_id']; ?>
      <li>
        <span class="tile-icon tile-icon-sm"><?= icon(VEHICLE_ICONS[$s['vehicle_type']] ?? 'car', 18) ?></span>
        <div class="grow">
          <div class="res-past-title"><a class="strong" href="<?= e(url('lot', ['id' => $s['lot_id']])) ?>"><?= e($s['lot_name']) ?></a>
            <?= $s['status'] === 'Active' ? badge('Parked now', 'blue') : ($s['is_paid'] ? badge('Paid', 'green') : badge($s['status'], 'grey')) ?></div>
          <small class="visit-loc"><?= icon('pin', 13) ?><?= e($s['lot_address']) ?> · <?= e($s['area']) ?></small>
          <small class="muted"><span class="plate"><?= e($s['plate_number']) ?></span> · <?= e(when($s['time_in'], 'M j, Y g:i A')) ?><?= $s['time_out'] ? ' – ' . e(when($s['time_out'], date('Y-m-d', strtotime($s['time_out'])) === date('Y-m-d', strtotime($s['time_in'])) ? 'g:i A' : 'M j, g:i A')) . ' (' . e(duration_label($s['time_in'], $s['time_out'])) . ')' : ' · ' . e(duration_label($s['time_in'])) . ' so far' ?></small>
        </div>
        <div class="visit-end">
          <?php if ($s['total_amount'] !== null): ?><b class="num"><?= e(money($s['total_amount'])) ?></b><?php endif; ?>
          <?php if ($s['is_paid']): ?><button type="button" class="btn btn-sm btn-outline" data-open="receipt<?= (int)$s['id'] ?>">Receipt</button><?php endif; ?>
          <?php if ($toRate): ?><a class="btn btn-sm btn-primary" href="<?= e(url('lot', ['id' => $s['lot_id'], 'visit' => $s['id']])) ?>#reviews"><?= icon('star', 14) ?>Rate</a>
          <?php elseif ($s['review_id']): ?><span class="rated-mark"><?= icon('check', 14) ?>Rated</span><?php endif; ?>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
    <?= pager($list) ?>
    <?php endif; ?>
    <?php endif; ?>
  </section>
</div>

<?php foreach ($list['rows'] as $s): if (!$s['is_paid']) continue; ?>
<dialog class="modal modal-sm receipt-modal print-blocked" id="receipt<?= (int)$s['id'] ?>" aria-label="Receipt <?= e($s['receipt_no']) ?>">
  <div class="modal-head"><h2>Receipt</h2><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <?= partial('receipt_card', ['s' => $s]) ?>
  <p class="muted small center">Receipts are kept here for viewing. Ask the guard if you need a printed copy.</p>
</dialog>
<?php endforeach; ?>

<dialog class="modal modal-vehicle" id="vehicleDialog" aria-labelledby="vehicleTitle" <?= $hasErrors || query('add') !== '' ? 'data-autoopen' : '' ?>>
  <div class="modal-head"><h2 id="vehicleTitle">Add Vehicle</h2><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="add-mode">
    <div class="segmented" role="radiogroup" aria-label="How to add the vehicle">
      <label><input type="radio" name="add_mode" value="register" <?= $mode === 'register' ? 'checked' : '' ?>><span><?= icon('file', 15) ?>Register a New Vehicle</span></label>
      <label><input type="radio" name="add_mode" value="receipt" <?= $mode === 'receipt' ? 'checked' : '' ?>><span><?= icon('car', 15) ?>Add with a Receipt</span></label>
    </div>

    <form class="form add-form add-form-register" method="post" action="<?= e(url('customer/vehicle/register')) ?>" enctype="multipart/form-data"><?= csrf_field() ?>
      <p class="note"><?= icon('info', 16) ?>Upload the vehicle's OR/CR. If it is registered to someone else, add their authorization letter. The administrator checks them before the vehicle's visits show in your history.</p>
      <div class="form-grid">
        <?= field('plate_number', 'Plate Number', '', ['id' => '-r', 'required' => true, 'attrs' => 'maxlength="15" pattern="[A-Za-z0-9](?:[ \-]?[A-Za-z0-9]){1,11}" title="2 to 12 letters and numbers, for example ABC 1234" placeholder="ABC 1234" autocomplete="off" autocapitalize="characters"']) ?>
        <?= field('vehicle_type', 'Vehicle Type', 'Car', ['id' => '-r', 'required' => true, 'options' => array_combine(array_keys(VEHICLE_ICONS), array_keys(VEHICLE_ICONS))]) ?>
        <?= field('make_model', 'Make and Model', '', ['id' => '-r', 'optional' => true, 'attrs' => 'maxlength="100" placeholder="Toyota Vios"']) ?>
        <?= field('color', 'Color', '', ['id' => '-r', 'required' => true, 'attrs' => 'maxlength="40" placeholder="Silver"']) ?>
        <?= field('orcr_file', 'OR/CR', '', ['type' => 'file', 'required' => true, 'class' => 'span-2', 'attrs' => 'accept=".jpg,.jpeg,.png,.pdf"', 'hint' => 'Official receipt and certificate of registration: a clear photo or PDF, up to ' . (int)(DOCUMENT_MAX_BYTES / 1048576) . ' MB.']) ?>
        <?= field('auth_letter_file', 'Authorization Letter', '', ['type' => 'file', 'optional' => true, 'class' => 'span-2', 'attrs' => 'accept=".jpg,.jpeg,.png,.pdf"', 'hint' => 'Only when the OR/CR is not in your name.']) ?>
      </div>
      <div class="actions form-actions"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Send for Checking</button></div>
    </form>

    <form class="form add-form add-form-receipt" method="post" action="<?= e(url('customer/vehicle/add')) ?>"><?= csrf_field() ?>
      <p class="note"><?= icon('info', 16) ?>Already parked with this vehicle? Use the receipt of any paid visit. It is checked at once, and your history starts at that visit.</p>
      <div class="form-grid">
        <?= field('plate_number', 'Plate Number', '', ['required' => true, 'attrs' => 'maxlength="15" pattern="[A-Za-z0-9](?:[ \-]?[A-Za-z0-9]){1,11}" title="2 to 12 letters and numbers, for example ABC 1234" placeholder="ABC 1234" autocomplete="off" autocapitalize="characters"']) ?>
        <?= field('receipt_no', 'Receipt Number', '', ['required' => true, 'attrs' => 'maxlength="40" placeholder="PW-20261202-000123-K7QX" autocomplete="off" autocapitalize="characters"']) ?>
        <?= field('make_model', 'Make and Model', '', ['optional' => true, 'attrs' => 'maxlength="100" placeholder="Toyota Vios"']) ?>
        <?= field('color', 'Color', '', ['required' => true, 'attrs' => 'maxlength="40" placeholder="Silver"']) ?>
      </div>
      <p class="muted small">No receipt yet? Ask the guard for one when you pay on your next visit.</p>
      <div class="actions form-actions"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Add Vehicle</button></div>
    </form>
  </div>
</dialog>
