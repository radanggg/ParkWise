<?php
/**
 * Guards of this business: history on the left, a profile card per guard on the right.
 * Adding, editing the post and shift, and suspending happen in pop-ups; a form with an error opens again.
 * @var array $lot, $guards, $history
 */
$open = (string)form_error('_dialog');
$entrances = array_combine($lot['entrance_list'], $lot['entrance_list']);
// The post and shift fields, shared by the Add pop-up and each Edit pop-up. Only the pop-up that failed shows its old input and errors.
$shiftFields = static function (string $suffix, array $shift, string $entrance, bool $fresh, string $duty = 'Both') use ($entrances, $lot): string {
    $days = $fresh ? $shift['days'] : (array)old('shift_days', $shift['days']);
    $err = $fresh ? null : (form_error('shift_days') ?? form_error('shift_start'));
    $html = field('entrance', 'Post', $entrance, ['options' => $entrances, 'required' => true, 'fresh' => $fresh, 'id' => $suffix,
        'hint' => 'The entrances are listed in Settings > Business Information.']);
    // Entrance guards let vehicles in, exit guards let them out; two guards can share one post this way.
    $duty = $fresh ? $duty : (string)old('duty', $duty);
    $html .= '<fieldset class="shift-days"><legend>Handles<span class="req" aria-hidden="true">*</span></legend><div class="pill-row">';
    foreach (GUARD_DUTIES as $v => $label) {
        $html .= '<label class="filter-chip"><input type="radio" name="duty" value="' . $v . '"' . ($v === $duty ? ' checked' : '') . ' required><span>' . e($label) . '</span></label>';
    }
    $html .= '</div><p class="hint">An entrance guard and an exit guard can share one post at the same time.</p></fieldset>';
    $html .= '<fieldset class="shift-days' . ($err ? ' has-error' : '') . '"><legend>Shift Days<span class="req" aria-hidden="true">*</span></legend><div class="pill-row">';
    foreach (WEEK_DAYS as $d) {
        $html .= '<label class="filter-chip"><input type="checkbox" name="shift_days[]" value="' . $d . '"' . (in_array($d, $days, true) ? ' checked' : '') . '><span>' . $d . '</span></label>';
    }
    $html .= '</div></fieldset><div class="form-grid">';
    $html .= field('shift_start', 'Starts', $shift['start'], ['type' => 'time', 'required' => true, 'fresh' => true, 'id' => $suffix, 'attrs' => $fresh ? '' : 'value="' . e(old('shift_start', $shift['start'])) . '"']);
    $html .= field('shift_end', 'Ends', $shift['end'], ['type' => 'time', 'required' => true, 'fresh' => true, 'id' => $suffix]);
    $html .= '</div><p class="hint shift-hint"><span class="shift-hours">' . icon('clock', 13) . 'Business hours: <b>' . e(hours_label($lot)) . '</b></span> An end time earlier than the start runs past midnight.</p>' . ($err ? '<p class="field-error">' . e($err) . '</p>' : '');
    return $html;
};
$tone = ['Active' => 'green', 'Suspended' => 'amber'];
// Signed in at the gate, inside the shift: see guards_on_duty()
$onDuty = array_column(guards_on_duty([$lot['id']]), 'id');
?>
<div class="guard-layout guard-layout-full">

