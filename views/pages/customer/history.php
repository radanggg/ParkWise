<?= page_header('Parking History', 'Visits of your registered vehicles.') ?>
<?= stats([['Visits', (string)$list['total']], ['Confirmed payments', money($spent)]]) ?>
<section class="panel"><?= partial('session_table', ['list' => $list, 'mode' => 'customer']) ?></section>
