<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?></title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
  <?php include __DIR__ . '/../partials/head-assets.php'; ?>
</head>
<body class="bg-light">
<div class="container" style="max-width: 520px; margin-top: 100px;">
  <div class="card">
    <div class="card-header"><h5 class="card-title mb-0"><?= e($title) ?></h5></div>
    <div class="card-body">
      <div class="alert alert-<?= !empty($ok) ? 'success' : 'danger' ?>"><?= e($message) ?></div>
      <a class="btn btn-primary" href="/login">Aller à la connexion</a>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>
</html>