<section class="guard-main" aria-labelledby="gTitle">
  <div class="guard-main-head">
    <div><h2 id="gTitle">Guards at This Business</h2><p class="muted small">A guard signs in at the gate with <?= e($lot['name']) ?>, their name and the gate PIN you set, from <?= GATE_EARLY_MINUTES ?> minutes before their shift.</p></div>
    <button type="button" class="btn btn-primary" data-open="addGuard"><?= icon('plus', 16) ?>Add Guard</button>
  </div>
  <?php if (!$guards): ?><div class="panel"><?= empty_state('No guards yet', 'Add a guard with their name, contact number, post and shift.') ?></div><?php else: ?>
  <div class="guard-cards">
    <?php foreach ($guards as $g): $f = ['lot_id' => $lot['id'], 'assignment_id' => $g['id']]; $id = (int)$g['id']; $shift = assignment_shift($g); ?>
    <article class="guard-card status-<?= e(strtolower($g['status'])) ?>">
      <header>
        <?= avatar(['id' => $g['guard_id'], 'full_name' => $g['full_name'], 'photo' => $g['photo']], 'avatar guard-avatar') ?>
        <div class="grow"><h3><?= e($g['full_name']) ?></h3><small><?= icon('phone', 13) ?><?= e($g['phone'] ?? 'No contact number') ?></small><?= badge($g['status'], $tone[$g['status']] ?? 'grey') ?></div>
      </header>
      <?php if ($g['status'] === 'Suspended'): ?><p class="guard-note"><?= icon('clock', 14) ?><?= $g['suspended_until'] ? 'Suspended until ' . e(when($g['suspended_until'], 'M j, Y · g:i A')) : 'Suspended until you reinstate them' ?></p><?php endif; ?>
      <?php if (!$g['gate_pin']): ?><p class="guard-note is-red"><?= icon('info', 14) ?>No gate PIN yet. They cannot sign in until you set one under Edit.</p>
      <?php elseif ($g['pin_locked_until'] && strtotime($g['pin_locked_until']) > time()): ?><p class="guard-note"><?= icon('clock', 14) ?>Locked after wrong PINs until <?= e(when($g['pin_locked_until'], 'g:i A')) ?>. Set a new PIN to unlock now.</p><?php endif; ?>
      <?php if (!in_array($g['account_status'], LOGIN_ALLOWED, true)): ?><p class="guard-note is-red"><?= icon('info', 14) ?>Account <?= e(strtolower($g['account_status'])) ?> by the administrator</p><?php endif; ?>
      <dl class="guard-facts">
        <div><dt>Post</dt><dd><?= e($g['entrance']) ?> · <?= e(GUARD_DUTIES[$g['duty']] ?? $g['duty']) ?></dd></div>
        <div><dt>Shift</dt><dd><?= e(shift_label($shift)) ?></dd></div>
        <div><dt>Entries Today</dt><dd><?= (int)$g['entries_today'] ?></dd></div>
        <div><dt>Now</dt><dd><?= in_array($g['id'], $onDuty) ? badge('On duty', 'green') : '<span class="muted">Off duty</span>' ?></dd></div>
      </dl>
      <?php if (!$g['photo']): ?><p class="guard-note is-muted"><?= icon('camera', 14) ?>No profile picture yet. They take one when they first sign in.</p><?php endif; ?>
      <footer class="guard-actions">
        <button type="button" class="btn btn-sm" data-open="edit-<?= $id ?>"><?= icon('sliders', 15) ?>Edit</button>
        <?= $g['status'] === 'Active'
          ? '<button type="button" class="btn btn-sm" data-open="suspend-' . $id . '">' . icon('clock', 15) . 'Suspend</button>'
          : action_button('owner/guard/update', $f + ['do' => 'reinstate'], 'Reinstate', 'btn btn-sm') ?>
        <?= action_button('owner/guard/update', $f + ['do' => 'remove'], 'Revoke', 'btn btn-sm btn-danger', 'Revoke ' . $g['full_name'] . '\'s access to ' . $lot['name'] . '? Their other businesses are not affected.') ?>
      </footer>
    </article>

    <dialog class="modal" id="edit-<?= $id ?>" aria-labelledby="edit-<?= $id ?>-t"<?= $open === "edit-$id" ? ' data-autoopen' : '' ?>>
      <div class="modal-head"><h2 id="edit-<?= $id ?>-t">Post, Shift and PIN · <?= e($g['full_name']) ?></h2><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
      <form class="form" method="post" action="<?= e(url('owner/guard/update')) ?>"><?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>"><input type="hidden" name="assignment_id" value="<?= $id ?>"><input type="hidden" name="do" value="edit">
        <?= $shiftFields("-e$id", $shift, $g['entrance'], $open !== "edit-$id", $g['duty']) ?>
        <?= field('gate_pin', 'New Gate PIN', '', ['required' => false, 'fresh' => $open !== "edit-$id", 'id' => "-e$id", 'attrs' => 'inputmode="numeric" pattern="\d{4,6}" minlength="4" maxlength="6" autocomplete="off" placeholder="4 to 6 digits"', 'hint' => 'Leave blank to keep the current PIN. A new PIN also unlocks a guard locked out by wrong PINs.']) ?>
        <div class="form-actions"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary">Save</button></div>
      </form>
    </dialog>
    <?php if ($g['status'] === 'Active'): $fresh = $open !== "suspend-$id"; ?>
    <dialog class="modal modal-sm" id="suspend-<?= $id ?>" aria-labelledby="suspend-<?= $id ?>-t"<?= $fresh ? '' : ' data-autoopen' ?>>
      <div class="modal-head"><h2 id="suspend-<?= $id ?>-t">Suspend <?= e($g['full_name']) ?></h2><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
      <form class="form" method="post" action="<?= e(url('owner/guard/update')) ?>"><?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>"><input type="hidden" name="assignment_id" value="<?= $id ?>"><input type="hidden" name="do" value="suspend">
        <p class="muted small">They cannot sign in at <?= e($lot['name']) ?> until the suspension ends. Their other businesses are not affected.</p>
        <div class="form-grid">
          <?= field('length', 'For', '1', ['type' => 'number', 'fresh' => $fresh, 'id' => "-s$id", 'attrs' => 'min="1" max="52"']) ?>
          <?= field('unit', 'Unit', 'days', ['options' => ['days' => 'Days', 'weeks' => 'Weeks', 'open' => 'Until I reinstate them'], 'fresh' => $fresh, 'id' => "-s$id"]) ?>
        </div>
        <div class="form-actions"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-danger">Suspend</button></div>
      </form>
    </dialog>
    <?php endif; ?>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
