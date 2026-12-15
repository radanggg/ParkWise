<?php
/** Links to one card's photos, e.g. "Front · Back", or a note when a photo is missing. @var array $u the user; string[] $keys keys of IDENTITY_FILES */
$out = [];
foreach ($keys as $k) {
    $side = str_ends_with($k, '_back') ? 'Back' : 'Front';
    $out[] = $u[IDENTITY_FILES[$k][0]]
        ? '<a target="_blank" href="' . e(url('document', ['kind' => 'identity', 'which' => $k, 'id' => $u['id']])) . '">' . $side . '</a>'
        : '<span class="muted">' . $side . ' not taken</span>';
}
?><span class="id-links"><?= implode(' · ', $out) ?></span>
