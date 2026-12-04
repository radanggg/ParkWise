<?php /** @var array $values first/middle/last, bool $required */ $req = $required ?? true; ?>
<div class="form-grid form-grid-3">
  <?= field('first_name', 'First Name', $values['first'] ?? '', ['required' => $req, 'attrs' => 'autocomplete="given-name" maxlength="60"']) ?>
  <?= field('middle_name', 'Middle Name', $values['middle'] ?? '', ['optional' => true, 'attrs' => 'autocomplete="additional-name" maxlength="60"']) ?>
  <?= field('last_name', 'Last Name', $values['last'] ?? '', ['required' => $req, 'attrs' => 'autocomplete="family-name" maxlength="60"']) ?>
</div>
