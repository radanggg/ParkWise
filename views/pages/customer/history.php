<?= page_header('Parking History', 'Visits of your registered vehicles.') ?>
<?= stats([['Visits', (string)$list['total'], 'From your registered plates', '', 'clock'], ['Confirmed payments', money($spent), 'Paid and receipted', '', 'money']]) ?>
<section class="panel"><?= partial('session_table', ['list' => $list, 'mode' => 'customer']) ?></section>
