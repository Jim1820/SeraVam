<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · Tsara Motors</title>
  <?php include __DIR__ . '/../partials/head-assets.php'; ?>
</head>
<body class="ts-body">
<div class="ts-auth">
  <?php include __DIR__ . '/../partials/auth-brand.php'; ?>
  <main class="ts-auth__main">
    <section class="ts-authcard">
      <span class="ts-authicon" aria-hidden="true"><?= !empty($ok) ? '✓' : '!' ?></span>
      <h1><?= e($title) ?></h1>
      <div class="ts-alert <?= !empty($ok) ? 'ts-alert--success' : 'ts-alert--error' ?>" role="status"><?= e($message) ?></div>
      <a class="ts-btn ts-btn--block" href="/login">Aller à la connexion</a>
    </section>
  </main>
</div>
<?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>
</html>