</div>

<section class="panel log-panel" id="guard-history" aria-labelledby="ghTitle">
  <div class="panel-head"><h2 id="ghTitle">Guard History</h2><span class="muted small">Added, changed, suspended and revoked guards</span></div>
  <?= partial('log_table', ['list' => $history, 'empty' => 'Nothing yet. Changes to your guards appear here.']) ?>
</section>

<?php $fresh = $open !== 'addGuard'; ?>
<dialog class="modal" id="addGuard" aria-labelledby="addGuardTitle"<?= $fresh ? '' : ' data-autoopen' ?>>
  <div class="modal-head"><h2 id="addGuardTitle">Add a Guard</h2><button type="button" class="icon-btn" data-close aria-label="Close"><?= icon('x') ?></button></div>
  <form class="form" method="post" action="<?= e(url('owner/guard/assign')) ?>"><?= csrf_field() ?><input type="hidden" name="lot_id" value="<?= $lot['id'] ?>">
    <?= partial('name_fields', ['values' => []]) ?>
    <?= field('phone', 'Contact Number', '', ['type' => 'tel', 'required' => true, 'attrs' => 'autocomplete="off" placeholder="0917 123 4567"', 'hint' => 'Tells guards with the same name apart. A guard who works at another business is recognised by the same name and number.']) ?>
    <?= field('gate_pin', 'Gate PIN', '', ['required' => true, 'fresh' => $fresh, 'id' => '-add', 'attrs' => 'inputmode="numeric" pattern="\d{4,6}" minlength="4" maxlength="6" autocomplete="off" placeholder="4 to 6 digits"', 'hint' => 'The guard types it at the gate with their name. Give it to them in person.']) ?>
    <?= $shiftFields('-add', ['days' => explode(',', (string)$lot['open_days']), 'start' => $lot['is_24h'] ? '08:00' : substr((string)$lot['opens_at'], 0, 5), 'end' => $lot['is_24h'] ? '16:00' : substr((string)$lot['closes_at'], 0, 5)], $lot['entrance_list'][0] ?? '', $fresh) ?>
    <p class="note"><?= icon('info', 16) ?>A shift cannot overlap the guard's shifts at other businesses, or another guard's shift on the same side of the same post.</p>
    <div class="form-actions"><button type="button" class="btn" data-close>Cancel</button><button class="btn btn-primary"><?= icon('plus', 16) ?>Add Guard</button></div>
  </form>
</dialog>
