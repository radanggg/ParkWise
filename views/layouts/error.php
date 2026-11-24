<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titles[$status] ?? 'Error') ?> · ParkWise</title>
  <link rel="stylesheet" href="<?= e(asset('css/styles.css')) ?>">
</head>
<body class="public"><main class="auth-card error-card">
  <p class="muted">Error <?= $status ?></p>
  <h1><?= e($titles[$status] ?? 'Request failed') ?></h1>
  <p><?= e($message) ?></p>
  <a class="btn btn-primary" href="<?= e(url()) ?>">Go to ParkWise</a>
</main></body>
</html>
