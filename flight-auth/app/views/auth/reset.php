<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Nouveau mot de passe</title>
  <link rel="stylesheet" href="/css/bootstrap.min.css">
  <?php include __DIR__ . '/../partials/head-assets.php'; ?>
</head>
<body class="bg-light">
<div class="container" style="max-width: 480px; margin-top: 100px;">
  <div class="card">
    <div class="card-header"><h5 class="card-title mb-0">Nouveau mot de passe</h5></div>
    <div class="card-body">
      <form method="post" action="/reset-password" novalidate>
        <?= Csrf::field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="mb-3">
          <label for="password" class="form-label">Nouveau mot de passe</label>
          <input id="password" type="password" name="password" autocomplete="new-password" class="form-control <?= cls_invalid($errors, 'password') ?>">
          <div class="invalid-feedback"><?= e($errors['password'] ?? '') ?></div>
        </div>
        <div class="mb-3">
          <label for="confirm_password" class="form-label">Confirmation</label>
          <input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" class="form-control <?= cls_invalid($errors, 'confirm_password') ?>">
          <div class="invalid-feedback"><?= e($errors['confirm_password'] ?? '') ?></div>
        </div>
        <button class="btn btn-primary w-100" type="submit">Modifier le mot de passe</button>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>
</html>
