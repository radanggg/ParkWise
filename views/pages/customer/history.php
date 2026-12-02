<?= page_header('Parking History') ?>
<?= stats([['Visits', (string)$list['total'], 'From your registered plates', '', 'clock'], ['Confirmed Payments', money($spent), 'Paid and receipted', '', 'money']]) ?>
<section class="panel"><?= partial('session_table', ['list' => $list, 'mode' => 'customer']) ?></section>
